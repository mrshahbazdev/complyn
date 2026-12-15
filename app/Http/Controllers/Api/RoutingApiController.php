<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RoutingPdfService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RoutingApiController extends Controller
{
    public function __construct(private readonly RoutingPdfService $service) {}

    public function health(): JsonResponse
    {
        $services = $this->service->health();
        $allUp = collect($services)->every(fn (array $s) => (bool) ($s['up'] ?? false));

        return response()->json([
            'status' => $allUp ? 'ok' : 'degraded',
            'services' => $services,
        ], $allUp ? 200 : 503);
    }

    public function route(Request $request): JsonResponse
    {
        $data = $request->validate([
            'waypoints' => ['required', 'array', 'min:2', 'max:50'],
            'waypoints.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'waypoints.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'geometry' => ['sometimes', 'boolean'],
        ]);

        try {
            return response()->json(
                $this->service->route($data['waypoints'], (bool) ($data['geometry'] ?? true))
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function matrix(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locations' => ['required', 'array', 'min:2', 'max:100'],
            'locations.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'locations.*.lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        try {
            return response()->json($this->service->matrix($data['locations']));
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function optimize(Request $request): JsonResponse
    {
        $data = $request->validate([
            'depot.name' => ['required', 'string', 'max:120'],
            'depot.city' => ['nullable', 'string', 'max:80'],
            'depot.lat' => ['required', 'numeric', 'between:-90,90'],
            'depot.lng' => ['required', 'numeric', 'between:-180,180'],
            'round_trip' => ['sometimes', 'boolean'],
            'stops' => ['required', 'array', 'min:1', 'max:50'],
            'stops.*.name' => ['required', 'string', 'max:120'],
            'stops.*.city' => ['nullable', 'string', 'max:80'],
            'stops.*.audit_type' => ['nullable', 'string', 'max:120'],
            'stops.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'stops.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'stops.*.service_minutes' => ['nullable', 'integer', 'min:0', 'max:480'],
        ]);

        try {
            return response()->json(
                $this->service->optimizeTour(
                    $data['depot'],
                    $data['stops'],
                    (bool) ($data['round_trip'] ?? true)
                )
            );
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function pdfFromHtml(Request $request): Response|JsonResponse
    {
        $data = $request->validate([
            'html' => ['required', 'string', 'max:2000000'],
            'filename' => ['nullable', 'string', 'max:120'],
            'landscape' => ['sometimes', 'boolean'],
        ]);

        $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($data['filename'] ?? 'document.pdf')) ?: 'document.pdf';
        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        try {
            $pdf = $this->service->renderPdf($data['html'], (bool) ($data['landscape'] ?? false));

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }

    public function pdfFromTour(Request $request): Response|JsonResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:160'],
            'company_name' => ['nullable', 'string', 'max:120'],
            'locale' => ['nullable', 'in:de,en'],
            'summary' => ['required', 'array'],
            'steps' => ['required', 'array', 'min:2', 'max:55'],
        ]);

        $locale = $data['locale'] ?? app()->getLocale();
        app()->setLocale($locale);

        $html = view('demo.tour-pdf', [
            'title' => ($data['title'] ?? '') ?: __('Audit-Tourenprotokoll'),
            'summary' => $data['summary'],
            'steps' => $data['steps'],
            'generatedAt' => now()->format('d.m.Y H:i'),
            'companyName' => $data['company_name'] ?? 'COMPLYN',
            'locale' => $locale,
        ])->render();

        try {
            $pdf = $this->service->renderPdf($html);

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="complyn-audit-tour.pdf"',
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 502);
        }
    }
}
