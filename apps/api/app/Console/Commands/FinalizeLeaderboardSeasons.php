<?php

namespace App\Console\Commands;

use App\Models\LeaderboardSeason;
use App\Services\LeaderboardSeasonService;
use Illuminate\Console\Command;

class FinalizeLeaderboardSeasons extends Command
{
    protected $signature = 'leaderboards:finalize-ended';

    protected $description = 'Finalize active leaderboard seasons that have reached their end time';

    public function handle(LeaderboardSeasonService $service): int
    {
        $seasons = LeaderboardSeason::query()->where('status', 'active')->where('ends_at', '<=', now())->get();
        $seasons->each(fn (LeaderboardSeason $season) => $service->finalize($season));
        $this->info("Finalized {$seasons->count()} leaderboard season(s).");

        return self::SUCCESS;
    }
}
