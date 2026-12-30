<?php

namespace App\Support;

use App\Models\SystemSetting;

final class ListingWhatsApp
{
    public const LABELS = [
        'users' => 'User management',
        'payments' => 'Payment transactions',
        'business' => 'Business subscriptions',
        'matrimony' => 'Matrimony subscriptions',
        'expiry' => 'Subscription expiry reminders',
        'birthday' => 'Birthday wishes',
    ];

    private static function key(string $listing): string
    {
        // Keep the former shared message for the user list only.
        return $listing === 'users' ? 'admin_whatsapp_message' : "admin_whatsapp_{$listing}_message";
    }

    public static function save(string $listing, string $message): void
    {
        SystemSetting::setValue(self::key($listing), $message, self::LABELS[$listing].' WhatsApp message');
    }

    public static function template(string $listing): string
    {
        $default = match ($listing) {
            'users' => 'Hello {name}, this is Mali Setu support.',
            'payments' => 'Hello {name}, we are contacting you about your Mali Setu payment.',
            'business' => 'Hello {name}, we are contacting you about your Mali Setu business subscription.',
            'matrimony' => 'Hello {name}, we are contacting you about your Mali Setu matrimony subscription.',
            'expiry' => 'Hello {name}, your {type} subscription for "{listing}" will expire on {date}. Please renew to avoid interruption.',
            'birthday' => 'Happy Birthday, {name}! 🎉 Wishing you a wonderful year ahead filled with happiness, good health, and success. Best wishes from Mali Setu!',
        };

        $message = SystemSetting::getValue(self::key($listing), $default);
        if ($listing === 'birthday' && !str_contains($message, '{donation_link}') && !str_contains($message, self::donationUrl())) {
            $message .= "\n\nIf you would like to celebrate by supporting a cause, you can donate here.\n{donation_link}";
        }

        return $message;
    }

    public static function donationUrl(): string
    {
        return route('dashboard', ['donate' => 1]);
    }
}
