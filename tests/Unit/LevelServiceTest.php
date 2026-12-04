<?php

namespace Tests\Unit;

use App\Services\LevelService;
use PHPUnit\Framework\TestCase;

class LevelServiceTest extends TestCase
{
    public function test_level_boundaries_match_deterministic_formula(): void
    {
        $service = new LevelService();

        $this->assertSame(1, $service->levelForXp(0));
        $this->assertSame(1, $service->levelForXp(99));
        $this->assertSame(2, $service->levelForXp(100));
        $this->assertSame(2, $service->levelForXp(399));
        $this->assertSame(3, $service->levelForXp(400));
        $this->assertSame(3, $service->levelForXp(899));
        $this->assertSame(4, $service->levelForXp(900));
        $this->assertSame(5, $service->levelForXp(1600));
    }

    public function test_progress_breakdown_calculates_level_and_percentage(): void
    {
        $service = new LevelService();

        $p = $service->progressForXp(250);

        $this->assertSame(2, $p['level']);
        $this->assertSame(100, $p['current_level_xp']);
        $this->assertSame(400, $p['next_level_xp']);
        $this->assertSame(150, $p['xp_into_level']);
        $this->assertSame(300, $p['xp_needed_for_next']);
        $this->assertSame(150, $p['xp_remaining']);
        $this->assertSame(50, $p['progress_percent']);
    }

    public function test_negative_xp_clamps_safely_to_level_one(): void
    {
        $service = new LevelService();

        $this->assertSame(1, $service->levelForXp(-50));
        $this->assertSame(0, $service->progressForXp(-50)['total_xp']);
    }
}
