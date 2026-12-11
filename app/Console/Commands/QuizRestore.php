<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/**
 * quizzes:backup ka folder wapas DB mein, asal IDs ke saath.
 * Chhod deta hai: jis lesson ka ab wujood nahi, jis lesson mein ab naya quiz hai, jis user ka ab wujood nahi.
 * Aakhir mein progress dobara (completed booking kabhi wapas nahi hoti).
 */
class QuizRestore extends Command
{
    protected $signature = 'quizzes:restore {folder : Backup folder made by quizzes:backup}';

    protected $description = 'Put back the quizzes, questions, options and attempts from a quizzes:backup folder';

    public function handle(): int
    {
        $dir = rtrim($this->argument('folder'), '/\\');
        foreach (QuizBackup::TABLES as $table) {
            if (!is_file("{$dir}/{$table}.csv")) {
                $this->error("Missing {$dir}/{$table}.csv");

                return self::FAILURE;
            }
        }
        $data = [];
        foreach (QuizBackup::TABLES as $table) {
            $data[$table] = QuizBackup::readCsv("{$dir}/{$table}.csv");
        }

        $done = DB::transaction(function () use ($data) {
            $modules = DB::table('course_modules')->pluck('id')->flip();
            $taken = DB::table('lesson_quizzes')->pluck('module_id')->flip();
            $existingQuizIds = DB::table('lesson_quizzes')->pluck('id')->flip();
            $users = DB::table('users')->pluck('id')->flip();

            $quizzes = array_values(array_filter($data['lesson_quizzes'], fn ($q) => isset($modules[$q['module_id']]) && !isset($taken[$q['module_id']]) && !isset($existingQuizIds[$q['id']])));
            $quizIds = array_flip(array_column($quizzes, 'id'));

            $questions = array_values(array_filter($data['quiz_questions'], fn ($q) => isset($quizIds[$q['quiz_id']])));
            $questionIds = array_flip(array_column($questions, 'id'));

            $options = array_values(array_filter($data['quiz_options'], fn ($o) => isset($questionIds[$o['question_id']])));

            $attempts = array_values(array_filter($data['quiz_attempts'], fn ($a) => isset($quizIds[$a['quiz_id']]) && isset($users[$a['user_id']])));
            $attemptIds = array_flip(array_column($attempts, 'id'));

            $answers = array_values(array_filter($data['quiz_attempt_answers'], fn ($a) => isset($attemptIds[$a['attempt_id']])));
            foreach ($answers as &$answer) {
                if ($answer['question_id'] !== null && !isset($questionIds[$answer['question_id']])) {
                    $answer['question_id'] = null; // sawal backup se pehle hi delete ho chuka tha
                }
            }
            unset($answer);

            $rows = compact('quizzes', 'questions', 'options', 'attempts', 'answers');
            $map = ['quizzes' => 'lesson_quizzes', 'questions' => 'quiz_questions', 'options' => 'quiz_options', 'attempts' => 'quiz_attempts', 'answers' => 'quiz_attempt_answers'];
            foreach ($map as $key => $table) {
                foreach (array_chunk($rows[$key], 500) as $chunk) {
                    DB::table($table)->insert($chunk);
                }
            }

            return array_map('count', $rows) + ['skipped_quizzes' => count($data['lesson_quizzes']) - count($quizzes)];
        });

        $this->table(['Restored', 'Rows'], collect($done)->except('skipped_quizzes')->map(fn ($n, $k) => [$k, $n])->values()->all());
        if ($done['skipped_quizzes']) {
            $this->warn("{$done['skipped_quizzes']} quiz(zes) skipped: their lesson was deleted or already has a quiz.");
        }

        Artisan::call('courses:recalculate-progress', [], $this->output);

        return self::SUCCESS;
    }
}
