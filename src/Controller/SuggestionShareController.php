<?php

namespace App\Controller;

use App\Entity\Rando\RaSuggestionTrace;
use App\Repository\Rando\RaSuggestionRepository;
use App\Service\Rando\GpxService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Page publique (landing) d'une suggestion, accessible à qui a le lien (security.yaml : ^/partage-suggestion). */
class SuggestionShareController extends AbstractController
{
    /** Une couleur par trace (pas de violet) ; les points de vue prennent celle de leur trace. */
    private const COLORS = ['#059669', '#0284c7', '#d97706', '#e11d48'];

    #[Route('/partage-suggestion/{token}', name: 'app_suggestion_share', requirements: ['token' => '[a-f0-9]{32}'], methods: 'GET')]
    public function show(string $token, RaSuggestionRepository $repository, GpxService $gpxService): Response
    {
        $suggestion = $repository->findOneBy(['shareToken' => $token]);
        if (!$suggestion) {
            throw $this->createNotFoundException();
        }

        $traces = [];
        $colorByName = [];
        foreach ($suggestion->getTraces() as $i => $trace) {
            $color = self::COLORS[$i % count(self::COLORS)];
            $colorByName[$trace->getName()] = $color;
            $traces[] = [
                'name' => $trace->getName(),
                'color' => $color,
                'distanceKm' => $trace->getDistanceKm(),
                'elevationGainM' => $trace->getElevationGainM(),
                'altitudeMaxM' => $trace->getAltitudeMaxM(),
                'url' => '/' . RaSuggestionTrace::FOLDER . '/' . $trace->getFileName(),
                'viewpoints' => array_values(array_filter($suggestion->getViewpoints(), fn ($v) => ($v['trace'] ?? null) === $trace->getName() && ($v['km'] ?? null) !== null)),
            ] + self::draw($gpxService->sample($trace, 120));
        }

        $viewpoints = array_map(fn ($v) => $v + ['color' => $colorByName[$v['trace'] ?? ''] ?? null], $suggestion->getViewpoints());

        return $this->render('app/pages/suggestions/share.html.twig', ['s' => $suggestion, 'traces' => $traces, 'viewpoints' => $viewpoints]);
    }

    /**
     * Profil d'altitude (viewBox 400x110) et forme du tracé (viewBox 120x80) en chemins SVG.
     *
     * @param list<array{km: float, lat: float, lon: float, ele: ?int}> $pts
     */
    private static function draw(array $pts): array
    {
        if (count($pts) < 2) {
            return ['profile' => null, 'area' => null, 'shape' => null, 'width' => 400];
        }

        $total = max(0.01, end($pts)['km']);
        $eles = array_filter(array_column($pts, 'ele'), fn ($e) => $e !== null);
        $profile = $area = null;
        if (count($eles) > 1) {
            [$min, $max] = [min($eles), max($eles)];
            $span = max(1, $max - $min);
            $line = [];
            foreach ($pts as $p) {
                if ($p['ele'] === null) {
                    continue;
                }
                $line[] = sprintf('%.1f,%.1f', $p['km'] / $total * 400, 100 - ($p['ele'] - $min) / $span * 84);
            }
            $profile = 'M' . implode(' L', $line);
            $area = $profile . ' L400,110 L0,110 Z';
        }

        $lat0 = array_sum(array_column($pts, 'lat')) / count($pts);
        $xs = array_map(fn ($p) => $p['lon'] * cos(deg2rad($lat0)), $pts);
        $ys = array_map(fn ($p) => -$p['lat'], $pts);
        $scale = min(104 / max(1e-9, max($xs) - min($xs)), 64 / max(1e-9, max($ys) - min($ys)));
        $ox = (120 - (max($xs) - min($xs)) * $scale) / 2;
        $oy = (80 - (max($ys) - min($ys)) * $scale) / 2;
        $shape = 'M' . implode(' L', array_map(fn ($x, $y) => sprintf('%.1f,%.1f', $ox + ($x - min($xs)) * $scale, $oy + ($y - min($ys)) * $scale), $xs, $ys));

        return ['profile' => $profile, 'area' => $area, 'shape' => $shape, 'width' => 400];
    }
}
