<?php

namespace App\Tests\Service\Budget;

use App\Entity\Budget\BuRule;
use App\Service\Budget\CategorizationService;
use PHPUnit\Framework\TestCase;

class CategorizationServiceTest extends TestCase
{
    private function rule(array $keywords, bool $matchAll): BuRule
    {
        return (new BuRule())->setKeywords($keywords)->setMatchAll($matchAll);
    }

    public function testMatchAllNeedsEveryKeyword(): void
    {
        $rule = $this->rule(['carrefour', 'market'], true);

        $this->assertTrue(CategorizationService::matches($rule, 'CARREFOUR MARKET PARIS'));
        $this->assertFalse(CategorizationService::matches($rule, 'CARREFOUR CITY'));
    }

    public function testMatchAnyNeedsOneKeyword(): void
    {
        $rule = $this->rule(['sncf', 'ouigo'], false);

        $this->assertTrue(CategorizationService::matches($rule, 'Billet OUIGO'));
        $this->assertFalse(CategorizationService::matches($rule, 'Boulangerie'));
    }

    public function testCaseAndAccentInsensitive(): void
    {
        $this->assertTrue(CategorizationService::matches($this->rule(['café'], true), 'CAFE DE LA GARE'));
        $this->assertTrue(CategorizationService::matches($this->rule(['CAFE'], true), 'Café de la gare'));
    }

    public function testBlankKeywordsNeverMatch(): void
    {
        $this->assertFalse(CategorizationService::matches($this->rule([], true), 'anything'));
        $this->assertFalse(CategorizationService::matches($this->rule(['  '], false), 'anything'));
    }
}
