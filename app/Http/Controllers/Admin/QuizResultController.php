<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\LessonQuiz;
use App\Models\QuizAttempt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Quiz results: har attempt (view=attempts) ya learner + course ka summary (view=learners).
 * Filters: course, lesson, learner (naam / email / user id), result.
 */
class QuizResultController extends Controller
{
    public function index(Request $request)
    {
        $view = $request->query('view') === 'learners' ? 'learners' : 'attempts';
        $courses = Course::orderBy('name')->get(['id', 'name']);
        $lessons = $request->filled('course')
            ? CourseModule::where('course_id', $request->integer('course'))->orderBy('sort_order')->orderBy('id')->get(['id', 'title'])
            : collect();
        $filterUser = $request->filled('user') ? User::withTrashed()->find($request->integer('user')) : null;

        $base = $this->filtered($request);

        $stats = (clone $base)->toBase()
            ->selectRaw('count(*) as attempts, sum(case when passed = 1 then 1 else 0 end) as passed, avg(score) as avg_score, count(distinct user_id) as learners')
            ->first();

        if ($view === 'learners') {
            $rows = (clone $base)
                ->selectRaw('user_id, course_id, count(*) as attempts_count, count(distinct case when passed = 1 then module_id end) as lessons_passed, max(score) as best_score, avg(score) as avg_score, max(created_at) as last_attempt_at')
                ->groupBy('user_id', 'course_id')
                ->orderByDesc('last_attempt_at')
                ->with(['user' => fn ($q) => $q->withTrashed(), 'course:id,name'])
                ->paginate(20)->withQueryString();

            // Har course mein kitne lessons ka quiz hai (sirf jin mein sawal hain)
            $quizzesPerCourse = LessonQuiz::has('questions')->whereIn('course_id', $rows->pluck('course_id')->unique())
                ->selectRaw('course_id, count(*) as total')->groupBy('course_id')->pluck('total', 'course_id');
        } else {
            $rows = (clone $base)->with(['user' => fn ($q) => $q->withTrashed(), 'course:id,name', 'module:id,title'])
                ->latest('id')->paginate(20)->withQueryString();
            $quizzesPerCourse = collect();
        }

        return view('admin.quiz-results.index', compact('view', 'rows', 'stats', 'courses', 'lessons', 'filterUser', 'quizzesPerCourse'));
    }

    public function show(QuizAttempt $attempt)
    {
        $attempt->load(['user' => fn ($q) => $q->withTrashed(), 'course:id,name', 'module:id,title', 'answers']);
        $attemptNumber = QuizAttempt::where('quiz_id', $attempt->quiz_id)->where('user_id', $attempt->user_id)
            ->where('id', '<=', $attempt->id)->count();

        return view('admin.quiz-results.show', compact('attempt', 'attemptNumber'));
    }

    private function filtered(Request $request): Builder
    {
        return QuizAttempt::query()
            ->when($request->filled('course'), fn ($q) => $q->where('course_id', $request->integer('course')))
            ->when($request->filled('lesson'), fn ($q) => $q->where('module_id', $request->integer('lesson')))
            ->when($request->filled('user'), fn ($q) => $q->where('user_id', $request->integer('user')))
            ->when(in_array($request->query('result'), ['passed', 'failed'], true),
                fn ($q) => $q->where('passed', $request->query('result') === 'passed'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->whereHas('user', fn ($u) => $u->withTrashed()->where(fn ($w) => $w
                    ->where('first_name', 'like', $term)->orWhere('last_name', 'like', $term)->orWhere('email', 'like', $term)));
            });
    }
}
