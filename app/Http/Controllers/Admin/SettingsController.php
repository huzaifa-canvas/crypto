<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'reward'      => Setting::referralSignupReward(),
            'cancelHours' => Setting::consultationCancelHours(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'referral_signup_reward'    => 'required|numeric|min:0|max:1000',
            'consultation_cancel_hours'   => 'required|integer|min:0|max:168',
        ]);

        Setting::put('referral_signup_reward', (string) round((float) $data['referral_signup_reward'], 2));
        Setting::put('consultation_cancel_hours', (string) (int) $data['consultation_cancel_hours']);

        return back()->with('success', 'Settings saved.');
    }
}
