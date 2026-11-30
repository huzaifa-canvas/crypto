<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // Saari payments RevenueCat (App Store / Google Play in-app purchase) se
    'revenuecat' => [
        'secret_key'    => env('REVENUECAT_SECRET_KEY'),     // sk_... (server side, REST API v1)
        'webhook_auth'  => env('REVENUECAT_WEBHOOK_AUTH'),   // webhook Authorization header value
        'allow_sandbox' => env('REVENUECAT_ALLOW_SANDBOX', env('APP_ENV') !== 'production'),

        // Price tiers: App Store / Play mein ek dafa ye consumable products banane hain:
        // bca_5, bca_10, bca_15 ... bca_1000 (har ek ki qeemat utne hi USD).
        // Checkout par server (price − wallet) ke hisaab se sahi product choose karta hai.
        'tier_prefix' => env('REVENUECAT_TIER_PREFIX', 'bca_'),
        'tier_step'   => (int) env('REVENUECAT_TIER_STEP', 5),
        'tier_max'    => (int) env('REVENUECAT_TIER_MAX', 1000),
    ],

    // Social login: mobile app ke client IDs (comma separated), token verification ke liye
    'google' => [
        'client_ids' => env('GOOGLE_CLIENT_IDS'),
    ],

    'apple' => [
        'client_ids' => env('APPLE_CLIENT_IDS'), // iOS bundle id, e.g. com.billions.cryptoacademy
    ],

    // Firebase Cloud Messaging (HTTP v1). Firebase Console > Project Settings >
    // Service accounts > "Generate new private key" se JSON file download karein.
    'fcm' => [
        'project_id' => env('FCM_PROJECT_ID'),
        'credentials' => env('FCM_CREDENTIALS'), // JSON file ka path, e.g. storage/app/firebase.json
    ],


];
