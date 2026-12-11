<?php

use App\Http\Controllers\Admin\QuizController;
use App\Http\Controllers\Admin\QuizResultController;
use App\Http\Middleware\EnsureQuizAdminEnabled;
use Illuminate\Support\Facades\Route;

// Lesson quizzes + results (admin.php ke andar: ['auth','admin'], /admin prefix, "admin." name prefix)
// {module} = lesson (course_modules). Filhal band: config/quiz.php (QUIZ_ADMIN_ENABLED) → warna 404

Route::middleware(EnsureQuizAdminEnabled::class)->group(function () {
    Route::get('/lessons/{module}/quiz', [QuizController::class, 'edit'])->name('quizzes.edit');
    Route::put('/lessons/{module}/quiz', [QuizController::class, 'update'])->name('quizzes.update');
    Route::post('/lessons/{module}/quiz/questions', [QuizController::class, 'storeQuestions'])->name('quizzes.questions.store');
    Route::get('/quiz-questions/{question}/edit', [QuizController::class, 'editQuestion'])->name('quizzes.questions.edit');
    Route::put('/quiz-questions/{question}', [QuizController::class, 'updateQuestion'])->name('quizzes.questions.update');
    Route::delete('/quiz-questions/{question}', [QuizController::class, 'destroyQuestion'])->name('quizzes.questions.destroy');

    Route::get('/quiz-results', [QuizResultController::class, 'index'])->name('quiz-results.index');
    Route::get('/quiz-results/{attempt}', [QuizResultController::class, 'show'])->name('quiz-results.show');
});
