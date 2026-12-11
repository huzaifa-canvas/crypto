<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseModule;
use App\Models\CourseSession;
use App\Models\LessonQuiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * quizzes:backup --delete → quizzes:restore; admin quiz pages flag se band.
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=QuizBackupTest
 */
class QuizBackupTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    private const TABLES = ['lesson_quizzes', 'quiz_questions', 'quiz_options', 'quiz_attempts', 'quiz_attempt_answers'];

    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Sirf SQLite (in-memory) par chalta hai.');
        }
        $this->baseRefreshDatabase();
    }

    private string $backupPath;

    protected function setUp(): void
    {
        parent::setUp();
        // Asal backups (storage/app/quiz-backups) ko kabhi na chhuo
        $this->backupPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'quiz-backup-test-' . uniqid();
        config(['quiz.backup_path' => $this->backupPath]);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->backupPath);
        parent::tearDown();
    }

    private function seedQuiz(): array
    {
        $user = User::factory()->create();
        $course = Course::create(['name' => 'Crypto', 'slug' => 'c', 'price' => 0, 'is_free' => true, 'status' => true]);
        $module = CourseModule::create(['course_id' => $course->id, 'title' => 'Basics', 'sort_order' => 1]);
        CourseSession::create(['course_id' => $course->id, 'module_id' => $module->id, 'title' => 'Intro', 'file_path' => '', 'mime_type' => '']);
        $quiz = LessonQuiz::create(['course_id' => $course->id, 'module_id' => $module->id, 'pass_percentage' => 80]);
        $q = $quiz->questions()->create(['type' => QuizQuestion::SINGLE, 'question' => 'BTC, "max" supply?', 'explanation' => null, 'sort_order' => 1]);
        $q->options()->createMany([['text' => '21M', 'is_correct' => true, 'sort_order' => 1], ['text' => '', 'is_correct' => false, 'sort_order' => 2]]);
        $attempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'user_id' => $user->id, 'course_id' => $course->id, 'module_id' => $module->id,
            'correct_count' => 1, 'total_questions' => 1, 'score' => 100, 'pass_percentage' => 80, 'passed' => true]);
        $attempt->answers()->create(['question_id' => $q->id, 'question_type' => 'single', 'question' => $q->question,
            'selected_options' => [['id' => 1, 'text' => '21M']], 'correct_options' => [['id' => 1, 'text' => '21M']], 'is_correct' => true]);
        $booking = CourseBooking::create(['course_id' => $course->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'in_progress', 'progress' => 0]);

        return compact('user', 'course', 'module', 'quiz', 'booking');
    }

    private function snapshot(): array
    {
        return collect(self::TABLES)->mapWithKeys(fn ($t) => [$t => DB::table($t)->orderBy('id')->get()->map(fn ($r) => (array) $r)->all()])->all();
    }

    public function test_backup_delete_and_restore_bring_back_everything_with_the_same_ids(): void
    {
        $this->seedQuiz();
        $before = $this->snapshot();

        $this->artisan('quizzes:backup --delete')->assertSuccessful();
        foreach (self::TABLES as $table) {
            $this->assertSame(0, DB::table($table)->count(), $table);
        }

        $dir = File::directories($this->backupPath)[0];
        $this->assertFileExists("{$dir}/quizzes-readable.csv");
        $this->assertStringContainsString('BTC, ""max"" supply?', File::get("{$dir}/quizzes-readable.csv"));

        $this->artisan('quizzes:restore', ['folder' => $dir])->assertSuccessful();
        $this->assertEquals($before, $this->snapshot()); // NULL, khali text, comma/quote sab wahi
    }

    public function test_restore_skips_a_lesson_that_now_has_its_own_quiz(): void
    {
        $c = $this->seedQuiz();
        $this->artisan('quizzes:backup --delete')->assertSuccessful();
        LessonQuiz::create(['course_id' => $c['course']->id, 'module_id' => $c['module']->id, 'pass_percentage' => 50]);

        $this->artisan('quizzes:restore', ['folder' => File::directories($this->backupPath)[0]])->assertSuccessful();
        $this->assertSame(50, LessonQuiz::sole()->pass_percentage);
        $this->assertSame(0, QuizAttempt::count());
    }

    public function test_admin_quiz_pages_are_hidden_while_the_flag_is_off(): void
    {
        config(['quiz.admin_enabled' => false]);
        $c = $this->seedQuiz();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin);

        $this->get("/courses/{$c['course']->id}")->assertOk()->assertDontSee('Lesson quiz')->assertDontSee('Add quiz')->assertDontSee('Quiz Results');
        $this->get("/admin/lessons/{$c['module']->id}/quiz")->assertNotFound();
        $this->post("/admin/lessons/{$c['module']->id}/quiz/questions", ['questions' => []])->assertNotFound();
        $this->get('/admin/quiz-results')->assertNotFound();
        $this->get("/users/{$c['user']->id}")->assertOk()->assertDontSee('No quiz attempts yet');

        config(['quiz.admin_enabled' => true]);
        $this->get("/courses/{$c['course']->id}")->assertOk()->assertSee('Lesson quiz')->assertSee('Quiz Results');
        $this->get("/admin/lessons/{$c['module']->id}/quiz")->assertOk();
    }
}
