<?php

namespace App\Tests\Service\Invest;

use App\Service\Invest\InDividendService;
use PHPUnit\Framework\TestCase;

class InDividendServiceTest extends TestCase
{
    private function div(string $date, float $amount): array
    {
        return ['exDate' => $date, 'amount' => $amount];
    }

    public function testQuarterlyPayerIsProjectedFromTheLastAmount(): void
    {
        $today = new \DateTimeImmutable('2026-12-05');
        $f = InDividendService::forecast([
            $this->div('2026-03-25', 0.80), $this->div('2026-06-25', 0.85), $this->div('2026-09-30', 0.85), $this->div('2026-12-01', 0.90),
        ], $today, 200);

        $this->assertSame(['2027-03-01', '2027-06-01'], array_column($f, 'exDate'));
        $this->assertSame([0.90, 0.90], array_column($f, 'amount'));
        $this->assertSame([false, false], array_column($f, 'announced'));
    }

    public function testAnnouncedDateReplacesNearbyProjection(): void
    {
        $today = new \DateTimeImmutable('2026-12-05');
        $f = InDividendService::forecast([
            $this->div('2026-03-25', 1), $this->div('2026-06-25', 1), $this->div('2026-09-25', 1), $this->div('2026-12-01', 1),
            $this->div('2027-03-10', 1.2), // announced
        ], $today, 200);

        $this->assertSame(['2027-03-10', '2027-06-01'], array_column($f, 'exDate'));
        $this->assertTrue($f[0]['announced']);
    }

    public function testStoppedPayerAndAccumulatingFundGiveNothing(): void
    {
        $today = new \DateTimeImmutable('2026-12-05');

        $this->assertSame([], InDividendService::forecast([], $today));
        $this->assertSame([], InDividendService::forecast([$this->div('2024-03-01', 1)], $today));
    }
}
