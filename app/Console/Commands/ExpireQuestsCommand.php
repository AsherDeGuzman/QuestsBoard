<?php

namespace App\Console\Commands;

use App\Enums\QuestStatus;
use App\Models\QuestDefinition;
use Illuminate\Console\Command;

class ExpireQuestsCommand extends Command
{
    protected $signature = 'questboard:expire-quests';

    protected $description = 'Mark active quest definitions past their end timestamp as expired.';

    public function handle(): int
    {
        $updated = QuestDefinition::query()
            ->where('status', QuestStatus::Active->value)
            ->whereNotNull('ends_at')
            ->where('ends_at', '<', now()->utc())
            ->update(['status' => QuestStatus::Expired->value]);

        $this->info("Marked {$updated} expired quest(s).");

        return self::SUCCESS;
    }
}
