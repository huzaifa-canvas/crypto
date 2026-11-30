<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ReferralService;
use App\Services\SocialTokenVerifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SocialAuthController extends Controller
{
    /**
     * POST /auth/social
     * { provider: google|apple, id_token, first_name?, last_name?, referral_code? }
     * Response login jaisa: { status, user, token, is_new_user }
     */
    public function login(Request $request, SocialTokenVerifier $verifier, ReferralService $referrals)
    {
        $validator = Validator::make($request->all(), [
            'provider'      => 'required|in:google,apple',
            'id_token'      => 'required|string',
            'first_name'    => 'nullable|string|max:255',
            'last_name'     => 'nullable|string|max:255',
            'referral_code' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors(), 'status' => false], 422);
        }

        $provider = $request->provider;

        if (!$verifier->isConfigured($provider)) {
            return response()->json(['status' => false, 'errors' => [ucfirst($provider) . ' login is not configured yet.']], 503);
        }

        try {
            $profile = $verifier->verify($provider, $request->id_token);
        } catch (\Throwable $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 401);
        }

        $column = $provider . '_id';
        $isNew = false;

        try {
            $user = $this->findOrCreateUser($column, $profile, $request, $referrals, $isNew);
        } catch (\RuntimeException $e) {
            return response()->json(['status' => false, 'errors' => [$e->getMessage()]], 422);
        }

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'status'      => true,
            'user'        => $user->fresh(),
            'token'       => $token,
            'is_new_user' => $isNew,
        ]);
    }

    private function findOrCreateUser(string $column, array $profile, Request $request, ReferralService $referrals, bool &$isNew): User
    {
        return DB::transaction(function () use ($column, $profile, $request, $referrals, &$isNew) {
            $user = User::where($column, $profile['id'])->first();

            // Pehle email/password se bana account ho to link kar do (sirf verified email par)
            if (!$user && $profile['email'] && $profile['email_verified']) {
                $user = User::where('email', $profile['email'])->first();
                $user?->forceFill([$column => $profile['id']])->save();
            }

            if ($user) {
                return $user;
            }

            if (!$profile['email']) {
                throw new \RuntimeException('Email permission is required to create an account.');
            }

            $isNew = true;
            $email = $profile['email'];

            $user = User::create([
                'first_name'  => $request->first_name ?: ($profile['first_name'] ?: Str::title(Str::before($email, '@'))),
                'last_name'   => $request->last_name ?: ($profile['last_name'] ?? ''),
                'email'       => $email,
                'password'    => Hash::make(Str::random(40)), // social user ka password nahi hota
                'referred_by' => $referrals->findReferrer($request->referral_code)?->id,
                $column       => $profile['id'],
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();

            // Referral: referrer ke wallet mein signup bonus
            $referrals->rewardSignup($user);

            return $user;
        });
    }
}
