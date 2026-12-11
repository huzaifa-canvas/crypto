<?php

namespace App\Console\Commands;

use App\Models\LessonQuiz;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Saare lesson quiz (sawal, options, attempts, jawab) CSV mein, asal IDs ke saath.
 * --delete: backup check hone ke baad saare quiz delete (attempts bhi, DB cascade).
 * Wapas: php artisan quizzes:restore {folder}
 */
class QuizBackup extends Command
{
    protected $signature = 'quizzes:backup {--delete : Delete every quiz after the backup is written and checked}';

    protected $description = 'Save every lesson quiz with its questions, options and attempts to CSV files (optionally delete them)';

    /** Restore isi order mein hota hai (parent pehle) */
    public const TABLES = ['lesson_quizzes', 'quiz_questions', 'quiz_options', 'quiz_attempts', 'quiz_attempt_answers'];

    /** CSV mein NULL (khali string se alag) */
    public const NULL = '\N';

    public function handle(): int
    {
        $dir = config('quiz.backup_path') . DIRECTORY_SEPARATOR . now()->format('Y-m-d_His');
        File::ensureDirectoryExists($dir);

        $counts = [];
        foreach (self::TABLES as $table) {
            $counts[$table] = $this->writeTable($table, "{$dir}/{$table}.csv");
        }
        $this->writeReadable("{$dir}/quizzes-readable.csv");

        // Likhi hui files dobara parh kar ginti milao, tabhi delete
        foreach (self::TABLES as $table) {
            $rows = count(self::readCsv("{$dir}/{$table}.csv"));
            if ($rows !== $counts[$table] || $rows !== DB::table($table)->count()) {
                $this->error("Backup check failed for {$table}. Nothing was deleted.");

                return self::FAILURE;
            }
        }

        $this->table(['Table', 'Rows'], collect($counts)->map(fn ($n, $t) => [$t, $n])->values()->all());
        $this->info("Backup saved in {$dir}");

        if ($this->option('delete')) {
            DB::transaction(fn () => LessonQuiz::query()->delete()); // questions, options, attempts, answers: DB cascade
            $this->info('Deleted ' . $counts['lesson_quizzes'] . ' quizzes and ' . $counts['quiz_attempts'] . ' attempts.');
            $this->line('Restore later with: php artisan quizzes:restore "' . $dir . '"');
        }

        return self::SUCCESS;
    }

    private function writeTable(string $table, string $path): int
    {
        $columns = DB::getSchemaBuilder()->getColumnListing($table);
        $out = fopen($path, 'w');
        fputcsv($out, $columns);
        $count = 0;
        DB::table($table)->orderBy('id')->chunk(500, function ($rows) use ($out, $columns, &$count) {
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($c) => $row->{$c} ?? self::NULL, $columns));
                $count++;
            }
        });
        fclose($out);

        return $count;
    }

    /** Sirf parhne ke liye (Excel): har option ek line */
    private function writeReadable(string $path): void
    {
        $out = fopen($path, 'w');
        fputs($out, "\xEF\xBB\xBF"); // Excel UTF-8
        fputcsv($out, ['Course', 'Lesson', 'Pass %', 'Question #', 'Type', 'Question', 'Explanation', 'Option', 'Correct']);

        $quizzes = LessonQuiz::with(['module.course', 'questions.options'])->orderBy('course_id')->orderBy('module_id')->get();
        foreach ($quizzes as $quiz) {
            foreach ($quiz->questions as $n => $question) {
                foreach ($question->options as $option) {
                    fputcsv($out, [
                        $quiz->module?->course?->name, $quiz->module?->title, $quiz->pass_percentage, $n + 1,
                        $question->typeLabel(), $question->question, $question->explanation, $option->text, $option->is_correct ? 'Yes' : '',
                    ]);
                }
            }
        }
        fclose($out);
    }

    /** @return array<int, array<string, string|null>> */
    public static function readCsv(string $path): array
    {
        $in = fopen($path, 'r');
        $columns = fgetcsv($in);
        $rows = [];
        while (($line = fgetcsv($in)) !== false) {
            if ($line === [null]) {
                continue; // khali line
            }
            $rows[] = array_combine($columns, array_map(fn ($v) => $v === self::NULL ? null : $v, $line));
        }
        fclose($in);

        return $rows;
    }
}
