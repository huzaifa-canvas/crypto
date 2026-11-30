<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Trading", "Portfolio", "DeFi": app ke specialization tabs
        Schema::create('consultation_specializations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->string('slug', 70)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        // Consultants sirf admin banata hai
        Schema::create('consultants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();          // "Professional Crypto Trader"
            $table->text('about')->nullable();
            $table->string('photo')->nullable();
            $table->json('expertise')->nullable();          // ["Trading", "Technical Analysis"]
            $table->decimal('hourly_rate', 10, 2)->default(0);
            $table->unsignedSmallInteger('session_duration')->default(60); // minutes
            $table->string('session_title')->default('1-on-1 Consultation');
            $table->string('timezone', 64)->default('UTC'); // availability is timezone mein hai
            $table->unsignedSmallInteger('min_notice_hours')->default(2); // itne ghante pehle tak booking
            $table->unsignedSmallInteger('max_advance_days')->default(60);
            $table->decimal('rating', 3, 2)->default(0);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->boolean('is_featured')->default(false);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('consultant_specialization', function (Blueprint $table) {
            $table->foreignId('consultant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('specialization_id')->constrained('consultation_specializations')->cascadeOnDelete();
            $table->primary(['consultant_id', 'specialization_id']);
        });

        // Weekly schedule: e.g. Monday 14:00-18:00 → 2, 3, 4, 5 PM slots
        Schema::create('consultant_availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Sunday ... 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();

            $table->index(['consultant_id', 'day_of_week']);
        });

        Schema::create('consultation_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('consultant_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at'); // UTC
            $table->dateTime('ends_at');   // UTC
            $table->unsignedSmallInteger('duration_minutes');
            $table->text('topic')->nullable();
            $table->string('status', 20)->default('pending'); // pending | confirmed | completed | cancelled
            // Payment (RevenueCat in-app purchase; charge_id = store transaction id)
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('currency', 3)->default('usd');
            $table->string('payment_status', 20)->default('pending'); // pending | paid | failed | refund_pending | refunded
            $table->string('charge_id')->nullable();
            $table->string('refund_id')->nullable();
            // Video call baad mein (Agora / Zoom): abhi khali
            $table->string('meeting_provider', 20)->nullable();
            $table->string('meeting_id')->nullable();
            $table->text('meeting_url')->nullable();
            $table->json('meeting_meta')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancelled_by', 10)->nullable(); // user | admin
            $table->text('cancel_reason')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['consultant_id', 'starts_at']);
            $table->index(['user_id', 'starts_at']);
            $table->index(['status', 'starts_at']);
        });

        Schema::create('consultant_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consultant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('booking_id')->unique()->constrained('consultation_bookings')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('review')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consultant_reviews');
        Schema::dropIfExists('consultation_bookings');
        Schema::dropIfExists('consultant_availabilities');
        Schema::dropIfExists('consultant_specialization');
        Schema::dropIfExists('consultants');
        Schema::dropIfExists('consultation_specializations');
    }
};
