<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Course complete hone par certificate (PDF). Har user ko har course ka ek hi certificate.
 * recipient_name / course_name issue ke waqt ki copy hain (baad mein naam badle to certificate wahi rahe).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('course_certificates', function (Blueprint $table) {
            $table->id();
            $table->string('certificate_no', 32)->nullable()->unique(); // CCA-2026-0001 (id milne ke baad set)
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient_name');
            $table->string('course_name');
            $table->timestamp('issued_at');
            $table->string('file_path')->nullable(); // public disk: certificates/<random>.pdf
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_certificates');
    }
};
