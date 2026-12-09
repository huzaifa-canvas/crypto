<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseModule;
use App\Models\LessonQuiz;
use App\Models\QuizQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Lesson ka quiz: passing % + sawal (single / multiple / true-false), unke options aur explanation (optional).
 * Quiz row pehla sawal ya passing % save karne par banti hai.
 */
class QuizController extends Controller
{
    public function edit(CourseModule $module)
    {
        $module->load('course');
        $quiz = $module->quiz()->with('questions.options')->withCount('attempts')->first();
        $lessonNumber = $module->course->modules()->pluck('id')->search($module->id) + 1;

        return view('admin.quizzes.edit', compact('module', 'quiz', 'lessonNumber'));
    }

    public function update(Request $request, CourseModule $module)
    {
        $data = $request->validate(['pass_percentage' => 'required|integer|min:1|max:100']);

        $this->quizFor($module)->update($data);

        return back()->with('success', 'Passing score saved.');
    }

    /** Ek saath kai sawal: questions[i][type|question|options][j][text|correct]. Koi ek bhi galat ho to kuch save nahi. */
    public function storeQuestions(Request $request, CourseModule $module)
    {
        $request->validate(['questions' => 'required|array|min:1|max:50'], [
            'questions.required' => 'Add at least one question.',
            'questions.max' => 'You can save at most 50 questions at a time.',
        ]);

        $items = [];
        $errors = [];
        foreach (array_values($request->input('questions')) as $i => $input) {
            [$items[], $itemErrors] = $this->normalize(is_array($input) ? $input : [], "questions.{$i}.");
            $errors += $itemErrors;
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $quiz = $this->quizFor($module);

        DB::transaction(function () use ($quiz, $items) {
            $order = (int) $quiz->questions()->max('sort_order');
            foreach ($items as $data) {
                $question = $quiz->questions()->create([
                    'type' => $data['type'],
                    'question' => $data['question'],
                    'explanation' => $data['explanation'],
                    'sort_order' => ++$order,
                ]);
                $question->options()->createMany($data['options']);
            }
        });

        $count = count($items);

        return redirect()->route('admin.quizzes.edit', $module)
            ->with('success', $count === 1 ? 'Question added.' : "{$count} questions added.");
    }

    public function editQuestion(QuizQuestion $question)
    {
        $question->load('options', 'quiz.module.course');

        return view('admin.quizzes.question', compact('question'));
    }

    public function updateQuestion(Request $request, QuizQuestion $question)
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($question, $data) {
            $question->update(['type' => $data['type'], 'question' => $data['question'], 'explanation' => $data['explanation']]);
            $question->options()->delete(); // purane attempts mein options ki copy hai, history safe
            $question->options()->createMany($data['options']);
        });

        return redirect()->route('admin.quizzes.edit', $question->quiz->module_id)->with('success', 'Question updated.');
    }

    public function destroyQuestion(QuizQuestion $question)
    {
        $moduleId = $question->quiz->module_id;
        $question->delete();

        return redirect()->route('admin.quizzes.edit', $moduleId)->with('success', 'Question deleted.');
    }

    private function quizFor(CourseModule $module): LessonQuiz
    {
        return LessonQuiz::firstOrCreate(['module_id' => $module->id], ['course_id' => $module->course_id, 'pass_percentage' => 70]);
    }

    /** Edit page: ek sawal */
    private function validated(Request $request): array
    {
        [$data, $errors] = $this->normalize($request->all());
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
    }

    /**
     * Ek sawal check + saaf. Single / True-False: exactly 1 sahi; Multiple: kam se kam 1 sahi; options 2–10.
     * Errors ke keys "{$prefix}question" / "{$prefix}options" / "{$prefix}type" (har field ka pehla message).
     *
     * @return array{0: array|null, 1: array<string, string>}
     */
    private function normalize(array $input, string $prefix = ''): array
    {
        $validator = Validator::make($input, [
            'type' => ['required', Rule::in(array_keys(QuizQuestion::TYPES))],
            'question' => 'required|string|max:2000',
            'explanation' => 'nullable|string|max:2000',
            'options' => 'required|array|min:2|max:10',
            'options.*' => 'array',
            'options.*.text' => 'required|string|max:500',
            'options.*.correct' => 'nullable|boolean',
        ], [
            'question.required' => 'Write the question.',
            'options.required' => 'Add at least 2 options.',
            'options.min' => 'Add at least 2 options.',
            'options.max' => 'A question can have at most 10 options.',
            'options.*.text.required' => 'Every option needs some text.',
        ]);

        $errors = [];
        foreach ($validator->errors()->messages() as $key => $messages) {
            $field = str_starts_with($key, 'options') ? 'options' : $key; // options.2.text → options
            $errors[$prefix . $field] ??= $messages[0];
        }
        if ($errors) {
            return [null, $errors];
        }

        $data = $validator->validated();
        $data['question'] = trim($data['question']);
        $data['explanation'] = trim((string) ($data['explanation'] ?? '')) ?: null; // optional
        $options = array_values($data['options']);

        if ($data['type'] === QuizQuestion::TRUE_FALSE) {
            // Hamesha 2 fixed options
            $options = [
                ['text' => 'True', 'correct' => !empty($options[0]['correct'])],
                ['text' => 'False', 'correct' => !empty($options[1]['correct'])],
            ];
        }

        $correct = count(array_filter($options, fn ($o) => !empty($o['correct'])));
        if ($data['type'] === QuizQuestion::MULTIPLE && $correct < 1) {
            return [null, [$prefix . 'options' => 'Mark at least one option as correct.']];
        }
        if ($data['type'] !== QuizQuestion::MULTIPLE && $correct !== 1) {
            return [null, [$prefix . 'options' => 'Mark exactly one option as correct.']];
        }

        $data['options'] = array_map(fn ($o, $i) => [
            'text' => trim($o['text']),
            'is_correct' => !empty($o['correct']),
            'sort_order' => $i + 1,
        ], $options, array_keys($options));

        return [$data, []];
    }
}
