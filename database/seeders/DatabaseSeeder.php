<?php

namespace Database\Seeders;

use App\Models\Take;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const TAKES = [
        'Tabs are better than spaces and it is not close.',
        'Most microservices should have stayed a monolith.',
        'Dark mode is overrated.',
        'Code comments are a smell. Write clearer code.',
        'Standups should be async. Always.',
        'Pineapple belongs on pizza.',
        'TypeScript slows small teams down.',
        'SQL is the best programming language ever made.',
        'Remote work beats the office for deep work.',
        'Unit tests matter less than integration tests.',
        'ORMs cause more problems than they solve.',
        'Vim is not worth learning in 2026.',
        'Every startup should start with Postgres. Nothing else.',
        'PHP is a great language now.',
        'Hackathons are better than conferences.',
        'Mechanical keyboards are a personality, not a tool.',
        'You do not need Kubernetes.',
        'AI will write most code by 2028.',
        'Meetings without an agenda should be declined.',
        'Coffee is overrated; tea is the real dev fuel.',
        'CSS is harder than JavaScript.',
        'Side projects should never be monetised.',
        'Open-plan offices should be illegal.',
        'Breakfast is the least important meal of the day.',
        'Jollof rice debates are settled: Nigeria wins.',
    ];

    public function run(): void
    {
        $me = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $demo = collect(range(1, 10))->map(fn (int $n) => User::factory()->create([
            'name' => "Demo builder {$n}",
            'email' => "demo{$n}@example.com",
        ]));

        $takes = collect(self::TAKES)->map(function (string $body, int $i) use ($demo) {
            $take = Take::create(['body' => $body, 'spice' => ($i % 5) + 1]);
            DB::table('take_authors')->insert([
                'take_id' => $take->id,
                'author_id' => $demo[$i % $demo->count()]->id,
            ]);

            return $take;
        });

        // Everyone votes on everything they did not write; Test User votes on the first 15.
        $authorOf = DB::table('take_authors')->pluck('author_id', 'take_id');
        $votes = [];
        foreach ($takes as $i => $take) {
            $myVote = (bool) random_int(0, 1);
            if ($i < 15) {
                $votes[] = ['take_id' => $take->id, 'voter_id' => $me->id, 'agree' => $myVote];
            }

            foreach ($demo as $d => $user) {
                if ((int) $authorOf[$take->id] === $user->id) {
                    continue;
                }
                // Demo builder 1 is Test User's near-twin: same vote on all but every 7th take.
                $agree = $d === 0 && $i < 15 ? ($i % 7 === 6 ? ! $myVote : $myVote) : (bool) random_int(0, 1);
                $votes[] = ['take_id' => $take->id, 'voter_id' => $user->id, 'agree' => $agree];
            }
        }
        DB::table('votes')->insert($votes);

        // Counters normally move as votes come in; recompute them once after the bulk insert.
        DB::statement(<<<'SQL'
            update takes set
              hot = (select count(*) from votes where votes.take_id = takes.id and agree = true),
              cold = (select count(*) from votes where votes.take_id = takes.id and agree = false)
        SQL);

        // The near-twin has already asked to reveal, so the demo reveal succeeds.
        DB::table('reveals')->insert(['requester_id' => $demo[0]->id, 'target_id' => $me->id]);
    }
}
