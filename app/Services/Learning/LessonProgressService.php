<?php

namespace App\Services\Learning;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseModule;
use App\Models\CourseProgress;
use App\Models\QuizAttempt;
use App\Notifications\AppNotification;

/**
 * Course → Lessons (course_modules) → content (course_sessions) + aakhir mein quiz.
 *
 *  - Lesson complete  = us ka saara content complete + quiz pass (quiz na ho / sawal na hon to sirf content)
 *  - Course complete  = saare lessons complete → booking "completed" → certificate (CourseBooking hook)
 *  - Progress %       = (complete content + pass quiz) / (kul content + kul quiz)
 *
 * Ek baar "completed" hui booking wapas nahi khulti (admin baad mein quiz / content add kare tab bhi).
 */
class LessonProgressService
{
    /** Course ke modules + sessions + quiz (sawalon ki ginti) ek baar load */
    public function loadCurriculum(Course $course): Course
    {
        return $course->loadMissing([
            'modules.sessions',
            'modules.quiz' => fn ($q) => $q->withCount('questions'),
        ]);
    }

    /**
     * @return array{lessons: array<int, array>, total_steps: int, completed_steps: int, progress: int, completed: bool}
     *   lessons: module_id => [module, done_session_ids, contents_total, contents_done, contents_completed,
     *                          quiz (LessonQuiz|null, sirf sawal hon to), quiz_passed, best_score, attempts_count, completed]
     */
    public function summary(Course $course, ?int $userId): array
    {
        $this->loadCurriculum($course);

        $doneSessionIds = $userId
            ? CourseProgress::where('user_id', $userId)->where('course_id', $course->id)->pluck('session_id')->flip()
            : collect();

        $quizIds = $course->modules->pluck('quiz.id')->filter()->values();
        $attempts = $userId && $quizIds->isNotEmpty()
            ? QuizAttempt::where('user_id', $userId)->whereIn('quiz_id', $quizIds)->get(['quiz_id', 'score', 'passed'])->groupBy('quiz_id')
            : collect();

        $lessons = [];
        $total = $done = 0;

        foreach ($course->modules as $module) {
            $quiz = $module->quiz && $module->quiz->questions_count > 0 ? $module->quiz : null;
            $quizAttempts = $quiz ? $attempts->get($quiz->id, collect()) : collect();

            $sessionIds = $module->sessions->pluck('id');
            $doneIds = $sessionIds->filter(fn ($id) => $doneSessionIds->has($id))->values()->all();
            $contentsCompleted = count($doneIds) === $sessionIds->count();
            $quizPassed = $quiz ? $quizAttempts->contains('passed', true) : false;

            $lessons[$module->id] = [
                'module' => $module,
                'done_session_ids' => $doneIds,
                'contents_total' => $sessionIds->count(),
                'contents_done' => count($doneIds),
                'contents_completed' => $contentsCompleted,
                'quiz' => $quiz,
                'quiz_passed' => $quizPassed,
                'best_score' => $quizAttempts->max('score'),
                'attempts_count' => $quizAttempts->count(),
                'completed' => $contentsCompleted && (!$quiz || $quizPassed),
            ];

            $total += $sessionIds->count() + ($quiz ? 1 : 0);
            $done += count($doneIds) + ($quizPassed ? 1 : 0);
        }

        return [
            'lessons' => $lessons,
            'total_steps' => $total,
            'completed_steps' => $done,
            'progress' => $total ? (int) round($done / $total * 100) : 0,
            'completed' => $total > 0 && $done === $total,
        ];
    }

    /**
     * Content complete / quiz pass ke baad booking ka progress + status update.
     * $touched = jis lesson mein abhi kuch complete hua (lesson complete notification ke liye).
     */
    public function sync(CourseBooking $booking, ?CourseModule $touched = null, bool $notify = true): array
    {
        $course = $booking->course()->firstOrFail();
        $summary = $this->summary($course, $booking->user_id);

        if ($booking->course_status === 'completed') {
            return $summary; // completed wapas nahi khulta
        }

        $booking->progress = $summary['progress'];
        if ($summary['completed']) {
            $booking->course_status = 'completed';
        } elseif ($summary['completed_steps'] > 0) {
            $booking->course_status = 'in_progress';
        }
        $booking->save(); // completed → certificate (CourseBooking::saved)

        if ($notify) {
            $this->notify($booking, $course, $summary, $touched);
        }

        return $summary;
    }

    /** Lesson / course complete hone par "Course Progress" notification */
    private function notify(CourseBooking $booking, Course $course, array $summary, ?CourseModule $touched): void
    {
        $user = $booking->user()->first();
        if (!$user) {
            return;
        }

        if ($booking->course_status === 'completed') {
            $certificateId = $booking->certificate()->value('id');
            $user->notify(new AppNotification('courses', 'course_completed', 'Course completed!',
                "Congratulations! You completed {$course->name}." . ($certificateId ? ' Your certificate is ready.' : ''),
                ['course_id' => $course->id, 'booking_id' => $booking->id, 'certificate_id' => $certificateId], $course->feature_image));
            return;
        }

        if ($touched && ($summary['lessons'][$touched->id]['completed'] ?? false)) {
            $number = array_search($touched->id, array_keys($summary['lessons']), true) + 1;
            $user->notify(new AppNotification('courses', 'lesson_completed', 'Course progress',
                "You completed Lesson {$number}: {$touched->title}!",
                ['course_id' => $course->id, 'booking_id' => $booking->id, 'lesson_id' => $touched->id], $course->feature_image));
        }
    }
}
