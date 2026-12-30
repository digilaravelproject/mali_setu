<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\PaymentManagementController;
use App\Http\Controllers\Admin\WhatsAppMessageController;
use App\Models\Payment;
use App\Models\SystemSetting;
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
    }

    public function test_saved_template_is_encoded_for_the_recipient(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key_name')->unique();
            $table->text('value');
            $table->text('description');
            $table->timestamps();
        });
        $text = "Hello {name}\nhttps://www.example.com/?a=1&b=2";
        (new WhatsAppMessageController)->update(Request::create('/', 'POST', ['whatsapp_message' => $text]));
        $wish = 'Happy birthday, {name}! https://www.example.com';
        $response = (new WhatsAppMessageController)->update(Request::create('/', 'POST', [
            'message_type' => 'birthday', 'whatsapp_message' => $wish,
        ]));
        $this->assertStringEndsWith('#birthdays', $response->getTargetUrl());
        $this->assertSame($text, SystemSetting::getValue('admin_whatsapp_message'));
        $birthdayHtml = view('admin._whatsapp_action', [
            'phone' => '09876543210', 'recipient' => 'Test User',
            'whatsAppTemplate' => SystemSetting::getValue('admin_whatsapp_birthday_message'),
        ])->render();
        $this->assertStringContainsString(rawurlencode('Happy birthday, Test User! https://www.example.com'), $birthdayHtml);

        $html = view('admin._whatsapp_action', [
            'phone' => '09876543210', 'recipient' => 'Test User',
            'whatsAppTemplate' => SystemSetting::getValue('admin_whatsapp_message'),
        ])->render();
        $this->assertStringContainsString('https://wa.me/919876543210?text='.rawurlencode(str_replace('{name}', 'Test User', $text)), $html);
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
