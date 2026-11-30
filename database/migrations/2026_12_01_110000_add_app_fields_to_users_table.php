<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('user')->after('email'); // user | admin
            $table->string('headline', 100)->nullable()->after('profile_image'); // "Crypto Enthusiast"
            $table->string('referral_code', 20)->nullable()->unique()->after('headline');
            $table->foreignId('referred_by')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            $table->string('language', 10)->default('en')->after('referred_by');
            $table->boolean('push_notifications')->default(true)->after('language');
            $table->string('google_id')->nullable()->index()->after('push_notifications');
            $table->string('apple_id')->nullable()->index()->after('google_id');
        });

        // Purane users ko bhi referral code mil jaye
        DB::table('users')->whereNull('referral_code')->orderBy('id')->each(function ($user) {
            do {
                $code = strtoupper(Str::random(8));
            } while (DB::table('users')->where('referral_code', $code)->exists());

            DB::table('users')->where('id', $user->id)->update(['referral_code' => $code]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('referred_by');
            $table->dropUnique(['referral_code']);
            $table->dropIndex(['google_id']);
            $table->dropIndex(['apple_id']);
            $table->dropColumn(['role', 'headline', 'referral_code', 'language', 'push_notifications', 'google_id', 'apple_id']);
        });
    }
};
