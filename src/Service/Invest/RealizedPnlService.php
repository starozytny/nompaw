<?php

namespace App\Service\Invest;

use App\Entity\Invest\InTransaction;

/**
 * Weighted-average-cost (PMP) replay of buys and sells, computed on the fly, nothing persisted.
 * Amounts are in the account currency with no FX revaluation (euros here).
 */
class RealizedPnlService
{
    /**
     * @param InTransaction[] $transactions oldest first (see InTransactionRepository::findByUser)
     * @return array<int, array{lineId: int, line: string, enveloppe: string, enveloppeType: string, ticker: ?string, held: float, avgCost: ?float, realized: float, sales: array, warnings: string[]}>
     */
    public function compute(array $transactions): array
    {
        $byLine = [];
        foreach ($transactions as $t) {
            $byLine[$t->getLine()->getId()][] = $t;
        }

        $out = [];
        foreach ($byLine as $lineId => $txs) {
            $line = $txs[0]->getLine();
            $result = self::computeLine(array_map(fn (InTransaction $t) => [
                'date' => $t->getDate()->format('Y-m-d'),
                'side' => $t->getSide(),
                'quantity' => $t->getQuantity(),
                'price' => $t->getUnitPrice(),
                'fees' => $t->getFees(),
            ], $txs));

            $out[] = ['lineId' => $lineId, 'line' => $line->getName(), 'enveloppe' => $line->getEnveloppe()->getName(),
                'enveloppeType' => $line->getEnveloppe()->getType()->name, 'ticker' => $line->getTicker()] + $result;
        }

        return $out;
    }

    /**
     * @param array<int, array{date: string, side: string, quantity: float, price: float, fees: float}> $txs
     * @return array{held: float, avgCost: ?float, realized: float, sales: array, warnings: string[]}
     */
    public static function computeLine(array $txs): array
    {
        $held = 0.0;
        $cost = 0.0;
        $realized = 0.0;
        $sales = [];
        $warnings = [];

        foreach ($txs as $t) {
            if ($t['side'] === InTransaction::BUY) {
                $cost += $t['quantity'] * $t['price'] + $t['fees'];
                $held += $t['quantity'];
                continue;
            }

            if ($held <= 1e-9) {
                $warnings[] = sprintf('Vente du %s ignorée : rien en portefeuille à cette date.', $t['date']);
                continue;
            }

            // Selling more than held is capped to what is held (the missing buys are not guessed).
            $qty = min($t['quantity'], $held);
            if ($qty < $t['quantity']) {
                $warnings[] = sprintf('Vente du %s limitée à %s (quantité détenue).', $t['date'], rtrim(rtrim(number_format($qty, 8, '.', ''), '0'), '.'));
            }

            $avg = $cost / $held;
            $proceeds = $qty * $t['price'] - $t['fees'] * ($qty / $t['quantity']);
            $basis = $avg * $qty;
            $gain = $proceeds - $basis;

            $realized += $gain;
            $cost -= $basis;
            $held -= $qty;
            if ($held <= 1e-9) {
                $held = 0.0;
                $cost = 0.0;
            }

            $sales[] = ['date' => $t['date'], 'quantity' => $qty, 'price' => $t['price'],
                'proceeds' => round($proceeds, 2), 'basis' => round($basis, 2), 'gain' => round($gain, 2)];
        }

        return [
            'held' => $held,
            'avgCost' => $held > 0 ? round($cost / $held, 4) : null,
            'realized' => round($realized, 2),
            'sales' => $sales,
            'warnings' => $warnings,
        ];
    }
}
