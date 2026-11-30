<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Referral ab "signup bonus" hai (har purchase par commission nahi):
 * koi aap ke code se signup kare → fixed reward seedha aap ke wallet mein.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->decimal('wallet_balance', 10, 2)->default(0)->after('referred_by');
        });

        // Wallet ledger: + credit (referral bonus), − debit (admin payout)
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);                 // referral_bonus | payout | adjustment
            $table->decimal('amount', 10, 2);           // + credit / − debit
            $table->decimal('balance_after', 10, 2);
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); // payout karne wala admin
            $table->timestamps();

            // Ek referred user par sirf ek bonus
            $table->unique(['type', 'referred_user_id']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::dropIfExists('referral_earnings');

        DB::table('settings')->where('key', 'referral_commission_percent')->delete();
        DB::table('settings')->updateOrInsert(
            ['key' => 'referral_signup_reward'],
            ['value' => '5', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::create('referral_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 30);
            $table->unsignedBigInteger('source_id');
            $table->decimal('purchase_amount', 10, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['source_type', 'source_id']);
        });

        Schema::dropIfExists('wallet_transactions');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('wallet_balance'));

        DB::table('settings')->where('key', 'referral_signup_reward')->delete();
        DB::table('settings')->updateOrInsert(['key' => 'referral_commission_percent'], ['value' => '10']);
    }
};
