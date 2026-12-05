<?php

namespace App\Tests\Service\Invest;

use App\Service\Invest\RealizedPnlService;
use PHPUnit\Framework\TestCase;

class RealizedPnlServiceTest extends TestCase
{
    private function tx(string $date, string $side, float $qty, float $price, float $fees = 0): array
    {
        return ['date' => $date, 'side' => $side, 'quantity' => $qty, 'price' => $price, 'fees' => $fees];
    }

    public function testAverageCostAcrossTwoBuysThenPartialSell(): void
    {
        $r = RealizedPnlService::computeLine([
            $this->tx('2025-01-01', 'BUY', 10, 100, 5),  // cost 1005
            $this->tx('2025-02-01', 'BUY', 10, 120, 5),  // cost 1205 -> 2210 for 20, avg 110.5
            $this->tx('2025-03-01', 'SELL', 5, 130, 2),  // proceeds 648, basis 552.5
        ]);

        $this->assertSame(15.0, $r['held']);
        $this->assertSame(110.5, $r['avgCost']);        // a sale does not move the average
        $this->assertSame(95.5, $r['realized']);
        $this->assertSame([], $r['warnings']);
    }

    public function testFullSellClosesTheLot(): void
    {
        $r = RealizedPnlService::computeLine([
            $this->tx('2025-01-01', 'BUY', 4, 50),
            $this->tx('2025-02-01', 'SELL', 4, 40),
        ]);

        $this->assertSame(0.0, $r['held']);
        $this->assertNull($r['avgCost']);
        $this->assertSame(-40.0, $r['realized']);
    }

    public function testSellingMoreThanHeldIsCappedWithWarning(): void
    {
        $r = RealizedPnlService::computeLine([
            $this->tx('2025-01-01', 'BUY', 2, 10),
            $this->tx('2025-02-01', 'SELL', 5, 20, 5), // fees prorated to the 2 actually sold
        ]);

        $this->assertSame(0.0, $r['held']);
        $this->assertSame(2.0, $r['sales'][0]['quantity']);
        $this->assertSame(18.0, $r['realized']);        // 2*20 - 5*(2/5) - 2*10
        $this->assertCount(1, $r['warnings']);
    }

    public function testSellWithNothingHeldIsIgnored(): void
    {
        $r = RealizedPnlService::computeLine([$this->tx('2025-01-01', 'SELL', 1, 10)]);

        $this->assertSame(0.0, $r['realized']);
        $this->assertCount(1, $r['warnings']);
    }
}
