<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Har lesson (course_modules) ke aakhir mein ek quiz. Quiz mein jitne chahe sawal, har sawal mein jitne chahe options.
 * Lesson complete = saara content complete + quiz pass (quiz na ho to sirf content).
 *
 * quiz_attempt_answers mein sawal / options ki copy: admin baad mein sawal badle ya delete kare to bhi history sahi rahe.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lesson_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->unique()->constrained('course_modules')->cascadeOnDelete();
            $table->unsignedTinyInteger('pass_percentage')->default(70);
            $table->timestamps();
        });

        Schema::create('quiz_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('lesson_quizzes')->cascadeOnDelete();
            $table->string('type', 20); // single | multiple | true_false
            $table->text('question');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('quiz_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained('quiz_questions')->cascadeOnDelete();
            $table->string('text', 500);
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('lesson_quizzes')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('module_id')->constrained('course_modules')->cascadeOnDelete();
            $table->unsignedInteger('correct_count');
            $table->unsignedInteger('total_questions');
            $table->unsignedTinyInteger('score');           // %
            $table->unsignedTinyInteger('pass_percentage'); // us waqt ka passing %
            $table->boolean('passed');
            $table->timestamps();

            $table->index(['user_id', 'quiz_id']);
            $table->index(['course_id', 'created_at']);
        });

        Schema::create('quiz_attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts')->cascadeOnDelete();
            $table->foreignId('question_id')->nullable()->constrained('quiz_questions')->nullOnDelete();
            $table->string('question_type', 20);
            $table->text('question');
            $table->json('selected_options'); // [{id, text}]
            $table->json('correct_options');  // [{id, text}]
            $table->boolean('is_correct');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempt_answers');
        Schema::dropIfExists('quiz_attempts');
        Schema::dropIfExists('quiz_options');
        Schema::dropIfExists('quiz_questions');
        Schema::dropIfExists('lesson_quizzes');
    }
};
