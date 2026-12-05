<?php

namespace App\Service\Invest;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Dividend history from Yahoo Finance's unofficial chart endpoint and a naive forecast built on it.
 * Never throws: a failed fetch is logged and returns null.
 *
 * shortcut: history is cached 24 h in the app cache (15 min after a failure) instead of a table, and
 * refreshed on demand rather than by a weekly job; add a table + command if Yahoo rate-limits.
 */
class InDividendService
{
    public function __construct(
        private readonly HttpClientInterface $yahooClient,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
    ) {}

    /** @return array{currency: string, dividends: array<int, array{exDate: string, amount: float}>}|null */
    public function history(string $ticker): ?array
    {
        return $this->cache->get('invest_div_' . sha1($ticker), function (ItemInterface $item) use ($ticker) {
            $item->expiresAfter(86400);

            try {
                $data = $this->yahooClient->request('GET', 'v8/finance/chart/' . rawurlencode($ticker), [
                    'query' => ['range' => '2y', 'interval' => '1mo', 'events' => 'div'],
                ])->toArray();
                $result = $data['chart']['result'][0] ?? null;
                if ($result === null) {
                    throw new \RuntimeException('Réponse Yahoo sans résultat.');
                }
            } catch (\Throwable $e) {
                $this->logger->warning('Yahoo dividends failed for {ticker}: {message}', ['ticker' => $ticker, 'message' => $e->getMessage()]);
                $item->expiresAfter(900);

                return null;
            }

            $dividends = array_map(
                fn (array $d) => ['exDate' => gmdate('Y-m-d', (int) $d['date']), 'amount' => (float) $d['amount']],
                array_values($result['events']['dividends'] ?? [])
            );
            usort($dividends, fn ($a, $b) => $a['exDate'] <=> $b['exDate']);

            return ['currency' => (string) ($result['meta']['currency'] ?? ''), 'dividends' => $dividends];
        });
    }

    /**
     * Payment cadence is inferred from the number of ex-dates in the last 12 months (monthly/quarterly/
     * half-yearly/yearly), the latest amount is carried forward, and a projected date within 20 days of an
     * announced one is dropped in favour of the announced one. Irregular payers are not forecast.
     *
     * @param array<int, array{exDate: string, amount: float}> $dividends oldest first
     * @return array<int, array{exDate: string, amount: float, announced: bool}>
     */
    public static function forecast(array $dividends, \DateTimeImmutable $today, int $horizonDays = 365): array
    {
        $todayStr = $today->format('Y-m-d');
        $horizonStr = $today->modify("+$horizonDays days")->format('Y-m-d');

        $past = array_values(array_filter($dividends, fn ($d) => $d['exDate'] <= $todayStr));
        $announced = array_values(array_filter($dividends, fn ($d) => $d['exDate'] > $todayStr && $d['exDate'] <= $horizonStr));

        $out = array_map(fn ($d) => $d + ['announced' => true], $announced);

        $last = end($past);
        if ($last !== false && $last['exDate'] >= $today->modify('-14 months')->format('Y-m-d')) {
            $n = count(array_filter($past, fn ($d) => $d['exDate'] > $today->modify('-12 months')->format('Y-m-d')));
            $interval = match (true) {
                $n >= 10 => 1,
                $n >= 3 => 3,
                $n === 2 => 6,
                default => 12,
            };

            $date = new \DateTimeImmutable($last['exDate']);
            while (($date = $date->modify("+$interval months"))->format('Y-m-d') <= $horizonStr) {
                $str = $date->format('Y-m-d');
                if ($str <= $todayStr) {
                    continue;
                }
                $nearAnnounced = array_filter($announced, fn ($a) => abs((strtotime($a['exDate']) - strtotime($str)) / 86400) <= 20);
                if (!$nearAnnounced) {
                    $out[] = ['exDate' => $str, 'amount' => $last['amount'], 'announced' => false];
                }
            }
        }

        usort($out, fn ($a, $b) => $a['exDate'] <=> $b['exDate']);

        return $out;
    }
}
