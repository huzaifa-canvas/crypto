<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Models\UserProfile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use App\Mail\OtpMail;
use App\Services\ReferralService;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // 🔐 Register
    public function register(Request $request, ReferralService $referrals)
    {
        $validator = Validator::make($request->all(), [
            // Sign Up screen par naam nahi hai: na bheja to email se ban jata hai
            'first_name'    => 'nullable|string|max:255',
            'last_name'     => 'nullable|string|max:255',
            'email'         => 'required|string|email|max:255|unique:users',
            'phone'         => 'nullable|string|max:20',
            'password'      => 'required|string|min:6|confirmed',
            'referral_code' => 'nullable|string|max:20',
            'accept_terms'  => 'sometimes|accepted',
        ]);

        $referrer = $referrals->findReferrer($request->referral_code);
        $validator->after(function ($v) use ($request, $referrer) {
            if ($request->filled('referral_code') && !$referrer) {
                $v->errors()->add('referral_code', 'Invalid referral code.');
            }
        });

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        try{
            $user = User::create([
                'first_name'  => $request->first_name ?: Str::of(Str::before($request->email, '@'))->replaceMatches('/[^A-Za-z]+/', ' ')->trim()->title()->limit(50, '')->value() ?: 'User',
                'last_name'   => $request->last_name ?? '',
                'email'       => $request->email,
                'phone'       => $request->phone,
                'password'    => Hash::make($request->password),
                'referred_by' => $referrer?->id,
            ]);

            // Referral: referrer ke wallet mein signup bonus
            $referrals->rewardSignup($user);

            $token = $user->createToken('api_token')->plainTextToken;

            return response()->json([
                'status' => true,
                'user'  => $user,
                'token' => $token,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

    // 🔐 Login
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if (!$user || !Hash::check($request->password, $user->password)) {
                return response()->json(['status' => false, 'errors' => ['Invalid credentials']], 401);
            }

            $token = $user->createToken('api_token')->plainTextToken;

            return response()->json([
                'status' => true,
                'user'  => $user,
                'token' => $token,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }


    public function changePassword(Request $request)
    {
        $validated = Validator::make($request->all(), ['updatePassword',
            'current_password' => ['required', 'current_password'],
            'password' => ['required', Password::defaults(), 'confirmed'],
        ]);

        if ($validated->fails()) {
            return response()->json(['errors' => $validated->errors(), 'status' => false] , 422);
        }

        try {
            $user = $request->user();

            $user->update([
                'password' => Hash::make($request->password),
            ]);

            return response()->json(['status' => true, 'message' => 'Password changed successfully']);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

    public function logout(Request $request)
    {
        try {

            $request->user()->currentAccessToken()->delete();
            return response()->json(['status' => true, 'message' => 'Logged out']);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

    public function user(Request $request)
    {
        try{
            $user = $request->user();
            return response()->json([
                'status' => true,
                'user' => $user,
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name'  => 'nullable|string|max:255',
            'phone'      => 'nullable|string|max:20',
            'headline'   => 'nullable|string|max:100', // "Crypto Enthusiast"
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        try {
            $user = $request->user();
            $data = [
                'first_name' => $request->first_name,
                'last_name'  => $request->last_name ?? '',
                'phone'      => $request->phone,
            ];

            if ($request->has('headline')) {
                $data['headline'] = $request->headline;
            }

            if ($request->hasFile('profile_image')) {
                $image = $request->file('profile_image');
                $imageName = time() . '.' . $image->extension();
                $image->move(public_path('uploads/users'), $imageName);
                $data['profile_image'] = 'uploads/users/' . $imageName;
            }

            $user->update($data);

            return response()->json([
                'status' => true,
                'message' => 'Profile updated successfully',
                'user' => $user
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }

    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
           'email' => 'required|email|exists:users,email',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        try {
            $user = User::where('email', $request->email)->first();

            if ($user->otp_expires_at && Carbon::now()->diffInSeconds($user->otp_expires_at) > 540) {
                return response()->json(['status' => false, 'error' => ['Please wait 60 second before requesting another OTP.']]);
            }

            $code = rand(100000, 999999); // Or Str::random(6)
            $user->otp = $code;
            $user->otp_expires_at = Carbon::now()->addMinutes(10);
            $user->save();

            // Mail::to($user->email)->send(new OtpMail($code, $user->name));
            Mail::send('emails.otp', ['otp' => $code, 'user' => $user], function ($message) use ($user) {
                $message->to($user->email);
                $message->subject('Your OTP Code');
            });

            return response()->json([
                'otp_for_testing' => app()->environment('local') ? $code : null, // production mein OTP leak nahi hona chahiye
                'status' => true,
                'message' => 'OTP sent to your email.',
            ]);

        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()], 'otp_for_testing' => app()->environment('local') ? ($code ?? null) : null], 500);
        }
    }

    public function verifyAndReset(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'otp' => 'required|string',
            'password' => 'required|min:6|confirmed',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => [$validator->errors()], 'status' => false], 422);
        }

        try{
            $user = User::where('email', $request->email)->first();

            if (
                !$user ||
                $user->otp !== $request->otp ||
                Carbon::now()->gt($user->otp_expires_at)
            ) {
                return response()->json(['status' => false, 'error' => ['Invalid or expired OTP.']], 422);
            }

            $user->password = Hash::make($request->password);
            $user->otp = null;
            $user->otp_expires_at = null;
            $user->save();

            return response()->json(['status' => true, 'message' => 'Password reset successfully.']);
        } catch (\Exception $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 500);
        }
    }
}
