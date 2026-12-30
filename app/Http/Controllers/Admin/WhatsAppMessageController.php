<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use Illuminate\Http\Request;

class WhatsAppMessageController extends Controller
{
    public function update(Request $request)
    {
        $data = $request->validate([
            'whatsapp_message' => 'required|string|max:1500',
            'message_type' => 'sometimes|in:birthday,general',
        ]);

        if (($data['message_type'] ?? 'general') === 'birthday') {
            SystemSetting::setValue('admin_whatsapp_birthday_message', $data['whatsapp_message'], 'WhatsApp birthday wish');

            return redirect()->to(route('admin.dashboard').'#birthdays')->with('success', 'Birthday wish updated.');
        }


        SystemSetting::setValue('admin_whatsapp_message', $data['whatsapp_message'], 'Shared WhatsApp listing message');

        return back()->with('success', 'WhatsApp message updated.');
    }
}
