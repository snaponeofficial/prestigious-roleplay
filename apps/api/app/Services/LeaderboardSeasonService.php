<?php

namespace App\Services;

use App\Models\Character;
use App\Models\LeaderboardSeason;
use App\Models\LeaderboardSeasonEntry;
use Illuminate\Support\Facades\DB;

class LeaderboardSeasonService
{
    private const METRICS = ['richest' => 'wealth', 'most_wanted' => 'wanted_points', 'most_active' => 'playtime_seconds', 'top_killers' => 'kills'];

    public function activate(LeaderboardSeason $season): void
    {
        DB::transaction(function () use ($season) {
            $season->entries()->delete();
            Character::query()->leaderboardEligible()->get(['id', ...array_values(self::METRICS)])->each(function ($character) use ($season) {
                foreach (self::METRICS as $metric => $column) {
                    LeaderboardSeasonEntry::query()->create(['leaderboard_season_id' => $season->id, 'character_id' => $character->id, 'metric' => $metric, 'baseline_value' => (int) $character->{$column}]);
                }
            });
            $season->update(['status' => 'active', 'finalized_at' => null]);
        });
    }

    public function finalize(LeaderboardSeason $season): void
    {
        DB::transaction(function () use ($season) {
            foreach (self::METRICS as $metric => $column) {
                $season->entries()->where('metric', $metric)->update(['rank' => null]);
                $entries = $season->entries()->where('metric', $metric)->whereHas('character', fn ($character) => $character->leaderboardEligible())->with('character')->get();
                foreach ($entries as $entry) {
                    $final = (int) ($entry->character?->{$column} ?? 0);
                    $score = in_array($metric, ['most_active', 'top_killers'], true) ? max(0, $final - $entry->baseline_value) : $final;
                    $entry->update(['final_value' => $final, 'score' => $score]);
                }$season->entries()->where('metric', $metric)->whereHas('character', fn ($character) => $character->leaderboardEligible())->whereNotNull('score')->orderByDesc('score')->orderBy('character_id')->get()->values()->each(fn ($entry, $index) => $entry->update(['rank' => $index + 1]));
            }$season->update(['status' => 'finalized', 'finalized_at' => now()]);
        });
    }

    public function categories(LeaderboardSeason $season, int $limit = 10): array
    {
        $result = [];
        foreach (self::METRICS as $metric => $column) {
            $entries = $season->entries()->where('metric', $metric)->whereHas('character', fn ($character) => $character->leaderboardEligible())->with('character')->get()->map(function ($entry) use ($season, $metric, $column) {
                $final = (int) ($entry->character?->{$column} ?? 0);
                $score = $season->status === 'finalized' ? (int) $entry->score : (in_array($metric, ['most_active', 'top_killers'], true) ? max(0, $final - $entry->baseline_value) : $final);

                return ['entry' => $entry, 'score' => $score];
            })->filter(fn ($row) => $row['score'] > 0)->sortByDesc('score')->take($limit)->values();
            $result[$metric] = $entries->map(fn ($row, $i) => ['rank' => $season->status === 'finalized' ? $row['entry']->rank : $i + 1, 'character_id' => $row['entry']->character_id, 'character_name' => trim($row['entry']->character->first_name.' '.$row['entry']->character->last_name), 'avatar_url' => $row['entry']->character->avatar_url, 'value' => $row['score'], 'synchronized_at' => $row['entry']->character->leaderboard_synced_at])->all();
        }

        return $result;
    }
}
