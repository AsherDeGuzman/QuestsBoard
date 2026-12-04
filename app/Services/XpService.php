<?php

namespace App\Services;

use App\Models\User;
use App\Models\XpTransaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class XpService
{
    /**
     * Record an immutable XP ledger transaction idempotently and update cached `users.total_xp` atomically.
     * Returns null if a transaction with the given idempotency key already exists.
     */
    public function award(
        User $user,
        int $amount,
        string $sourceType,
        ?int $sourceId,
        string $reason,
        string $idempotencyKey,
        ?Carbon $createdAt = null,
    ): ?XpTransaction {
        if ($amount === 0) {
            return null;
        }

        return DB::transaction(function () use ($user, $amount, $sourceType, $sourceId, $reason, $idempotencyKey, $createdAt): ?XpTransaction {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (XpTransaction::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                return null;
            }

            try {
                $transaction = XpTransaction::query()->create([
                    'user_id' => $lockedUser->id,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'amount' => $amount,
                    'reason' => $reason,
                    'idempotency_key' => $idempotencyKey,
                    'created_at' => ($createdAt ?? now())->copy()->utc(),
                ]);
            } catch (UniqueConstraintViolationException) {
                return null;
            }

            $newBalance = max(0, (int) $lockedUser->total_xp + $amount);
            $lockedUser->forceFill(['total_xp' => $newBalance])->save();
            $user->forceFill(['total_xp' => $newBalance]);

            return $transaction;
        });
    }

    /**
     * Recompute cached total_xp directly from immutable ledger entries.
     */
    public function recalculateTotalXp(User $user): int
    {
        return DB::transaction(function () use ($user): int {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $sum = (int) XpTransaction::query()
                ->where('user_id', $lockedUser->id)
                ->sum('amount');

            $total = max(0, $sum);
            $lockedUser->forceFill(['total_xp' => $total])->save();
            $user->forceFill(['total_xp' => $total]);

            return $total;
        });
    }
}
