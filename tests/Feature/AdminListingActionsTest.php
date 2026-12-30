<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\WhatsAppMessageController;
use App\Models\Payment;
use App\Support\ListingWhatsApp;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminListingActionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.listing_test' => ['driver' => 'sqlite', 'database' => ':memory:']]);
        DB::setDefaultConnection('listing_test');

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_name')->unique();
            $table->text('value');
            $table->text('description');
            $table->timestamps();
        });
    }

    public function test_messages_are_independent_for_each_listing(): void
    {
        $listings = ['users', 'payments', 'business', 'matrimony', 'expiry', 'birthday'];
        $previous = [];
        foreach ($listings as $listing) {
            $previous[$listing] = ListingWhatsApp::template($listing);
            $this->assertStringNotContainsString('{', $previous[$listing]);
        }
        foreach ($listings as $listing) {
            $message = "Custom {$listing} message";
            (new WhatsAppMessageController)->update(Request::create('/', 'POST', [
                'message_type' => $listing, 'whatsapp_message' => $message,
            ]));
            $previous[$listing] = $message;
            foreach ($previous as $type => $expected) {
                $this->assertSame($expected, ListingWhatsApp::template($type));
            }
        }
    }

    public function test_whatsapp_uses_only_the_saved_text_and_direct_links(): void
    {
        foreach ([
            'birthday' => "Happy birthday!\nhttps://www.example.com/give?a=1&b=2#donate",
            'users' => 'Hello, visit www.example.com',
            'expiry' => 'Please renew your subscription.',
        ] as $listing => $message) {
            $response = (new WhatsAppMessageController)->update(Request::create('/', 'POST', [
                'message_type' => $listing, 'whatsapp_message' => $message,
            ]));
            if ($listing === 'birthday') {
                $this->assertStringEndsWith('#birthdays', $response->getTargetUrl());
            }
            $html = view('admin._whatsapp_action', [
                'phone' => '09876543210', 'recipient' => 'Test User',
                'whatsAppTemplate' => ListingWhatsApp::template($listing),
            ])->render();
            $this->assertStringContainsString('href="https://wa.me/919876543210?text='.rawurlencode($message).'"', $html);
        }
    }

    public function test_saved_birthday_wish_uses_each_recipients_name(): void
    {
        $url = 'https://www.example.com/give?a=1&b=2#donate';
        $wish = "Happy Birthday, {name}! 🎉\n".$url;
        ListingWhatsApp::save('birthday', $wish);

        foreach (['Amit Patil', 'सुमन माळी'] as $recipient) {
            $html = view('admin._whatsapp_action', [
                'phone' => '09876543210', 'recipient' => $recipient,
                'whatsAppTemplate' => ListingWhatsApp::template('birthday'),
            ])->render();
            $expected = rawurlencode("Happy Birthday, {$recipient}! 🎉\n".$url);
            $this->assertStringContainsString('href="https://wa.me/919876543210?text='.$expected.'"', $html);
        }
        $this->assertSame($wish, ListingWhatsApp::template('birthday'));
    }

    public function test_purpose_and_status_filter_the_payment_list(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('payment_type');
            $table->string('status');
            $table->string('metadata');
            $table->integer('amount');
            $table->timestamps();
        });
        foreach (Payment::PURPOSES as $type => $label) {
            foreach (['pending', 'completed'] as $status) {
                Payment::create(['payment_type' => $type === 'webinar_registration' ? 'other' : $type, 'status' => $status, 'amount' => 100,
                    'metadata' => ['ccavenue_order_id' => 'test', 'original_purpose' => $type]]);
            }
        }
        foreach (Payment::PURPOSES as $type => $label) {
            $request = Request::create('/', 'GET', ['payment_type' => $type, 'status' => 'completed']);
            $items = (new PaymentManagementController)->index($request)->getData()['payments'];
            $this->assertSame(1, $items->total());
            $this->assertSame($label, $items->first()->purpose_label);
        }
    }
}
