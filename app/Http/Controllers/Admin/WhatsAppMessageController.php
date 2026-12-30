<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\ListingWhatsApp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WhatsAppMessageController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'whatsapp_message' => 'required|string|max:1500',
            'message_type' => ['required', 'string', Rule::in(array_keys(ListingWhatsApp::LABELS))],
        ]);

        $listing = $data['message_type'];
        ListingWhatsApp::save($listing, $data['whatsapp_message']);

        $redirect = match ($listing) {
            'birthday' => redirect()->to(route('admin.dashboard').'#birthdays'),
            'expiry' => redirect()->to(route('admin.dashboard').'#expiryReminderContent'),
            default => back(),
        };

        return $redirect->with('success', ListingWhatsApp::LABELS[$listing].' message updated.');
    }
}
