<?php

namespace App\Controller\InternApi\Invest;

use App\Entity\Invest\InEnveloppe;
use App\Entity\Invest\InLine;
use App\Entity\Invest\InSnapshot;
use App\Entity\Invest\InTransaction;
use App\Repository\Invest\InEnveloppeRepository;
use App\Repository\Invest\InLineRepository;
use App\Repository\Invest\InSnapshotRepository;
use App\Repository\Invest\InTransactionRepository;
use App\Service\Api\ApiResponse;
use App\Service\Data\DataInvest;
use App\Service\Invest\InDividendService;
use App\Service\Invest\InQuoteService;
use App\Service\Invest\InvestSeedService;
use App\Service\Invest\InvestTrackingBuilder;
use App\Service\Invest\RealizedPnlService;
use App\Service\ValidatorService;
use DateTime;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/intern/api/invest', name: 'intern_api_invest_')]
class InvestController extends AbstractController
{
    #[Route('/tracking', name: 'tracking', options: ['expose' => true], methods: 'GET')]
    public function tracking(InvestTrackingBuilder $trackingBuilder, ApiResponse $apiResponse): Response
    {
        return $apiResponse->apiJsonResponseCustom($trackingBuilder->build($this->getUser()));
    }

    /**
     * Fills an empty account with Shanbo's real starting positions (see InvestSeedService) — the
     * button shown when the Positions tab has no envelope yet, needed on prod which starts empty.
     */
    #[Route('/seed', name: 'seed', options: ['expose' => true], methods: 'POST')]
    public function seed(InvestSeedService $seedService, ApiResponse $apiResponse): Response
    {
        try {
            $seedService->seedInitialData($this->getUser());
        } catch (RuntimeException $e) {
            return $apiResponse->apiJsonResponseBadRequest($e->getMessage());
        }

        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/enveloppes', name: 'enveloppe_save', options: ['expose' => true], methods: 'POST')]
    public function saveEnveloppe(Request $request, InEnveloppeRepository $enveloppeRepository, DataInvest $dataEntity,
                                  ValidatorService $validator, ApiResponse $apiResponse): Response
    {
        $data = json_decode($request->getContent());
        if ($data === null || empty($data->name) || !isset($data->type)) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $user = $this->getUser();
        $enveloppe = (!empty($data->id) ? $enveloppeRepository->find($data->id) : null) ?? (new InEnveloppe())->setUser($user);
        if ($enveloppe->getUser() !== $user) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $enveloppe = $dataEntity->setDataEnveloppe($enveloppe, $data);

        $noErrors = $validator->validate($enveloppe);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $enveloppeRepository->save($enveloppe, true);
        return $apiResponse->apiJsonResponseCustom(['id' => $enveloppe->getId()]);
    }

    #[Route('/enveloppes/{id}', name: 'enveloppe_delete', options: ['expose' => true], methods: 'DELETE')]
    public function deleteEnveloppe(InEnveloppe $enveloppe, InEnveloppeRepository $enveloppeRepository, ApiResponse $apiResponse): Response
    {
        if ($enveloppe->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $enveloppeRepository->remove($enveloppe, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/lines', name: 'line_save', options: ['expose' => true], methods: 'POST')]
    public function saveLine(Request $request, InEnveloppeRepository $enveloppeRepository, InLineRepository $lineRepository,
                             DataInvest $dataEntity, ValidatorService $validator, ApiResponse $apiResponse): Response
    {
        $data = json_decode($request->getContent());
        if ($data === null || empty($data->name) || empty($data->enveloppeId)) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $user = $this->getUser();
        $line = !empty($data->id) ? $lineRepository->find($data->id) : null;
        if ($line && $line->getEnveloppe()->getUser() !== $user) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        if (!$line) {
            $enveloppe = $enveloppeRepository->find($data->enveloppeId);
            if (!$enveloppe || $enveloppe->getUser() !== $user) {
                return $apiResponse->apiJsonResponseForbidden();
            }
            $line = (new InLine())->setEnveloppe($enveloppe);
        }

        $line = $dataEntity->setDataLine($line, $data);

        $noErrors = $validator->validate($line);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $lineRepository->save($line, true);
        return $apiResponse->apiJsonResponseCustom(['id' => $line->getId()]);
    }

    #[Route('/lines/{id}', name: 'line_delete', options: ['expose' => true], methods: 'DELETE')]
    public function deleteLine(InLine $line, InLineRepository $lineRepository, ApiResponse $apiResponse): Response
    {
        if ($line->getEnveloppe()->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $lineRepository->remove($line, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/snapshots', name: 'snapshot_save', options: ['expose' => true], methods: 'POST')]
    public function saveSnapshot(Request $request, InLineRepository $lineRepository, InSnapshotRepository $snapshotRepository,
                                 DataInvest $dataEntity, ValidatorService $validator, ApiResponse $apiResponse): Response
    {
        $data = json_decode($request->getContent());
        if ($data === null || empty($data->lineId) || empty($data->date) || !isset($data->value)) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $line = $lineRepository->find($data->lineId);
        if (!$line || $line->getEnveloppe()->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $date = DateTime::createFromFormat('Y-m-d', $data->date);
        $snapshot = $snapshotRepository->findOneByLineAndDate($line, $date) ?? (new InSnapshot())->setLine($line);
        $snapshot = $dataEntity->setDataSnapshot($snapshot, $data);

        $noErrors = $validator->validate($snapshot);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $snapshotRepository->save($snapshot, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/snapshots/{id}', name: 'snapshot_delete', options: ['expose' => true], methods: 'DELETE')]
    public function deleteSnapshot(InSnapshot $snapshot, InSnapshotRepository $snapshotRepository, ApiResponse $apiResponse): Response
    {
        if ($snapshot->getLine()->getEnveloppe()->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $snapshotRepository->remove($snapshot, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/transactions', name: 'transactions_list', options: ['expose' => true], methods: 'GET')]
    public function transactions(InTransactionRepository $repository, RealizedPnlService $pnlService, ApiResponse $apiResponse): Response
    {
        $transactions = $repository->findByUser($this->getUser());

        return $apiResponse->apiJsonResponseCustom([
            'transactions' => array_map(fn (InTransaction $t) => [
                'id' => $t->getId(),
                'lineId' => $t->getLine()->getId(),
                'line' => $t->getLine()->getName(),
                'enveloppe' => $t->getLine()->getEnveloppe()->getName(),
                'date' => $t->getDate()->format('Y-m-d'),
                'side' => $t->getSide(),
                'quantity' => $t->getQuantity(),
                'unitPrice' => $t->getUnitPrice(),
                'fees' => $t->getFees(),
            ], array_reverse($transactions)),
            'positions' => $pnlService->compute($transactions),
        ]);
    }

    #[Route('/transactions', name: 'transaction_save', options: ['expose' => true], methods: 'POST')]
    public function saveTransaction(Request $request, InLineRepository $lineRepository, InTransactionRepository $repository,
                                    ValidatorService $validator, ApiResponse $apiResponse): Response
    {
        $data = json_decode($request->getContent());
        if ($data === null || empty($data->lineId) || empty($data->date) || !isset($data->side, $data->quantity, $data->price)) {
            return $apiResponse->apiJsonResponseBadRequest('Les données sont vides.');
        }

        $line = $lineRepository->find($data->lineId);
        if (!$line || $line->getEnveloppe()->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $date = DateTime::createFromFormat('Y-m-d', (string) $data->date);
        if (!$date) {
            return $apiResponse->apiJsonResponseBadRequest('Date invalide.');
        }

        $transaction = (new InTransaction())
            ->setLine($line)
            ->setDate($date->setTime(0, 0))
            ->setSide((string) $data->side)
            ->setQuantity((float) $data->quantity)
            ->setUnitPrice((float) $data->price)
            ->setFees((float) ($data->fees ?? 0))
        ;

        $noErrors = $validator->validate($transaction);
        if ($noErrors !== true) {
            return $apiResponse->apiJsonResponseValidationFailed($noErrors);
        }

        $repository->save($transaction, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    #[Route('/transactions/{id}', name: 'transaction_delete', options: ['expose' => true], methods: 'DELETE')]
    public function deleteTransaction(InTransaction $transaction, InTransactionRepository $repository, ApiResponse $apiResponse): Response
    {
        if ($transaction->getLine()->getEnveloppe()->getUser() !== $this->getUser()) {
            return $apiResponse->apiJsonResponseForbidden();
        }

        $repository->remove($transaction, true);
        return $apiResponse->apiJsonResponseSuccessful('ok');
    }

    /** Upcoming dividends for held lines that have a Yahoo ticker (EUR-quoted only for now). Calls Yahoo, so the front loads it on demand. */
    #[Route('/dividends', name: 'dividends', options: ['expose' => true], methods: 'GET')]
    public function dividends(InTransactionRepository $repository, RealizedPnlService $pnlService, InDividendService $dividendService,
                              ApiResponse $apiResponse): Response
    {
        $today = new \DateTimeImmutable('today');
        $items = [];
        $skipped = [];

        // Lines are capped so one page load cannot fan out into dozens of Yahoo calls.
        foreach (array_slice(array_filter($pnlService->compute($repository->findByUser($this->getUser())), fn ($p) => $p['held'] > 0), 0, 40) as $p) {
            if (!$p['ticker']) {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Ticker Yahoo manquant'];
                continue;
            }

            $history = $dividendService->history($p['ticker']);
            if ($history === null) {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Yahoo indisponible'];
            } elseif ($history['currency'] !== 'EUR') {
                $skipped[] = ['line' => $p['line'], 'reason' => 'Devise ' . $history['currency'] . ' non gérée'];
            } else {
                foreach (InDividendService::forecast($history['dividends'], $today) as $d) {
                    $items[] = ['lineId' => $p['lineId'], 'line' => $p['line'], 'ticker' => $p['ticker'], 'exDate' => $d['exDate'],
                        'perShare' => $d['amount'], 'total' => round($d['amount'] * $p['held'], 2), 'announced' => $d['announced']];
                }
            }
        }

        usort($items, fn ($a, $b) => $a['exDate'] <=> $b['exDate']);

        return $apiResponse->apiJsonResponseCustom(['items' => $items, 'skipped' => $skipped]);
    }

    /** Stores today's market value (held quantity x last Yahoo price) as a snapshot for each held line with a ticker. */
    #[Route('/quotes/refresh', name: 'quotes_refresh', options: ['expose' => true], methods: 'POST')]
    public function refreshQuotes(InQuoteService $quoteService, ApiResponse $apiResponse): Response
    {
        return $apiResponse->apiJsonResponseCustom($quoteService->refresh($this->getUser()));
    }
}
