<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Course Detail screen: "What you'll learn" + preview video
        Schema::table('courses', function (Blueprint $table) {
            $table->text('what_you_learn')->nullable()->after('description');
            $table->string('preview_video')->nullable()->after('feature_image');
        });

        // Lesson ki duration ("1h 3m") + Profile ke "Hours Learning"
        Schema::table('course_sessions', function (Blueprint $table) {
            $table->unsignedInteger('duration_seconds')->nullable()->after('mime_type');
        });

        // My Courses → "Recently Viewed"
        Schema::create('course_views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at');

            $table->unique(['user_id', 'course_id']);
            $table->index(['user_id', 'viewed_at']);
        });

        // Profile → "Save Content"
        Schema::create('saved_courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'course_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_courses');
        Schema::dropIfExists('course_views');
        Schema::table('course_sessions', fn (Blueprint $table) => $table->dropColumn('duration_seconds'));
        Schema::table('courses', fn (Blueprint $table) => $table->dropColumn(['what_you_learn', 'preview_video']));
    }
};
