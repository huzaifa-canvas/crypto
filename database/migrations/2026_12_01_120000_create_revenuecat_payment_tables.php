<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Payments ab RevenueCat (App Store / Google Play in-app purchase) se.
 * Har course / consultant ka App Store / Play Console product ID admin panel mein set hota hai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('store_product_id', 100)->nullable()->index()->after('price');
        });

        Schema::table('consultants', function (Blueprint $table) {
            $table->string('store_product_id', 100)->nullable()->index()->after('hourly_rate');
        });

        // Har in-app purchase ka record (ledger). Ek transaction sirf ek dafa use ho sakti hai.
        Schema::create('store_purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('app_user_id')->nullable();          // RevenueCat app_user_id
            $table->string('transaction_id')->unique();         // store transaction id
            $table->string('product_id', 100)->index();
            $table->string('store', 20)->nullable();            // APP_STORE | PLAY_STORE | ...
            $table->string('environment', 20)->nullable();      // PRODUCTION | SANDBOX
            $table->decimal('price_usd', 10, 2)->nullable();    // webhook se
            $table->decimal('price_local', 10, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->timestamp('purchased_at')->nullable();
            // unclaimed = paisa mila, abhi kisi cheez par use nahi hua (consultation credit bhi)
            // claimed = course / consultation par lag gaya | refunded = Apple/Google ne refund kiya
            $table->string('status', 20)->default('unclaimed');
            $table->string('purchasable_type', 30)->nullable(); // course_booking | consultation_booking
            $table->unsignedBigInteger('purchasable_id')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            $table->string('source', 20)->default('api');       // api (app ne verify karwaya) | webhook
            $table->json('raw')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'product_id', 'status']);
            $table->index(['purchasable_type', 'purchasable_id']);
        });

        // Webhook events (duplicate event dobara process na ho + debugging)
        Schema::create('revenuecat_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('type', 50);
            $table->string('app_user_id')->nullable();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('revenuecat_events');
        Schema::dropIfExists('store_purchases');
        Schema::table('consultants', fn (Blueprint $t) => $t->dropColumn('store_product_id'));
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('store_product_id'));
    }
};
