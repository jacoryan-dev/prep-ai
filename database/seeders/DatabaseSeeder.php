<?php

namespace Database\Seeders;

use App\Models\Notice;
use App\Models\Simulation;
use App\Models\User;
use App\Services\AttemptService;
use App\Services\SimulationBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            $candidate = User::firstOrCreate(['email' => 'candidato@prepai.test'], ['name' => 'Marina Costa', 'password' => 'PrepAI@2026']);
            User::firstOrCreate(['email' => 'iniciante@prepai.test'], ['name' => 'Lucas Almeida', 'password' => 'PrepAI@2026']);
            $admin = User::firstOrNew(['email' => 'admin@prepai.test']);
            if (! $admin->exists) {
                $admin->forceFill(['name' => 'Ana Ribeiro', 'password' => 'PrepAI@2026', 'role' => 'admin'])->save();
            }

            $pilot = Notice::where('title', 'Edital piloto · TJRN')->where('year', 2026)->firstOrFail();
            $this->history($candidate, $pilot);
        });
    }

    private function history(User $candidate, Notice $notice): void
    {
        $builder = app(SimulationBuilder::class);
        $service = app(AttemptService::class);
        $subjects = $notice->subjects()->pluck('subjects.id')->all();
        foreach ([['00000000-0000-4000-8000-000000000001', 12, 6], ['00000000-0000-4000-8000-000000000002', 8, 7], ['00000000-0000-4000-8000-000000000003', 3, 8]] as [$key, $days, $correct]) {
            if (Simulation::where('user_id', $candidate->id)->where('request_key', $key)->exists()) {
                continue;
            }

            $simulation = $builder->generate($candidate->id, $notice->id, $subjects, 10, $key);
            $simulation->forceFill(['created_at' => now()->subDays($days)])->save();
            $attempt = $service->start($simulation);
            foreach ($simulation->questions as $index => $question) {
                if ($index >= 9) {
                    break;
                }
                $snapshot = $question->snapshot;
                $choice = $index < $correct ? $snapshot['correct'] : collect($snapshot['options'])->firstWhere('position', '!=', $snapshot['correct'])['position'];
                $service->answer($simulation, $question->id, $choice);
            }
            $attempt->update(['started_at' => now()->subMinutes(8), 'ends_at' => now()->addMinutes(22)]);
            $attempt = $service->submit($simulation);
            $attempt->update([
                'started_at' => $attempt->started_at->subDays($days),
                'ends_at' => $attempt->ends_at->subDays($days),
                'submitted_at' => $attempt->submitted_at->subDays($days),
            ]);
        }
    }
}
