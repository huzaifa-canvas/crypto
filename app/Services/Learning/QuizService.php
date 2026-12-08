<?php

namespace App\Services\Learning;

use App\Models\CourseBooking;
use App\Models\LessonQuiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Quiz submit + scoring. App har jawab khud check karke dikhata hai; score yahan dobara banta hai (app ka score nahi maana jata).
 *
 * Sawal sahi = jo options chune woh bilkul sahi options ke barabar (multiple mein saare sahi chune, koi galat nahi).
 * Pass = score % >= quiz ka passing %. Pass ke baad dobara attempt nahi; fail par unlimited retakes.
 */
class QuizService
{
    public function __construct(private LessonProgressService $progress) {}

    /** Learner ne yeh quiz pass kar liya? */
    public function hasPassed(LessonQuiz $quiz, int $userId): bool
    {
        return QuizAttempt::where('quiz_id', $quiz->id)->where('user_id', $userId)->where('passed', true)->exists();
    }

    /**
     * @param  array<int, array{question_id: int, option_ids: array<int>}>  $answers  har sawal ka jawab
     * @return array{attempt: QuizAttempt, summary: array}
     */
    public function submit(CourseBooking $booking, LessonQuiz $quiz, array $answers): array
    {
        $quiz->load('questions.options', 'module');
        $questions = $quiz->questions->keyBy('id');

        // Har sawal ka exactly ek jawab (admin ne beech mein sawal badle hon to app quiz dobara load kare)
        $given = collect($answers)->keyBy(fn ($a) => (int) $a['question_id']);
        if ($given->keys()->sort()->values()->all() !== $questions->keys()->sort()->values()->all()) {
            throw ValidationException::withMessages(['answers' => 'Please answer every question. If the quiz has changed, reload it and try again.']);
        }

        $rows = [];
        $correctCount = 0;
        foreach ($questions as $question) {
            $selected = collect($given[$question->id]['option_ids'])->map(fn ($id) => (int) $id)->unique()->values();
            $options = $question->options->keyBy('id');

            if ($selected->isEmpty() || $selected->contains(fn ($id) => !$options->has($id))) {
                throw ValidationException::withMessages(['answers' => "Invalid options for question {$question->id}."]);
            }
            if ($question->type !== QuizQuestion::MULTIPLE && $selected->count() > 1) {
                throw ValidationException::withMessages(['answers' => "Question {$question->id} accepts only one option."]);
            }

            $correctIds = $question->options->where('is_correct', true)->pluck('id')->sort()->values();
            $isCorrect = $selected->sort()->values()->all() === $correctIds->all();
            $correctCount += $isCorrect ? 1 : 0;

            $snapshot = fn ($ids) => $question->options->whereIn('id', $ids)
                ->map(fn ($o) => ['id' => $o->id, 'text' => $o->text])->values()->all();

            $rows[] = [
                'question_id' => $question->id,
                'question_type' => $question->type,
                'question' => $question->question,
                'selected_options' => $snapshot($selected),
                'correct_options' => $snapshot($correctIds),
                'is_correct' => $isCorrect,
            ];
        }

        $total = $questions->count();

        $attempt = DB::transaction(function () use ($booking, $quiz, $rows, $correctCount, $total) {
            // Ek saath do submit: booking lock, phir dobara check ke pehle pass to nahi
            CourseBooking::whereKey($booking->id)->lockForUpdate()->first();
            if ($this->hasPassed($quiz, $booking->user_id)) {
                abort(409, 'You have already passed this quiz.');
            }

            $attempt = QuizAttempt::create([
                'quiz_id' => $quiz->id,
                'user_id' => $booking->user_id,
                'course_id' => $quiz->course_id,
                'module_id' => $quiz->module_id,
                'correct_count' => $correctCount,
                'total_questions' => $total,
                'score' => (int) round($correctCount / $total * 100),
                'pass_percentage' => $quiz->pass_percentage,
                // Rounding se pass na ho: 2/3 = 66.67% aur passing 67% → fail
                'passed' => $correctCount * 100 >= $quiz->pass_percentage * $total,
            ]);
            $attempt->answers()->createMany($rows);

            return $attempt;
        });

        $summary = $attempt->passed
            ? $this->progress->sync($booking, $quiz->module)
            : $this->progress->summary($booking->course()->firstOrFail(), $booking->user_id);

        return ['attempt' => $attempt->load('answers'), 'summary' => $summary];
    }
}
