<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Referred user jab bhi course / consultation khareede, referrer ko commission
        Schema::create('referral_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referrer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('referred_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source_type', 30);  // course_booking | consultation_booking
            $table->unsignedBigInteger('source_id');
            $table->decimal('purchase_amount', 10, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('amount', 10, 2);
            $table->string('status', 20)->default('pending'); // pending | approved | paid | cancelled
            $table->timestamp('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->unique(['source_type', 'source_id']);
            $table->index(['referrer_id', 'status']);
        });

        // Admin se badalne wali settings (commission %, etc.)
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Privacy policy, terms, help: admin edit karega, app API se dikhayegi
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('title');
            $table->longText('content')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        $now = now();
        DB::table('settings')->insert([
            ['key' => 'referral_commission_percent', 'value' => '10', 'created_at' => $now, 'updated_at' => $now],
            ['key' => 'consultation_cancel_hours', 'value' => '24', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('pages')->insert([
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'content' => null, 'status' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'terms', 'title' => 'Terms & Conditions', 'content' => null, 'status' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'help', 'title' => 'Help', 'content' => null, 'status' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('referral_earnings');
    }
};
