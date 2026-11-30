<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Privacy policy, terms aur help ka default content.
 * Sirf khali pages bharta hai, admin ka edit kiya hua content overwrite nahi hota.
 *   php artisan db:seed --class=PageContentSeeder
 */
class PageContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $slug => [$title, $content]) {
            $page = Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'status' => true]);

            if (blank($page->content)) {
                $page->update(['content' => trim($content)]);
            }
        }
    }

    private function pages(): array
    {
        return [
            'privacy-policy' => ['Privacy Policy', <<<'TXT'
Billions Crypto Academy ("we", "us") respects your privacy. This policy explains what information we collect when you use our mobile app and website, how we use it, and the choices you have.

1. Information We Collect

- Account details: your name, email address, phone number and profile photo.
- Sign-in data: if you log in with Google or Apple, we receive your name and email from that provider.
- Learning activity: courses you enroll in, lessons completed, ratings and progress.
- Community content: posts, comments and votes you share in the forum.
- Consultation bookings: the consultant, date, time and notes you add to a booking.
- Purchase records: subscription and in-app purchase status from the App Store or Google Play. We never see or store your card details.
- Device data: device type, operating system and a push notification token.

2. How We Use Your Information

- To create and secure your account.
- To give you access to courses, consultations and purchased content.
- To track your learning progress and show you where to continue.
- To process referral rewards and wallet credits.
- To send notifications about bookings, replies and important account updates.
- To improve the app, prevent fraud and comply with the law.

3. Sharing Your Information

We do not sell your personal information. We only share it with service providers that help us run the app, such as hosting, payment processing (Apple, Google and RevenueCat), sign-in providers and push notification services. Consultants you book with can see your name and booking details. We may also disclose information when required by law.

4. Data Retention

We keep your information for as long as your account is active. If you delete your account, we remove or anonymise your personal data within 30 days, except where we must keep records for legal or accounting reasons.

5. Security

We use encrypted connections (HTTPS), hashed passwords and access controls to protect your data. No system is completely secure, so please use a strong password and keep it private.

6. Your Rights

You can view and update your profile at any time in the app. You can also ask us to export or delete your data by contacting our support team.

7. Children

The app is not intended for anyone under 18. We do not knowingly collect information from children.

8. Changes to This Policy

We may update this policy from time to time. The "Last updated" date at the top shows when it was last changed. Continued use of the app means you accept the updated policy.

9. Contact Us

If you have any questions about this policy, email us at support@billionscryptoacademy.com.
TXT],

            'terms' => ['Terms & Conditions', <<<'TXT'
Welcome to Billions Crypto Academy. By creating an account or using our app and website, you agree to these Terms & Conditions. Please read them carefully.

1. Eligibility

You must be at least 18 years old to use the app. You are responsible for keeping your login details safe and for all activity on your account.

2. Educational Content Only

All courses, lessons, community posts and consultations are for educational purposes only. Nothing in the app is financial, investment, legal or tax advice. Cryptocurrency is highly volatile and you can lose some or all of your money. Always do your own research before making any investment decision.

3. Courses and Purchases

- Paid courses and subscriptions are billed through the Apple App Store or Google Play.
- Prices are shown in the app before you confirm a purchase.
- Subscriptions renew automatically unless you cancel at least 24 hours before the renewal date in your store account settings.
- Refunds are handled by Apple or Google under their refund policies.

4. Consultations

- Consultations are booked with independent consultants listed in the app.
- You can cancel a booking free of charge up to 24 hours before the session starts.
- Late cancellations and missed sessions may not be refunded.
- Consultants share their own views and are not responsible for your trading results.

5. Referral Program

You may earn wallet credit when someone signs up using your referral code. Credits have no cash value outside the app, cannot be transferred, and may be removed if we detect fake accounts or abuse.

6. Community Rules

- Be respectful. No harassment, hate speech or personal attacks.
- No spam, pump-and-dump promotions, scams or referral link spam.
- Do not share other people's personal information.
- Do not post content you do not have the right to share.

We may remove content or suspend accounts that break these rules.

7. Intellectual Property

All course videos, materials, logos and app design belong to Billions Crypto Academy or our partners. You may not copy, record, resell or redistribute any content without our written permission.

8. Limitation of Liability

The app is provided "as is". To the maximum extent allowed by law, we are not liable for any trading losses, indirect damages or loss of data arising from your use of the app.

9. Termination

You may delete your account at any time. We may suspend or close accounts that break these terms. Purchased content may no longer be available after your account is closed.

10. Changes to These Terms

We may update these terms from time to time. We will notify you in the app about important changes. Continued use of the app means you accept the updated terms.

11. Contact

Questions about these terms? Email us at support@billionscryptoacademy.com.
TXT],

            'help' => ['Help', <<<'TXT'
Need a hand? Here are answers to the questions we get asked most. If you cannot find what you are looking for, our support team is happy to help.

1. Getting Started

How do I create an account?

Download the app and tap Sign Up. You can register with your email address, or continue with Google or Apple. If a friend invited you, enter their referral code during sign up.

I forgot my password. What should I do?

On the login screen, tap Forgot Password and enter your email. We will send you a link to set a new password. Check your spam folder if it does not arrive within a few minutes.

2. Courses

How do I enroll in a course?

Open the Courses tab, choose a course and tap Enroll. Free courses unlock straight away. Paid courses unlock as soon as your purchase is confirmed.

Where can I continue my lessons?

Your home screen shows a Continue Learning card with the next lesson in your latest course. Your progress is saved automatically after each lesson.

Can I rate a course?

Yes. Once you are enrolled, open the course and leave a star rating and a short review to help other learners.

3. Payments and Subscriptions

I paid but the course is still locked. What do I do?

Close and reopen the app, then go to your profile and tap Restore Purchases. If it is still locked, contact support with your store receipt.

How do I cancel my subscription?

On iPhone, go to Settings, tap your name, then Subscriptions. On Android, open Google Play, tap your profile, then Payments & subscriptions. Cancel at least 24 hours before the renewal date.

How do I get a refund?

Purchases are processed by Apple or Google, so refunds must be requested from them through your store account.

4. Consultations

How do I book a consultation?

Open the Consultations tab, choose a consultant, pick an available time slot and confirm. You will get a notification before your session.

Can I cancel or reschedule?

Yes, you can cancel free of charge up to 24 hours before the session starts from My Bookings.

5. Referrals and Wallet

How does the referral program work?

Share your referral code from the Referrals screen. When a friend signs up with your code, credit is added to your wallet. You can see every reward in your wallet history.

6. Community

How do I report a post or comment?

Tap the three-dot menu on any post or comment and choose Report. Our moderators review every report.

7. Contact Support

Still need help? Email support@billionscryptoacademy.com with your registered email address and a short description of the issue. We usually reply within 24 to 48 hours.
TXT],
        ];
    }
}
