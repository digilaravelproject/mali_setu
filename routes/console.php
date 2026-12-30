<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('subscriptions:send-reminders', function () {
    $this->info('Starting subscription expiry reminders...');

    app(\App\Services\SubscriptionReminderService::class)->sendReminders();

    $this->info('Subscription expiry reminders completed.');
})->purpose('Send subscription expiry reminder emails to users.');

Artisan::command('notifications:send-birthday-wishes', function () {
    $sent = app(\App\Services\BirthdayNotificationService::class)->sendToday();
    $this->info("Sent {$sent} birthday notification(s).");
})->purpose('Send one in-app and Firebase birthday wish to today’s users.');

Artisan::command('payment:backfill-audit-rows', function () {
    $created = 0;

    \App\Models\Transaction::query()
        ->whereNotExists(function ($query) {
            $query->selectRaw('1')
                ->from('payments')
                ->whereColumn('payments.transaction_id', 'transactions.id');
        })
        ->orderBy('id')
        ->chunkById(100, function ($transactions) use (&$created) {
            $service = app(\App\Services\CCAvenuePaymentService::class);
            foreach ($transactions as $transaction) {
                $service->createPendingPayment($transaction);
                $created++;
            }
        });

    $this->info("Created {$created} missing payment audit row(s).");
})->purpose('Create missing payment audit rows without changing transaction status.');

Artisan::command('payment:pending-reminders', function () {
    $this->info('Starting pending payment reminders check...');

    // 1. Business Check (Created at least 11 mins ago)
    $businesses = \App\Models\Business::where('created_at', '<=', now()->subMinutes(11))
        ->where('created_at', '>=', now()->subHours(24))
        ->get();

    foreach ($businesses as $business) {
        $isPaid = $business->subscription_status === 'active' && 
                  $business->subscription_expires_at && 
                  \Carbon\Carbon::parse($business->subscription_expires_at)->isFuture();

        if (!$isPaid) {
            $alreadySent = \App\Models\Notification::where('type', 'payment_pending_reminder')
                ->where('related_type', \App\Models\Business::class)
                ->where('related_id', $business->id)
                ->exists();

            if (!$alreadySent) {
                $this->info("Sending pending payment reminder for Business ID: {$business->id}");
                try {
                    app(\App\Services\NotificationService::class)->createNotification(
                        $business->user_id,
                        'payment_pending_reminder',
                        'Business Listing Subscription Payment Pending',
                        'You created your business listing "' . $business->business_name . '", but the subscription payment is pending. Please complete your payment to activate and verify your business listing.',
                        ['business_id' => $business->id],
                        '/dashboard/business/subscription',
                        \App\Models\Notification::PRIORITY_HIGH,
                        $business,
                        ['in_app', 'email']
                    );
                } catch (\Exception $e) {
                    $this->error("Failed to send reminder for Business ID {$business->id}: " . $e->getMessage());
                }
            }
        }
    }

    // 2. Matrimony Check (Created at least 11 mins ago)
    $profiles = \App\Models\MatrimonyProfile::where('created_at', '<=', now()->subMinutes(11))
        ->where('created_at', '>=', now()->subHours(24))
        ->get();

    foreach ($profiles as $profile) {
        $isPaid = $profile->profile_expires_at && 
                  \Carbon\Carbon::parse($profile->profile_expires_at)->isFuture();

        if (!$isPaid) {
            $alreadySent = \App\Models\Notification::where('type', 'payment_pending_reminder')
                ->where('related_type', \App\Models\MatrimonyProfile::class)
                ->where('related_id', $profile->id)
                ->exists();

            if (!$alreadySent) {
                $this->info("Sending pending payment reminder for Matrimony Profile ID: {$profile->id}");
                try {
                    app(\App\Services\NotificationService::class)->createNotification(
                        $profile->user_id,
                        'payment_pending_reminder',
                        'Matrimony Profile Subscription Payment Pending',
                        'You created your matrimony profile, but the subscription payment is pending. Please complete your payment to activate and verify your matrimony profile.',
                        ['profile_id' => $profile->id],
                        '/dashboard/matrimony/subscription',
                        \App\Models\Notification::PRIORITY_HIGH,
                        $profile,
                        ['in_app', 'email']
                    );
                } catch (\Exception $e) {
                    $this->error("Failed to send reminder for Matrimony Profile ID {$profile->id}: " . $e->getMessage());
                }
            }
        }
    }

    $this->info('Pending payment reminders check completed.');
})->purpose('Send payment pending reminder emails to users after 11 minutes.');

Artisan::command('locations:sync', function () {
    $count = app(\App\Services\LocationSyncService::class)->sync('localities');
    $this->info(number_format($count).' city and village records synchronized.');
})->purpose('Refresh the full location hierarchy');
