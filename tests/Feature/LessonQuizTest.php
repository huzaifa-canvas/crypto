<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseBooking;
use App\Models\CourseCertificate;
use App\Models\CourseModule;
use App\Models\CourseProgress;
use App\Models\CourseSession;
use App\Models\LessonQuiz;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * DB_CONNECTION=sqlite DB_DATABASE=:memory: php -d extension=pdo_sqlite vendor/bin/phpunit --filter=LessonQuizTest
 */
class LessonQuizTest extends TestCase
{
    use RefreshDatabase {
        refreshDatabase as baseRefreshDatabase;
    }

    public function refreshDatabase()
    {
        if (config('database.default') !== 'sqlite') {
            $this->markTestSkipped('Sirf SQLite (in-memory) par chalta hai.');
        }

        $this->baseRefreshDatabase();
    }

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        config(['quiz.admin_enabled' => true]); // admin quiz pages filhal band hain; yahan unhi ka test
    }

    /** Course: Lesson 1 (2 content + quiz: single, multiple, true/false), Lesson 2 (1 content, bina quiz) */
    private function course(): array
    {
        $course = Course::create(['name' => 'Crypto Basics', 'slug' => 'cb', 'price' => 0, 'is_free' => true, 'status' => true]);
        $l1 = CourseModule::create(['course_id' => $course->id, 'title' => 'Wallets', 'sort_order' => 1]);
        $l2 = CourseModule::create(['course_id' => $course->id, 'title' => 'Trading', 'sort_order' => 2]);
        $c1 = CourseSession::create(['course_id' => $course->id, 'module_id' => $l1->id, 'title' => 'Video', 'file_path' => 'course_content/a.mp4', 'mime_type' => 'video/mp4']);
        $c2 = CourseSession::create(['course_id' => $course->id, 'module_id' => $l1->id, 'title' => 'Notes', 'file_path' => '', 'mime_type' => '']);
        $c3 = CourseSession::create(['course_id' => $course->id, 'module_id' => $l2->id, 'title' => 'Charts', 'file_path' => '', 'mime_type' => '']);

        $quiz = LessonQuiz::create(['course_id' => $course->id, 'module_id' => $l1->id, 'pass_percentage' => 67]);
        $single = $quiz->questions()->create(['type' => QuizQuestion::SINGLE, 'question' => 'BTC max supply?', 'explanation' => 'The code caps it at 21M.', 'sort_order' => 1]);
        $single->options()->createMany([['text' => '21M', 'is_correct' => true, 'sort_order' => 1], ['text' => '100M', 'is_correct' => false, 'sort_order' => 2], ['text' => 'Unlimited', 'is_correct' => false, 'sort_order' => 3]]);
        $multi = $quiz->questions()->create(['type' => QuizQuestion::MULTIPLE, 'question' => 'Which are blockchains?', 'sort_order' => 2]);
        $multi->options()->createMany([['text' => 'Ethereum', 'is_correct' => true, 'sort_order' => 1], ['text' => 'Solana', 'is_correct' => true, 'sort_order' => 2], ['text' => 'Excel', 'is_correct' => false, 'sort_order' => 3]]);
        $tf = $quiz->questions()->create(['type' => QuizQuestion::TRUE_FALSE, 'question' => 'Seed phrase can be shared.', 'sort_order' => 3]);
        $tf->options()->createMany([['text' => 'True', 'is_correct' => false, 'sort_order' => 1], ['text' => 'False', 'is_correct' => true, 'sort_order' => 2]]);

        return compact('course', 'l1', 'l2', 'c1', 'c2', 'c3', 'quiz', 'single', 'multi', 'tf');
    }

    private function answers(array $c, array $multiTexts, bool $singleRight = true, bool $tfRight = true): array
    {
        $pick = fn ($q, $texts) => $q->options->whereIn('text', (array) $texts)->pluck('id')->values()->all();

        return ['answers' => [
            ['question_id' => $c['single']->id, 'option_ids' => $pick($c['single'], $singleRight ? '21M' : '100M')],
            ['question_id' => $c['multi']->id, 'option_ids' => $pick($c['multi'], $multiTexts)],
            ['question_id' => $c['tf']->id, 'option_ids' => $pick($c['tf'], $tfRight ? 'False' : 'True')],
        ]];
    }

    public function test_lesson_needs_content_and_passed_quiz_and_certificate_needs_every_lesson(): void
    {
        $c = $this->course();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $booking = CourseBooking::create(['course_id' => $c['course']->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'not_started', 'progress' => 0]);

        // Enrolled nahi → quiz nahi
        Sanctum::actingAs($other);
        $this->getJson("/api/lessons/{$c['l1']->id}/quiz")->assertForbidden();

        Sanctum::actingAs($user);
        $this->getJson("/api/lessons/{$c['l2']->id}/quiz")->assertNotFound(); // Lesson 2 ka quiz nahi

        // Curriculum: lessons → contents + quiz
        $cur = $this->getJson("/api/course/{$c['course']->id}")->assertOk()->json('course.curriculum');
        $this->assertSame([2, 3, 1], [$cur['lessons_count'], $cur['contents_count'], $cur['quizzes_count']]);
        $this->assertSame(3, $cur['lessons'][0]['quiz']['questions_count']);
        $this->assertSame(67, $cur['lessons'][0]['quiz']['pass_percentage']);
        $this->assertNull($cur['lessons'][1]['quiz']);

        // Lesson 1 ka saara content → lesson abhi complete nahi (quiz baqi). Steps: 3 content + 1 quiz = 4
        $this->postJson("/api/courses/progress/{$booking->id}/{$c['c1']->id}")->assertOk()->assertJsonPath('lesson.quiz_required', false);
        $this->postJson("/api/courses/progress/{$booking->id}/{$c['c2']->id}")->assertOk()
            ->assertJsonPath('lesson.contents_completed', true)
            ->assertJsonPath('lesson.quiz_required', true)
            ->assertJsonPath('lesson.completed', false)
            ->assertJson(['progress' => 50, 'course_status' => 'in_progress']);

        // Lesson 2 (bina quiz) sirf content se complete; course phir bhi adhoora (Lesson 1 ka quiz)
        $this->postJson("/api/courses/progress/{$booking->id}/{$c['c3']->id}")->assertOk()
            ->assertJsonPath('lesson.completed', true)
            ->assertJson(['progress' => 75, 'course_status' => 'in_progress']);
        $this->assertSame(0, CourseCertificate::count());

        $home = $this->getJson('/api/home')->assertOk()->json('data.continue_learning');
        $this->assertSame(['type' => 'quiz', 'id' => $c['quiz']->id, 'title' => 'Wallets quiz', 'lesson_id' => $c['l1']->id], $home['next']);
        $this->assertSame(1, $home['current_lesson']);

        // Quiz: options mein is_correct (app khud check karta hai)
        $quiz = $this->getJson("/api/lessons/{$c['l1']->id}/quiz")->assertOk()->json('data');
        $byType = collect($quiz['questions'])->keyBy('type');
        $this->assertEqualsCanonicalizing(['single', 'multiple', 'true_false'], $byType->keys()->all());
        $this->assertSame([1, 2, 3], array_column($quiz['questions'], 'number')); // number = dikhane ka order
        $this->assertSame(2, $byType['multiple']['correct_count']);
        $this->assertSame(['21M'], collect($byType['single']['options'])->where('is_correct', true)->pluck('text')->all());
        $this->assertSame('The code caps it at 21M.', $byType['single']['explanation']); // option chunne ke baad dikhana
        $this->assertNull($byType['multiple']['explanation']);
        $this->assertTrue($quiz['can_attempt']);

        // Galat jawab: sawal ka jawab na ho / sawal ke options na hon / single mein 2 options
        $bad = $this->answers($c, ['Ethereum', 'Solana']);
        $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", ['answers' => array_slice($bad['answers'], 0, 2)])->assertStatus(422);
        $wrongOption = $bad;
        $wrongOption['answers'][0]['option_ids'] = [$c['tf']->options[0]->id];
        $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $wrongOption)->assertStatus(422);
        $twoOnSingle = $bad;
        $twoOnSingle['answers'][0]['option_ids'] = $c['single']->options->pluck('id')->take(2)->all();
        $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $twoOnSingle)->assertStatus(422);
        $this->assertSame(0, QuizAttempt::count());

        // Attempt 1: multiple mein ek sahi option chhoot gaya + T/F galat → 1/3 = 33% → fail
        $res = $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $this->answers($c, ['Ethereum'], true, false))->assertOk()->json('data');
        $this->assertSame([1, 33, false, 1], [$res['attempt']['correct_count'], $res['attempt']['score'], $res['attempt']['passed'], $res['attempt']['attempt_number']]);
        $this->assertTrue($res['can_retake']);
        $this->assertFalse($res['lesson']['completed']);

        // Attempt 2: multiple mein sahi + ek galat option bhi → woh sawal galat; 2/3 = 66.67% < 67% → fail
        $res = $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $this->answers($c, ['Ethereum', 'Solana', 'Excel']))->assertOk()->json('data');
        $this->assertSame([2, 67, false], [$res['attempt']['correct_count'], $res['attempt']['score'], $res['attempt']['passed']]);
        $this->assertSame([true, false, true], array_column($res['attempt']['answers'], 'is_correct'));
        $this->assertSame(0, CourseCertificate::count());

        // Attempt 3: sab sahi → pass → Lesson 1 complete → course complete → certificate
        $res = $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $this->answers($c, ['Solana', 'Ethereum']))->assertOk()->json('data');
        $this->assertSame([3, 100, true, 3], [$res['attempt']['correct_count'], $res['attempt']['score'], $res['attempt']['passed'], $res['attempt']['attempt_number']]);
        $this->assertSame([true, 100, 'completed'], [$res['lesson']['completed'], $res['progress'], $res['course_status']]);
        $certificate = CourseCertificate::sole();
        $this->assertSame($certificate->id, $res['certificate']['id']);
        $this->assertContains('course_completed', array_column($this->getJson('/api/notifications?category=courses')->assertOk()->json('data'), 'type'));

        // Pass ke baad retake nahi
        $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $this->answers($c, ['Solana', 'Ethereum']))->assertStatus(409);
        $this->getJson("/api/lessons/{$c['l1']->id}/quiz")->assertOk()->assertJsonPath('data.passed', true)->assertJsonPath('data.can_attempt', false)
            ->assertJsonPath('data.best_score', 100)->assertJsonPath('data.attempts_count', 3);

        // History (naya pehle), har attempt save
        $history = $this->getJson("/api/lessons/{$c['l1']->id}/quiz/attempts")->assertOk()->json('data');
        $this->assertSame([3, 2, 1], array_column($history, 'attempt_number'));
        $this->assertSame([100, 67, 33], array_column($history, 'score'));

        $cur = $this->getJson("/api/course/{$c['course']->id}")->json('course.curriculum');
        $this->assertTrue($cur['lessons'][0]['completed']);
        $this->assertSame(100, $cur['progress']);

        // Admin baad mein naya sawal add kare: completed course wapas nahi khulta
        $c['quiz']->questions()->create(['type' => QuizQuestion::SINGLE, 'question' => 'New?', 'sort_order' => 4])
            ->options()->createMany([['text' => 'A', 'is_correct' => true], ['text' => 'B', 'is_correct' => false]]);
        $this->artisan('courses:recalculate-progress')->assertSuccessful();
        $this->assertSame('completed', $booking->fresh()->course_status);
    }

    public function test_recalculate_command_fixes_old_bookings_without_notifications(): void
    {
        $c = $this->course();
        $user = User::factory()->create();

        // Purane rule (sirf content) se "completed" lekin abhi certificate nahi: waisa hi rehta hai
        $done = CourseBooking::create(['course_id' => $c['course']->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'completed', 'progress' => 100]);
        // Adhoori booking: 3 content ho chuke, quiz nahi → 75% in_progress (purana 100% tha)
        $other = User::factory()->create();
        $old = CourseBooking::withoutEvents(fn () => CourseBooking::create(['course_id' => $c['course']->id, 'user_id' => $other->id, 'payment_status' => 'paid', 'course_status' => 'in_progress', 'progress' => 100]));
        foreach (['c1', 'c2', 'c3'] as $k) {
            CourseProgress::create(['course_id' => $c['course']->id, 'session_id' => $c[$k]->id, 'user_id' => $other->id]);
        }
        // Bina quiz wala course: saara content ho chuka → completed + certificate
        $free = Course::create(['name' => 'No Quiz', 'slug' => 'nq', 'price' => 0, 'is_free' => true, 'status' => true]);
        $m = CourseModule::create(['course_id' => $free->id, 'title' => 'Only', 'sort_order' => 1]);
        $s = CourseSession::create(['course_id' => $free->id, 'module_id' => $m->id, 'title' => 'x', 'file_path' => '', 'mime_type' => '']);
        CourseProgress::create(['course_id' => $free->id, 'session_id' => $s->id, 'user_id' => $other->id]);
        $stuck = CourseBooking::create(['course_id' => $free->id, 'user_id' => $other->id, 'payment_status' => 'paid', 'course_status' => 'in_progress', 'progress' => 50]);

        $this->artisan('courses:recalculate-progress')->expectsOutput('2 booking(s) checked, 2 updated, 1 now completed.')->assertSuccessful();

        $this->assertSame(['completed', 100], [$done->fresh()->course_status, (int) $done->fresh()->progress]);
        $this->assertSame(['in_progress', 75], [$old->fresh()->course_status, (int) $old->fresh()->progress]);
        $this->assertSame(['completed', 100], [$stuck->fresh()->course_status, (int) $stuck->fresh()->progress]);
        $this->assertTrue(CourseCertificate::where('course_booking_id', $stuck->id)->exists());
        $this->assertSame(0, $other->notifications()->count());
    }

    public function test_admin_manages_questions_and_sees_results(): void
    {
        $admin = User::factory()->admin()->create();
        $c = $this->course();
        $this->actingAs($admin);

        $this->get("/courses/{$c['course']->id}")->assertOk()->assertSee('Add lesson')->assertSee('Lesson quiz')->assertSee('Manage quiz');
        $this->get("/admin/lessons/{$c['l2']->id}/quiz")->assertOk()->assertSee('No questions yet')->assertSee('Add another question')
            ->assertSee("Alpine.data('quizBuilder'", false); // builder script layout ke stack se
        $url = "/admin/lessons/{$c['l2']->id}/quiz/questions";

        // Batch mein ek bhi sawal galat → kuch save nahi, har sawal ki galti apni key par
        $this->post($url, ['questions' => [
            ['type' => 'single', 'question' => 'OK one', 'options' => [['text' => 'A', 'correct' => 1], ['text' => 'B', 'correct' => 0]]],
            ['type' => 'single', 'question' => 'Pick one', 'options' => [['text' => 'A', 'correct' => 1], ['text' => 'B', 'correct' => 1]]], // 2 sahi
            ['type' => 'multiple', 'question' => 'x', 'options' => [['text' => 'A', 'correct' => 1]]],                                        // 1 option
            ['type' => 'multiple', 'question' => 'x', 'options' => [['text' => 'A', 'correct' => 0], ['text' => 'B', 'correct' => 0]]],     // koi sahi nahi
            ['type' => 'single', 'question' => '', 'options' => [['text' => '', 'correct' => 1], ['text' => 'B', 'correct' => 0]]],        // khali
        ]])->assertSessionHasErrors(['questions.1.options', 'questions.2.options', 'questions.3.options', 'questions.4.question'])
            ->assertSessionDoesntHaveErrors('questions.0.options');
        $this->post($url, ['questions' => []])->assertSessionHasErrors('questions');
        $this->assertSame(0, QuizQuestion::count() - 3); // sirf course() wale 3

        // Ek saath 2 sawal: Multiple (5 options, 2 sahi) + True/False (text hamesha True / False)
        $this->post($url, ['questions' => [
            ['type' => 'multiple', 'question' => 'Stablecoins?', 'explanation' => '  USDT and USDC track the dollar.  ',
             'options' => [['text' => 'USDT', 'correct' => 1], ['text' => 'BTC', 'correct' => 0], ['text' => 'USDC', 'correct' => 1], ['text' => 'ETH', 'correct' => 0], ['text' => 'DOGE', 'correct' => 0]]],
            ['type' => 'true_false', 'question' => 'Charts lie?', 'options' => [['text' => 'x', 'correct' => 0], ['text' => 'y', 'correct' => 1]]],
        ]])->assertRedirect("/admin/lessons/{$c['l2']->id}/quiz")->assertSessionHas('success', '2 questions added.');
        [$question, $tf] = QuizQuestion::where('quiz_id', '!=', $c['quiz']->id)->orderBy('sort_order')->get()->all();
        $this->assertSame([1, 2], [$question->sort_order, $tf->sort_order]);
        $this->assertSame(['USDT', 'USDC'], $question->options->where('is_correct', true)->pluck('text')->values()->all());
        $this->assertSame(70, $question->quiz->pass_percentage);
        $this->assertSame(['True' => false, 'False' => true], $tf->options->pluck('is_correct', 'text')->all());
        $this->assertSame('USDT and USDC track the dollar.', $question->explanation); // optional, trim
        $this->assertNull($tf->explanation);

        // Baad mein aur sawal: order aage se
        $this->post($url, ['questions' => [['type' => 'single', 'question' => 'Third', 'options' => [['text' => 'A', 'correct' => 1], ['text' => 'B', 'correct' => 0]]]]])
            ->assertSessionHas('success', 'Question added.');
        $this->assertSame(3, QuizQuestion::where('question', 'Third')->value('sort_order'));

        // Passing %
        $this->put("/admin/lessons/{$c['l2']->id}/quiz", ['pass_percentage' => 150])->assertSessionHasErrors('pass_percentage');
        $this->put("/admin/lessons/{$c['l2']->id}/quiz", ['pass_percentage' => 80])->assertRedirect();
        $this->assertSame(80, $question->quiz->fresh()->pass_percentage);

        // Edit: options kam / zyada, type badlo
        $this->get("/admin/quiz-questions/{$question->id}/edit")->assertOk()->assertSee('Stablecoins?')->assertSee('USDT and USDC track the dollar.');
        $this->put("/admin/quiz-questions/{$question->id}", [
            'type' => 'single', 'question' => 'Best stablecoin?', 'explanation' => 'USDT is the most used.',
            'options' => [['text' => 'USDT', 'correct' => 1], ['text' => 'BTC', 'correct' => 0]],
        ])->assertRedirect("/admin/lessons/{$c['l2']->id}/quiz");
        $this->assertSame(['USDT' => true, 'BTC' => false], $question->fresh()->options->pluck('is_correct', 'text')->all());
        $this->assertSame('USDT is the most used.', $question->fresh()->explanation);
        $this->get("/admin/lessons/{$c['l2']->id}/quiz")->assertOk()->assertSee('Best stablecoin?')->assertSee('Charts lie?')->assertSee('USDT is the most used.')
            ->assertDontSee('<x-', false); // har Blade component sahi render ho (kachcha tag layout tod deta hai)

        // Learner ka attempt → results (by attempt, by learner, user page, detail)
        $learner = User::factory()->create(['first_name' => 'Sara', 'last_name' => 'Khan']);
        CourseBooking::create(['course_id' => $c['course']->id, 'user_id' => $learner->id, 'payment_status' => 'paid', 'course_status' => 'in_progress']);
        Sanctum::actingAs($learner);
        $this->postJson("/api/lessons/{$c['l1']->id}/quiz/submit", $this->answers($c, ['Ethereum'], false, false))->assertOk();
        $attempt = QuizAttempt::sole();

        $this->actingAs($admin);
        $this->get('/admin/quiz-results?course=' . $c['course']->id)->assertOk()->assertSee('Sara Khan')->assertSee('Wallets')->assertSee('Failed');
        $this->get('/admin/quiz-results?view=learners&search=sara')->assertOk()->assertSee('Sara Khan')->assertSee('0 / 2');
        $this->get('/admin/quiz-results?result=passed')->assertOk()->assertDontSee('Sara Khan');
        $this->get("/admin/quiz-results/{$attempt->id}")->assertOk()->assertSee('BTC max supply?')->assertSee('100M')->assertSee('21M');
        $this->get("/users/{$learner->id}")->assertOk()->assertSee('Quiz results')->assertSee('Wallets');

        // Sawal delete: purana attempt waise hi
        $this->delete("/admin/quiz-questions/{$c['single']->id}")->assertRedirect();
        $this->get("/admin/quiz-results/{$attempt->id}")->assertOk()->assertSee('BTC max supply?');

        // Lesson delete → quiz + attempts bhi
        $this->delete("/modules/{$c['l1']->id}")->assertRedirect();
        $this->assertSame(0, QuizAttempt::count());
        $this->assertNull(LessonQuiz::where('module_id', $c['l1']->id)->first());

        // Non-admin ko admin quiz pages nahi
        $this->actingAs($learner)->get("/admin/lessons/{$c['l2']->id}/quiz")->assertRedirect();
    }

    public function test_quiz_questions_and_options_come_in_random_order(): void
    {
        $c = $this->course();
        // 5 options wala ek aur sawal, taake order badalna saaf dikhe
        $q4 = $c['quiz']->questions()->create(['type' => QuizQuestion::SINGLE, 'question' => 'Five options', 'sort_order' => 4]);
        $q4->options()->createMany(array_map(fn ($t, $i) => ['text' => $t, 'is_correct' => $i === 0, 'sort_order' => $i + 1], ['A', 'B', 'C', 'D', 'E'], range(0, 4)));
        $user = User::factory()->create();
        CourseBooking::create(['course_id' => $c['course']->id, 'user_id' => $user->id, 'payment_status' => 'paid', 'course_status' => 'in_progress']);
        Sanctum::actingAs($user);

        $questionOrders = $optionOrders = [];
        for ($i = 0; $i < 25; $i++) {
            $questions = $this->getJson("/api/lessons/{$c['l1']->id}/quiz")->assertOk()->json('data.questions');
            $questionOrders[] = implode(',', array_column($questions, 'id'));
            $byId = collect($questions)->keyBy('id');
            $optionOrders[] = implode(',', array_column($byId[$q4->id]['options'], 'text'));

            // Har baar wahi sawal / options, sirf order alag; True/False hamesha True, False
            $this->assertEqualsCanonicalizing($c['quiz']->questions()->pluck('id')->all(), $byId->keys()->all());
            $this->assertSame(['True', 'False'], array_column($byId[$c['tf']->id]['options'], 'text'));
            $this->assertSame(['A'], collect($byId[$q4->id]['options'])->where('is_correct', true)->pluck('text')->all());
        }

        // 25 baar mein order kam se kam ek baar badla (4! = 24 tarah ke sawal, 5! = 120 tarah ke options)
        $this->assertGreaterThan(1, count(array_unique($questionOrders)));
        $this->assertGreaterThan(1, count(array_unique($optionOrders)));
    }
}
