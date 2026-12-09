<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\CourseBooking;
use App\Models\CourseModule;
use App\Models\LessonQuiz;
use App\Models\QuizAttempt;
use App\Models\QuizOption;
use App\Models\QuizQuestion;
use App\Services\Certificates\CertificateService;
use App\Services\Learning\QuizService;
use Illuminate\Http\Request;

/**
 * Lesson ke aakhir ka quiz. {lessonId} = curriculum.lessons[].id
 *
 *   GET  /lessons/{lessonId}/quiz            sawal + options (`is_correct` ke saath: app har jawab khud check karta hai)
 *   POST /lessons/{lessonId}/quiz/submit     saare jawab → score, pass/fail, attempt save
 *   GET  /lessons/{lessonId}/quiz/attempts   apne saare attempts
 */
class QuizController extends Controller
{
    public function show(Request $request, int $lessonId)
    {
        [$booking, $quiz] = $this->resolve($request, $lessonId);
        $quiz->load('questions.options');
        $attempts = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $booking->user_id)->get(['score', 'passed']);
        $passed = $attempts->contains('passed', true);

        return response()->json([
            'status' => true,
            'data' => [
                'id' => $quiz->id,
                'lesson_id' => $quiz->module_id,
                'lesson_title' => $quiz->module->title,
                'pass_percentage' => $quiz->pass_percentage,
                'questions_count' => $quiz->questions->count(),
                'passed' => $passed,
                'can_attempt' => !$passed,
                'best_score' => $attempts->max('score'),
                'attempts_count' => $attempts->count(),
                // Har baar naya random order: sawal bhi, options bhi (True/False hamesha "True, False").
                // Submit IDs se hota hai, is liye order se scoring par asar nahi.
                'questions' => $quiz->questions->shuffle()->values()->map(fn (QuizQuestion $q, $i) => [
                    'id' => $q->id,
                    'number' => $i + 1,
                    'type' => $q->type,
                    'question' => $q->question,
                    'explanation' => $q->explanation, // option chunne ke baad dikhao (null = kuch nahi)
                    'correct_count' => $q->options->where('is_correct', true)->count(),
                    'options' => ($q->type === QuizQuestion::TRUE_FALSE ? $q->options : $q->options->shuffle())
                        ->map(fn (QuizOption $o) => [
                            'id' => $o->id,
                            'text' => $o->text,
                            'is_correct' => $o->is_correct,
                        ])->values(),
                ])->values(),
            ],
        ]);
    }

    public function submit(Request $request, int $lessonId, QuizService $quizzes, CertificateService $certificates)
    {
        $request->validate([
            'answers' => 'required|array|min:1',
            'answers.*.question_id' => 'required|integer|distinct',
            'answers.*.option_ids' => 'required|array|min:1',
            'answers.*.option_ids.*' => 'integer',
        ]);

        [$booking, $quiz] = $this->resolve($request, $lessonId);

        if ($quizzes->hasPassed($quiz, $booking->user_id)) {
            return response()->json(['status' => false, 'message' => 'You have already passed this quiz.'], 409);
        }

        ['attempt' => $attempt, 'summary' => $summary] = $quizzes->submit($booking, $quiz, $request->input('answers'));
        $lesson = $summary['lessons'][$quiz->module_id];
        $number = QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $booking->user_id)->where('id', '<=', $attempt->id)->count();

        $booking->refresh();
        $certificate = $booking->course_status === 'completed' && $booking->certificate
            ? $certificates->ensurePdf($booking->certificate)->toApiArray()
            : null;

        return response()->json([
            'status' => true,
            'message' => $attempt->passed ? 'Quiz passed!' : 'Quiz not passed. You can try again.',
            'data' => [
                'attempt' => $attempt->toApiArray($number, true),
                'can_retake' => !$attempt->passed,
                'lesson' => [
                    'id' => $quiz->module_id,
                    'contents_completed' => $lesson['contents_completed'],
                    'completed' => $lesson['completed'],
                ],
                'progress' => (int) $booking->progress,
                'course_status' => $booking->course_status,
                'certificate' => $certificate,
            ],
        ]);
    }

    public function attempts(Request $request, int $lessonId)
    {
        [$booking, $quiz] = $this->resolve($request, $lessonId);

        $attempts = QuizAttempt::with('answers')->where('quiz_id', $quiz->id)->where('user_id', $booking->user_id)
            ->orderBy('id')->get()
            ->map(fn (QuizAttempt $a, $i) => $a->toApiArray($i + 1, true))
            ->reverse()->values(); // naya pehle

        return response()->json(['status' => true, 'data' => $attempts]);
    }

    /** Lesson ka quiz (sawalon ke saath) + learner ki paid booking. Enrolled na ho / quiz na ho → 404 / 403 */
    private function resolve(Request $request, int $lessonId): array
    {
        $module = CourseModule::findOrFail($lessonId);

        $booking = CourseBooking::where('user_id', $request->user()->id)->where('course_id', $module->course_id)
            ->where('payment_status', 'paid')->latest('id')->first();
        abort_unless($booking, 403, 'Enroll in this course to take the quiz.');

        $quiz = LessonQuiz::with('module')->where('module_id', $module->id)->has('questions')->first();
        abort_unless($quiz, 404, 'This lesson has no quiz.');

        return [$booking, $quiz];
    }
}
