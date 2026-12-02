<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Har session kisi module ka hota hai. Pehle module delete par sessions ka module_id NULL ho jata tha
 * aur API unhein alag "Lessons" module bana kar dikhati thi (purane seeder sessions bhi aise hi the).
 * Ab: bina module ke sessions hata do, aur module delete par uske sessions bhi delete (cascade).
 */
return new class extends Migration
{
    public function up(): void
    {
        // course_progress ke rows FK cascade se khud hat jate hain
        DB::table('course_sessions')->whereNull('module_id')->delete();

        // SQLite (tests) foreign key badal nahi sakta; wahan model events kaam karte hain
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('course_sessions', function (Blueprint $table) {
                $table->dropForeign(['module_id']);
                $table->foreign('module_id')->references('id')->on('course_modules')->cascadeOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('course_sessions', function (Blueprint $table) {
                $table->dropForeign(['module_id']);
                $table->foreign('module_id')->references('id')->on('course_modules')->nullOnDelete();
            });
        }
    }
};
