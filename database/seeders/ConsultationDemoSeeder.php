<?php

namespace Database\Seeders;

use App\Models\Consultant;
use App\Models\ConsultationSpecialization;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Demo specializations + consultants (idempotent, dobara chalane se duplicate nahi banta).
 *   php artisan db:seed --class=ConsultationDemoSeeder --force
 */
class ConsultationDemoSeeder extends Seeder
{
    public function run(): void
    {
        $specs = collect([
            ['name' => 'Trading', 'slug' => 'trading', 'sort_order' => 1],
            ['name' => 'Portfolio', 'slug' => 'portfolio', 'sort_order' => 2],
            ['name' => 'DeFi', 'slug' => 'defi', 'sort_order' => 3],
        ])->mapWithKeys(fn ($s) => [
            $s['slug'] => ConsultationSpecialization::firstOrCreate(['slug' => $s['slug']], $s + ['status' => true]),
        ]);

        $consultants = [
            [
                'name'        => 'Alex Johnson',
                'title'       => 'Professional Crypto Trader',
                'about'       => 'Professional trader with 8+ years in crypto markets. Specialized in technical analysis and risk management. Helped 500+ traders improve their portfolios.',
                'expertise'   => ['Trading', 'Technical Analysis', 'Risk Management'],
                'hourly_rate' => 120,
                'is_featured' => true,
                'specs'       => ['trading'],
            ],
            [
                'name'        => 'Maria Garcia',
                'title'       => 'DeFi Specialist',
                'about'       => 'DeFi researcher and yield strategist. Helps users understand protocols, liquidity pools and smart-contract risk.',
                'expertise'   => ['DeFi', 'Yield Farming', 'Smart Contract Risk'],
                'hourly_rate' => 150,
                'is_featured' => true,
                'specs'       => ['defi'],
            ],
            [
                'name'        => 'Daniel Brooks',
                'title'       => 'Portfolio Strategist',
                'about'       => 'Former fund analyst focused on long-term crypto portfolio construction, rebalancing and diversification.',
                'expertise'   => ['Portfolio', 'Asset Allocation', 'Long-term Investing'],
                'hourly_rate' => 100,
                'is_featured' => false,
                'specs'       => ['portfolio', 'trading'],
            ],
        ];

        DB::transaction(function () use ($consultants, $specs) {
            foreach ($consultants as $data) {
                $specSlugs = $data['specs'];
                unset($data['specs']);

                $consultant = Consultant::firstOrCreate(['name' => $data['name']], $data + [
                    'session_duration' => 60,
                    'session_title'    => '1-on-1 Consultation',
                    'timezone'         => 'UTC',
                    'status'           => true,
                ]);

                $consultant->specializations()->syncWithoutDetaching($specs->only($specSlugs)->pluck('id')->all());

                if (!$consultant->availabilities()->exists()) {
                    foreach ([1, 2, 3, 4, 5] as $day) {
                        $consultant->availabilities()->create([
                            'day_of_week' => $day,
                            'start_time'  => '14:00:00',
                            'end_time'    => '18:00:00',
                        ]);
                    }
                }
            }
        });
    }
}
