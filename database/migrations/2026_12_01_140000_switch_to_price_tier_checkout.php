<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Har course / consultant ka alag product ID nahi: $5 price tiers (bca_5 ... bca_1000).
 * Checkout order: kis cheez ke liye, list price, wallet se kitna, baqi kitna aur kaunsa product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['store_product_id']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('store_product_id');
        });
        Schema::table('consultants', function (Blueprint $table) {
            $table->dropIndex(['store_product_id']);
        });
        Schema::table('consultants', function (Blueprint $table) {
            $table->dropColumn('store_product_id');
        });

        Schema::create('checkout_orders', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 30);                  // course | consultation_booking
            $table->unsignedBigInteger('item_id');
            $table->decimal('list_price', 10, 2);
            $table->decimal('wallet_amount', 10, 2)->default(0); // wallet se discount
            $table->decimal('payable_amount', 10, 2);           // RevenueCat se
            $table->string('product_id', 50);                   // bca_130
            $table->string('status', 20)->default('pending');   // pending | paid | cancelled | expired
            $table->foreignId('store_purchase_id')->nullable()->constrained('store_purchases')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['user_id', 'status', 'product_id']);
            $table->index(['item_type', 'item_id']);
            $table->index(['status', 'expires_at']);
        });

        // Purani test prices ko $5 ke multiple par (warna khareedi nahi ja sakti)
        foreach (DB::table('courses')->where('price', '>', 0)->get(['id', 'price']) as $course) {
            $rounded = max(5, min(1000, round($course->price / 5) * 5));
            DB::table('courses')->where('id', $course->id)->update(['price' => $rounded]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_orders');
        Schema::table('courses', fn (Blueprint $t) => $t->string('store_product_id', 100)->nullable()->index());
        Schema::table('consultants', fn (Blueprint $t) => $t->string('store_product_id', 100)->nullable()->index());
    }
};
