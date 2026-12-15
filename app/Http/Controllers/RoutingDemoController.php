<?php

namespace App\Http\Controllers;

use App\Services\RoutingPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class RoutingDemoController extends Controller
{
    public function __construct(private readonly RoutingPdfService $service) {}

    public function index(): View
    {
        $health = $this->service->health();

        $presets = [
            'south' => [
                'label_de' => 'Süddeutschland Audit-Tour',
                'label_en' => 'South Germany Audit Tour',
                'depot' => [
                    'name' => 'COMPLYN Zentrale Frankfurt',
                    'city' => 'Frankfurt am Main',
                    'lat' => 50.1109,
                    'lng' => 8.6821,
                ],
                'stops' => [
                    ['name' => 'Werk Stuttgart-Vaihingen', 'city' => 'Stuttgart', 'audit_type' => 'ISO 9001 / Arbeitsschutz', 'lat' => 48.7758, 'lng' => 9.1829, 'service_minutes' => 45],
                    ['name' => 'Standort München-Nord', 'city' => 'München', 'audit_type' => 'Brandschutz-Begehung', 'lat' => 48.1351, 'lng' => 11.5820, 'service_minutes' => 60],
                    ['name' => 'Logistikzentrum Nürnberg', 'city' => 'Nürnberg', 'audit_type' => 'DGUV V3 Prüfung', 'lat' => 49.4521, 'lng' => 11.0767, 'service_minutes' => 45],
                    ['name' => 'Niederlassung Würzburg', 'city' => 'Würzburg', 'audit_type' => 'DSGVO Standort-Check', 'lat' => 49.7913, 'lng' => 9.9534, 'service_minutes' => 30],
                ],
            ],
            'west' => [
                'label_de' => 'Rhein-Ruhr Compliance-Tour',
                'label_en' => 'Rhine-Ruhr Compliance Tour',
                'depot' => [
                    'name' => 'Regionalbüro Köln',
                    'city' => 'Köln',
                    'lat' => 50.9375,
                    'lng' => 6.9603,
                ],
                'stops' => [
                    ['name' => 'Produktion Düsseldorf', 'city' => 'Düsseldorf', 'audit_type' => 'ISO 14001 Umwelt', 'lat' => 51.2277, 'lng' => 6.7735, 'service_minutes' => 45],
                    ['name' => 'Lager Dortmund-West', 'city' => 'Dortmund', 'audit_type' => 'Gefahrstoff-Check', 'lat' => 51.5136, 'lng' => 7.4653, 'service_minutes' => 40],
                    ['name' => 'Werk Essen', 'city' => 'Essen', 'audit_type' => 'Arbeitssicherheit', 'lat' => 51.4556, 'lng' => 7.0116, 'service_minutes' => 50],
                    ['name' => 'Büro Bonn', 'city' => 'Bonn', 'audit_type' => 'Datenschutz-Audit', 'lat' => 50.7374, 'lng' => 7.0982, 'service_minutes' => 30],
                ],
            ],
            'north' => [
                'label_de' => 'Nord-Ost Prüfroute',
                'label_en' => 'North-East Inspection Route',
                'depot' => [
                    'name' => 'Hub Hamburg-Mitte',
                    'city' => 'Hamburg',
                    'lat' => 53.5511,
                    'lng' => 9.9937,
                ],
                'stops' => [
                    ['name' => 'Hafen-Terminal Bremen', 'city' => 'Bremen', 'audit_type' => 'Arbeitsschutz-Audit', 'lat' => 53.0793, 'lng' => 8.8017, 'service_minutes' => 45],
                    ['name' => 'Werk Hannover', 'city' => 'Hannover', 'audit_type' => 'ISO 27001 Vor-Ort', 'lat' => 52.3759, 'lng' => 9.7320, 'service_minutes' => 60],
                    ['name' => 'Standort Berlin-Mitte', 'city' => 'Berlin', 'audit_type' => 'Compliance-Review', 'lat' => 52.5200, 'lng' => 13.4050, 'service_minutes' => 60],
                ],
            ],
        ];

        return view('demo.routing', [
            'health' => $health,
            'presets' => $presets,
        ]);
    }

    public function health(): JsonResponse
    {
        return response()->json($this->service->health());
    }

    public function optimize(Request $request): JsonResponse
    {
        $data = $request->validate([
            'depot.name' => ['required', 'string', 'max:120'],
            'depot.city' => ['nullable', 'string', 'max:80'],
            'depot.lat' => ['required', 'numeric', 'between:45,56'],
            'depot.lng' => ['required', 'numeric', 'between:5,16'],
            'round_trip' => ['sometimes', 'boolean'],
            'stops' => ['required', 'array', 'min:1', 'max:25'],
            'stops.*.name' => ['required', 'string', 'max:120'],
            'stops.*.city' => ['nullable', 'string', 'max:80'],
            'stops.*.audit_type' => ['nullable', 'string', 'max:120'],
            'stops.*.lat' => ['required', 'numeric', 'between:45,56'],
            'stops.*.lng' => ['required', 'numeric', 'between:5,16'],
            'stops.*.service_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
        ]);

        try {
            $result = $this->service->optimizeTour(
                $data['depot'],
                $data['stops'],
                (bool) ($data['round_trip'] ?? true)
            );

            return response()->json($result);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function pdf(Request $request): Response
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:160'],
            'summary' => ['required', 'array'],
            'steps' => ['required', 'array', 'min:2', 'max:30'],
            'steps.*.type' => ['nullable', 'string', 'max:20'],
            'steps.*.name' => ['nullable', 'string', 'max:120'],
            'steps.*.city' => ['nullable', 'string', 'max:80'],
            'steps.*.audit_type' => ['nullable', 'string', 'max:120'],
            'steps.*.leg_distance_km' => ['nullable', 'numeric'],
            'steps.*.leg_duration_min' => ['nullable', 'integer'],
            'steps.*.service_seconds' => ['nullable', 'integer'],
        ]);

        $html = view('demo.tour-pdf', [
            'title' => ($data['title'] ?? '') ?: __('Audit-Tourenprotokoll'),
            'summary' => $data['summary'],
            'steps' => $data['steps'],
            'generatedAt' => now()->format('d.m.Y H:i'),
            'companyName' => auth()->user()?->companies()->first()?->name ?? 'COMPLYN Demo GmbH',
            'locale' => app()->getLocale(),
        ])->render();

        $pdf = $this->service->renderPdf($html);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="complyn-audit-tour.pdf"',
        ]);
    }
}
