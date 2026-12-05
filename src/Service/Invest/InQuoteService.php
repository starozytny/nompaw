<?php

namespace App\Service\Invest;

use App\Entity\Invest\InSnapshot;
use App\Entity\Main\User;
use App\Repository\Invest\InLineRepository;
use App\Repository\Invest\InSnapshotRepository;
use App\Repository\Invest\InTransactionRepository;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Pulls the last quoted price from Yahoo Finance for every held line that has a ticker and stores
 * quantity x price as today's InSnapshot (one per line and day, overwritten on each refresh), so the
 * Évolution tab builds its history from the same table as manual valuations.
 *
 * shortcut: EUR-quoted lines only (same limit as dividends) and no intraday history, only the last
 * price of each day; add an FX lookup if a non-EUR line shows up.
 */
class InQuoteService
{
    public function __construct(
        private readonly HttpClientInterface $yahooClient,
        private readonly InTransactionRepository $transactionRepository,
        private readonly InLineRepository $lineRepository,
        private readonly InSnapshotRepository $snapshotRepository,
        private readonly RealizedPnlService $pnlService,
        private readonly LoggerInterface $logger,
    ) {}

    /** @return array{updated: array<int, array{line: string, price: float, value: float}>, skipped: array<int, array{line: string, reason: string}>} */
    public function refresh(User $user): array
    {
        $today = new \DateTime('today');
        $updated = [];
        $skipped = [];

        // Capped like the dividends endpoint so one click cannot fan out into dozens of Yahoo calls.
        $held = array_slice(array_filter($this->pnlService->compute($this->transactionRepository->findByUser($user)), fn ($p) => $p['held'] > 0), 0, 40);

        foreach ($held as $p) {
            if (!$p['ticker']) {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Ticker Yahoo manquant'];
                continue;
            }

            $quote = $this->quote($p['ticker']);
            if ($quote === null) {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Yahoo indisponible'];
                continue;
            }
            if ($quote['currency'] !== 'EUR') {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Devise ' . $quote['currency'] . ' non gérée'];
                continue;
            }

            $line = $this->lineRepository->find($p['lineId']);
            $snapshot = $this->snapshotRepository->findOneByLineAndDate($line, $today) ?? (new InSnapshot())->setLine($line)->setDate($today);
            $value = round($p['held'] * $quote['price'], 2);
            $this->snapshotRepository->save($snapshot->setValue($value), true);

            $updated[] = ['line' => $p['line'], 'price' => $quote['price'], 'value' => $value];
        }

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    /** @return array{price: float, currency: string}|null */
    private function quote(string $ticker): ?array
    {
        try {
            $meta = $this->yahooClient->request('GET', 'v8/finance/chart/' . rawurlencode($ticker), [
                'query' => ['range' => '1d', 'interval' => '1d'],
            ])->toArray()['chart']['result'][0]['meta'] ?? null;
            if (!isset($meta['regularMarketPrice'], $meta['currency'])) {
                throw new \RuntimeException('Réponse Yahoo sans cours.');
            }

            return ['price' => (float) $meta['regularMarketPrice'], 'currency' => (string) $meta['currency']];
        } catch (\Throwable $e) {
            $this->logger->warning('Yahoo quote failed for {ticker}: {message}', ['ticker' => $ticker, 'message' => $e->getMessage()]);

            return null;
        }
    }
}
