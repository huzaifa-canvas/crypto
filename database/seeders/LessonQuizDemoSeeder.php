<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseModule;
use App\Models\LessonQuiz;
use App\Models\QuizQuestion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Testing ke liye dummy lessons + quiz.
 *  - Jis course mein koi lesson nahi: 2 lesson (har ek mein 2 text content) banao.
 *  - Jis lesson ke quiz mein koi sawal nahi: 5 sawal (single, multiple, true/false) explanation ke saath daalo.
 *  - Pehle bane dummy sawal jin ka explanation khali hai, unhein explanation do.
 * Pehle se bane sawal nahi chhedta, dobara chalane par kuch double nahi hota.
 *
 *   php artisan db:seed --class=LessonQuizDemoSeeder
 *   php artisan courses:recalculate-progress
 */
class LessonQuizDemoSeeder extends Seeder
{
    private const LESSONS = [
        [
            'title' => 'Crypto basics',
            'contents' => [
                ['What is a blockchain?', 'A blockchain is a shared ledger that many computers keep in sync. Each block links to the one before it, so past records are very hard to change.', 600],
                ['Bitcoin and altcoins', 'Bitcoin was the first cryptocurrency. Every other coin, such as Ethereum or Solana, is called an altcoin.', 480],
            ],
        ],
        [
            'title' => 'Wallets and security',
            'contents' => [
                ['Hot and cold wallets', 'A hot wallet is online and handy for daily use. A cold wallet stays offline and is safer for long-term savings.', 540],
                ['Keeping your seed phrase safe', 'Your seed phrase restores your wallet. Write it on paper, keep it offline and never share it with anyone.', 420],
            ],
        ],
    ];

    /** [type, question, explanation, [[option, correct], ...]] */
    private const QUESTIONS = [
        [QuizQuestion::SINGLE, 'What is a blockchain?', 'A blockchain is a ledger copied across many computers. They all keep the same records, so no single bank or company controls it.', [
            ['A shared ledger kept in sync by many computers', true],
            ['A single bank database', false],
            ['A type of crypto wallet', false],
            ['A trading app', false],
        ]],
        [QuizQuestion::TRUE_FALSE, 'Bitcoin was the first cryptocurrency.', 'True. Bitcoin launched in 2009 and was the first cryptocurrency. Every coin after it is called an altcoin.', [['True', true], ['False', false]]],
        [QuizQuestion::MULTIPLE, 'Which of these are cryptocurrencies?', 'Bitcoin, Ethereum and Solana are cryptocurrencies. The US Dollar is a government currency (fiat), not crypto.', [
            ['Bitcoin', true],
            ['Ethereum', true],
            ['US Dollar', false],
            ['Solana', true],
        ]],
        [QuizQuestion::SINGLE, 'What is the maximum supply of Bitcoin?', 'Bitcoin\'s code limits the supply to 21 million coins. No more can ever be created.', [
            ['21 million', true],
            ['100 million', false],
            ['1 billion', false],
            ['There is no limit', false],
        ]],
        [QuizQuestion::TRUE_FALSE, 'It is safe to share your seed phrase with support staff.', 'False. Real support staff never ask for your seed phrase. Anyone who has it can take all your funds.', [['True', false], ['False', true]]],
        [QuizQuestion::SINGLE, 'Which wallet is safest for long-term savings?', 'A cold wallet stays offline, so hackers cannot reach it over the internet. That makes it the safest place for long-term savings.', [
            ['Cold wallet (offline)', true],
            ['Hot wallet on an exchange', false],
            ['A screenshot of the private key', false],
        ]],
        [QuizQuestion::MULTIPLE, 'Which are good security habits?', 'Two-factor authentication and checking the address before you send both protect your funds. Reusing passwords and clicking unknown links put them at risk.', [
            ['Turn on two-factor authentication', true],
            ['Use the same password everywhere', false],
            ['Double-check the address before sending', true],
            ['Click links in unknown messages', false],
        ]],
        [QuizQuestion::TRUE_FALSE, 'A crypto transaction on the blockchain can easily be reversed.', 'False. Once a transaction is confirmed it cannot be undone, so always double-check before you send.', [['True', false], ['False', true]]],
        [QuizQuestion::SINGLE, 'What does "HODL" mean in crypto?', 'HODL started as a typo of "hold". It now means keeping your coins for the long term instead of selling when prices drop.', [
            ['Holding coins for the long term', true],
            ['Selling everything at once', false],
            ['A type of exchange', false],
            ['A mining machine', false],
        ]],
        [QuizQuestion::MULTIPLE, 'Which of these can cause a price drop?', 'Bad news, many holders selling at once and hacks can all push the price down. Crypto prices move both ways.', [
            ['Bad news about a project', true],
            ['Many holders selling at once', true],
            ['A bug or hack', true],
            ['Nothing, prices only go up', false],
        ]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $lessonsAdded = $quizzesAdded = 0;

            foreach (Course::doesntHave('modules')->orderBy('id')->get() as $course) {
                foreach (self::LESSONS as $i => $lesson) {
                    $module = CourseModule::create(['course_id' => $course->id, 'title' => $lesson['title'], 'sort_order' => $i + 1]);
                    foreach ($lesson['contents'] as [$title, $text, $seconds]) {
                        $module->sessions()->create([
                            'course_id' => $course->id,
                            'title' => $title,
                            'description' => $text,
                            'file_path' => '', // text content: admin form bhi file ke bina '' save karta hai
                            'mime_type' => '',
                            'duration_seconds' => $seconds,
                        ]);
                    }
                    $lessonsAdded++;
                }
            }

            foreach (CourseModule::orderBy('id')->get() as $n => $module) {
                $quiz = LessonQuiz::firstOrCreate(['module_id' => $module->id], ['course_id' => $module->course_id, 'pass_percentage' => 70]);
                if ($quiz->questions()->exists()) {
                    continue; // admin ke apne sawal: chhedna nahi
                }

                // Har lesson ko alag 5 sawal (bank mein ghoom kar)
                for ($k = 0; $k < 5; $k++) {
                    [$type, $text, $explanation, $options] = self::QUESTIONS[($n * 3 + $k) % count(self::QUESTIONS)];
                    $question = $quiz->questions()->create(['type' => $type, 'question' => $text, 'explanation' => $explanation, 'sort_order' => $k + 1]);
                    $question->options()->createMany(array_map(fn ($o, $j) => [
                        'text' => $o[0],
                        'is_correct' => $o[1],
                        'sort_order' => $j + 1,
                    ], $options, array_keys($options)));
                }
                $quizzesAdded++;
            }

            // Pehle bane dummy sawal (bina explanation) ko bhi explanation do
            $explained = 0;
            foreach (self::QUESTIONS as [, $text, $explanation]) {
                $explained += QuizQuestion::where('question', $text)
                    ->where(fn ($q) => $q->whereNull('explanation')->orWhere('explanation', ''))
                    ->update(['explanation' => $explanation]);
            }

            $this->command?->info("Lessons added: {$lessonsAdded}. Quizzes filled: {$quizzesAdded}. Explanations added: {$explained}.");
        });
    }
}
