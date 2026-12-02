<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * courses.payment_status (enum unpaid|paid) ka naam confusing tha: ye payment nahi, sirf Free/Paid tha.
 * Ab boolean is_free: 1 = Free, 0 = Paid. Free course ki price hamesha 0.
 * (course_bookings.payment_status alag cheez hai, wo waisa hi hai.)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_free')->default(true)->after('price');
        });

        DB::table('courses')->update(['is_free' => DB::raw("CASE WHEN payment_status = 'paid' THEN 0 ELSE 1 END")]);
        DB::table('courses')->where('is_free', true)->update(['price' => 0]);

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('payment_status');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid')->after('status');
        });

        DB::table('courses')->update(['payment_status' => DB::raw("CASE WHEN is_free = 1 THEN 'unpaid' ELSE 'paid' END")]);

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('is_free');
        });
    }
};
