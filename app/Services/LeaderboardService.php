<?php

namespace App\Services;

use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    public function __construct(
        private readonly LevelService $levelService,
    ) {}

    /**
     * @return array{start: Carbon, end: Carbon}
     */
    public function currentWeekBounds(?Carbon $now = null): array
    {
        $moment = ($now ?? now())->copy()->utc();

        return [
            'start' => $moment->copy()->startOfWeek(Carbon::MONDAY)->startOfDay(),
            'end' => $moment->copy()->endOfWeek(Carbon::SUNDAY)->endOfDay(),
        ];
    }

    public function weekly(int $perPage = 15, ?Carbon $now = null): LengthAwarePaginator
    {
        $bounds = $this->currentWeekBounds($now);

        $weeklyXpSub = XpTransaction::query()
            ->select([
                'user_id',
                DB::raw('SUM(amount) as period_xp'),
                DB::raw('MAX(created_at) as last_award_at'),
            ])
            ->whereBetween('created_at', [
                $bounds['start']->format('Y-m-d H:i:s'),
                $bounds['end']->format('Y-m-d H:i:s'),
            ])
            ->groupBy('user_id');

        $paginator = User::query()
            ->joinSub($weeklyXpSub, 'weekly_xp', function ($join) {
                $join->on('users.id', '=', 'weekly_xp.user_id');
            })
            ->where('users.is_active', true)
            ->where('users.leaderboard_opt_out', false)
            ->where('weekly_xp.period_xp', '>', 0)
            ->select([
                'users.id',
                'users.name',
                'users.username',
                'users.avatar_path',
                'users.total_xp',
                'weekly_xp.period_xp',
                'weekly_xp.last_award_at',
            ])
            ->orderByDesc('weekly_xp.period_xp')
            ->orderBy('weekly_xp.last_award_at')
            ->orderBy('users.id')
            ->paginate($perPage);

        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();
        $paginator->getCollection()->transform(function ($row, int $idx) use ($offset) {
            $row->rank = $offset + $idx + 1;
            $row->level = $this->levelService->levelForXp((int) $row->total_xp);
            $row->period_xp = (int) $row->period_xp;

            return $row;
        });

        return $paginator;
    }

    public function allTime(int $perPage = 15): LengthAwarePaginator
    {
        $lastAwardSub = XpTransaction::query()
            ->select([
                'user_id',
                DB::raw('MAX(created_at) as last_award_at'),
            ])
            ->groupBy('user_id');

        $paginator = User::query()
            ->leftJoinSub($lastAwardSub, 'xp_meta', function ($join) {
                $join->on('users.id', '=', 'xp_meta.user_id');
            })
            ->where('users.is_active', true)
            ->where('users.leaderboard_opt_out', false)
            ->select([
                'users.id',
                'users.name',
                'users.username',
                'users.avatar_path',
                'users.total_xp',
                'users.created_at',
                'xp_meta.last_award_at',
            ])
            ->orderByDesc('users.total_xp')
            ->orderByRaw('COALESCE(xp_meta.last_award_at, users.created_at) ASC')
            ->orderBy('users.id')
            ->paginate($perPage);

        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();
        $paginator->getCollection()->transform(function ($row, int $idx) use ($offset) {
            $row->rank = $offset + $idx + 1;
            $row->level = $this->levelService->levelForXp((int) $row->total_xp);
            $row->period_xp = (int) $row->total_xp;

            return $row;
        });

        return $paginator;
    }

    /**
     * @return array{weekly_xp: int, all_time_xp: int, opted_out: bool, weekly_rank: ?int, all_time_rank: ?int}
     */
    public function userSummary(User $user, ?Carbon $now = null): array
    {
        $bounds = $this->currentWeekBounds($now);

        $weeklyXp = max(0, (int) XpTransaction::query()
            ->where('user_id', $user->id)
            ->whereBetween('created_at', [
                $bounds['start']->format('Y-m-d H:i:s'),
                $bounds['end']->format('Y-m-d H:i:s'),
            ])
            ->sum('amount'));

        $weeklyRank = null;
        $allTimeRank = null;

        if (! $user->leaderboard_opt_out && $user->is_active) {
            if ($weeklyXp > 0) {
                $userLastWeeklyAward = XpTransaction::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('created_at', [
                        $bounds['start']->format('Y-m-d H:i:s'),
                        $bounds['end']->format('Y-m-d H:i:s'),
                    ])
                    ->max('created_at');

                $weeklySub = XpTransaction::query()
                    ->select([
                        'user_id',
                        DB::raw('SUM(amount) as period_xp'),
                        DB::raw('MAX(created_at) as last_award_at'),
                    ])
                    ->whereBetween('created_at', [
                        $bounds['start']->format('Y-m-d H:i:s'),
                        $bounds['end']->format('Y-m-d H:i:s'),
                    ])
                    ->groupBy('user_id');

                $aheadWeekly = User::query()
                    ->joinSub($weeklySub, 'wx', fn ($j) => $j->on('users.id', '=', 'wx.user_id'))
                    ->where('users.is_active', true)
                    ->where('users.leaderboard_opt_out', false)
                    ->where(function ($q) use ($weeklyXp, $userLastWeeklyAward, $user) {
                        $q->where('wx.period_xp', '>', $weeklyXp)
                            ->orWhere(function ($q2) use ($weeklyXp, $userLastWeeklyAward, $user) {
                                $q2->where('wx.period_xp', '=', $weeklyXp)
                                    ->where(function ($q3) use ($userLastWeeklyAward, $user) {
                                        $q3->where('wx.last_award_at', '<', $userLastWeeklyAward)
                                            ->orWhere(function ($q4) use ($userLastWeeklyAward, $user) {
                                                $q4->where('wx.last_award_at', '=', $userLastWeeklyAward)
                                                    ->where('users.id', '<', $user->id);
                                            });
                                    });
                            });
                    })
                    ->count();

                $weeklyRank = $aheadWeekly + 1;
            }

            $userLastAward = XpTransaction::query()->where('user_id', $user->id)->max('created_at')
                ?? $user->created_at?->format('Y-m-d H:i:s');

            $lastAwardSub = XpTransaction::query()
                ->select(['user_id', DB::raw('MAX(created_at) as last_award_at')])
                ->groupBy('user_id');

            $aheadAllTime = User::query()
                ->leftJoinSub($lastAwardSub, 'xm', fn ($j) => $j->on('users.id', '=', 'xm.user_id'))
                ->where('users.is_active', true)
                ->where('users.leaderboard_opt_out', false)
                ->where(function ($q) use ($user, $userLastAward) {
                    $q->where('users.total_xp', '>', $user->total_xp)
                        ->orWhere(function ($q2) use ($user, $userLastAward) {
                            $q2->where('users.total_xp', '=', $user->total_xp)
                                ->where(function ($q3) use ($user, $userLastAward) {
                                    $q3->whereRaw('COALESCE(xm.last_award_at, users.created_at) < ?', [$userLastAward])
                                        ->orWhere(function ($q4) use ($user, $userLastAward) {
                                            $q4->whereRaw('COALESCE(xm.last_award_at, users.created_at) = ?', [$userLastAward])
                                                ->where('users.id', '<', $user->id);
                                        });
                                });
                        });
                })
                ->count();

            $allTimeRank = $aheadAllTime + 1;
        }

        return [
            'weekly_xp' => $weeklyXp,
            'all_time_xp' => (int) $user->total_xp,
            'opted_out' => (bool) $user->leaderboard_opt_out,
            'weekly_rank' => $weeklyRank,
            'all_time_rank' => $allTimeRank,
        ];
    }
}
