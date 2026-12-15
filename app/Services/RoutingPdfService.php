<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RoutingPdfService
{
    public function osrmUrl(): string
    {
        return rtrim((string) config('services.osrm.url', 'http://127.0.0.1:5000'), '/');
    }

    public function vroomUrl(): string
    {
        return rtrim((string) config('services.vroom.url', 'http://127.0.0.1:3000'), '/');
    }

    public function gotenbergUrl(): string
    {
        return rtrim((string) config('services.gotenberg.url', 'http://127.0.0.1:3001'), '/');
    }

    /**
     * Live health checks for OSRM, VROOM, and Gotenberg.
     */
    public function health(): array
    {
        return [
            'osrm' => $this->probe(
                $this->osrmUrl().'/route/v1/driving/8.6821,50.1109;8.6900,50.1150?overview=false',
                fn ($res) => $res->successful() && ($res->json('code') === 'Ok')
            ),
            'vroom' => $this->probe(
                $this->vroomUrl().'/health',
                fn ($res) => $res->successful()
            ),
            'gotenberg' => $this->probe(
                $this->gotenbergUrl().'/health',
                fn ($res) => $res->successful() && ($res->json('status') === 'up')
            ),
        ];
    }

    /**
     * Solve optimal stop order with VROOM and fetch exact road geometry & leg distances from OSRM.
     *
     * @param  array{name:string,lat:float,lng:float}  $depot
     * @param  array<int,array{id:int,name:string,city?:string,audit_type?:string,lat:float,lng:float,service_minutes?:int}>  $stops
     */
    public function optimizeTour(array $depot, array $stops, bool $roundTrip = true): array
    {
        $started = microtime(true);

        $vehicle = [
            'id' => 1,
            'profile' => 'car',
            'start' => [(float) $depot['lng'], (float) $depot['lat']],
        ];
        if ($roundTrip) {
            $vehicle['end'] = [(float) $depot['lng'], (float) $depot['lat']];
        }

        $stopById = [];
        $jobs = [];
        foreach ($stops as $idx => $stop) {
            $jobId = $idx + 1;
            $stopById[$jobId] = $stop;
            $jobs[] = [
                'id' => $jobId,
                'location' => [(float) $stop['lng'], (float) $stop['lat']],
                'service' => max(0, (int) ($stop['service_minutes'] ?? 30)) * 60,
            ];
        }

        $vroomRes = Http::timeout(20)
            ->acceptJson()
            ->post($this->vroomUrl(), [
                'vehicles' => [$vehicle],
                'jobs' => $jobs,
            ]);

        if (! $vroomRes->successful()) {
            throw new RuntimeException('VROOM HTTP '.$vroomRes->status().': '.$vroomRes->body());
        }

        $vroom = $vroomRes->json();
        if (($vroom['code'] ?? -1) !== 0 || empty($vroom['routes'][0]['steps'])) {
            throw new RuntimeException('VROOM error: '.($vroom['error'] ?? 'No route returned'));
        }

        $route = $vroom['routes'][0];
        $orderedSteps = [];
        $coords = [];

        foreach ($route['steps'] as $step) {
            $type = $step['type'] ?? 'job';
            if ($type === 'end' && ! $roundTrip) {
                continue;
            }
            $loc = $step['location'] ?? [0, 0];
            $coords[] = $loc[0].','.$loc[1];

            if ($type === 'start' || $type === 'end') {
                $orderedSteps[] = [
                    'type' => $type,
                    'name' => $depot['name'],
                    'city' => $depot['city'] ?? '',
                    'audit_type' => $type === 'start' ? 'Depot Start' : 'Depot Return',
                    'lat' => (float) $loc[1],
                    'lng' => (float) $loc[0],
                    'arrival_seconds' => (int) ($step['arrival'] ?? 0),
                    'service_seconds' => 0,
                ];
            } else {
                $jobId = (int) ($step['job'] ?? $step['id'] ?? 0);
                $meta = $stopById[$jobId] ?? ['name' => 'Stop #'.$jobId];
                $orderedSteps[] = [
                    'type' => 'job',
                    'job_id' => $jobId,
                    'name' => $meta['name'],
                    'city' => $meta['city'] ?? '',
                    'audit_type' => $meta['audit_type'] ?? 'Compliance Audit',
                    'lat' => (float) $loc[1],
                    'lng' => (float) $loc[0],
                    'arrival_seconds' => (int) ($step['arrival'] ?? 0),
                    'service_seconds' => (int) ($step['service'] ?? 0),
                ];
            }
        }

        // Fetch full GeoJSON road geometry + exact per-leg distances from OSRM
        $geometry = null;
        $totalDistanceMeters = 0.0;
        $totalDriveSeconds = (int) ($route['duration'] ?? 0);

        $osrmRes = Http::timeout(20)->get(
            $this->osrmUrl().'/route/v1/driving/'.implode(';', $coords),
            ['overview' => 'full', 'geometries' => 'geojson']
        );

        if ($osrmRes->successful() && ($osrmRes->json('code') === 'Ok')) {
            $osrmRoute = $osrmRes->json('routes.0');
            $geometry = $osrmRoute['geometry'] ?? null;
            $totalDistanceMeters = (float) ($osrmRoute['distance'] ?? 0);
            $totalDriveSeconds = (int) round((float) ($osrmRoute['duration'] ?? $totalDriveSeconds));
            $legs = $osrmRoute['legs'] ?? [];
            foreach ($legs as $i => $leg) {
                if (isset($orderedSteps[$i + 1])) {
                    $orderedSteps[$i + 1]['leg_distance_km'] = round(((float) ($leg['distance'] ?? 0)) / 1000, 1);
                    $orderedSteps[$i + 1]['leg_duration_min'] = (int) round(((float) ($leg['duration'] ?? 0)) / 60);
                }
            }
        }

        $orderedSteps[0]['leg_distance_km'] = 0.0;
        $orderedSteps[0]['leg_duration_min'] = 0;

        $totalServiceSeconds = (int) ($route['service'] ?? 0);

        return [
            'summary' => [
                'total_distance_km' => round($totalDistanceMeters / 1000, 1),
                'drive_minutes' => (int) round($totalDriveSeconds / 60),
                'service_minutes' => (int) round($totalServiceSeconds / 60),
                'total_minutes' => (int) round(($totalDriveSeconds + $totalServiceSeconds) / 60),
                'stops_count' => count($stops),
                'unassigned_count' => (int) ($vroom['summary']['unassigned'] ?? 0),
                'compute_ms' => (int) round((microtime(true) - $started) * 1000),
                'round_trip' => $roundTrip,
            ],
            'steps' => $orderedSteps,
            'geometry' => $geometry,
        ];
    }

    /**
     * Point-to-point or multi-waypoint driving route via OSRM.
     *
     * @param  array<int,array{lat:float,lng:float}>  $waypoints
     */
    public function route(array $waypoints, bool $includeGeometry = true): array
    {
        $coords = array_map(fn (array $w) => ((float) $w['lng']).','.((float) $w['lat']), $waypoints);
        $query = $includeGeometry
            ? ['overview' => 'full', 'geometries' => 'geojson']
            : ['overview' => 'false'];

        $res = Http::timeout(20)->get($this->osrmUrl().'/route/v1/driving/'.implode(';', $coords), $query);
        if (! $res->successful() || $res->json('code') !== 'Ok') {
            throw new RuntimeException('OSRM route error: '.$res->body());
        }

        $r = $res->json('routes.0');
        $legs = array_map(fn (array $leg) => [
            'distance_km' => round(((float) ($leg['distance'] ?? 0)) / 1000, 1),
            'duration_min' => (int) round(((float) ($leg['duration'] ?? 0)) / 60),
        ], $r['legs'] ?? []);

        return [
            'distance_km' => round(((float) ($r['distance'] ?? 0)) / 1000, 1),
            'duration_min' => (int) round(((float) ($r['duration'] ?? 0)) / 60),
            'legs' => $legs,
            'geometry' => $includeGeometry ? ($r['geometry'] ?? null) : null,
        ];
    }

    /**
     * Distance & duration matrix via OSRM table service.
     *
     * @param  array<int,array{lat:float,lng:float}>  $locations
     */
    public function matrix(array $locations): array
    {
        $coords = array_map(fn (array $l) => ((float) $l['lng']).','.((float) $l['lat']), $locations);
        $res = Http::timeout(20)->get(
            $this->osrmUrl().'/table/v1/driving/'.implode(';', $coords),
            ['annotations' => 'duration,distance']
        );

        if (! $res->successful() || $res->json('code') !== 'Ok') {
            throw new RuntimeException('OSRM matrix error: '.$res->body());
        }

        return [
            'durations_sec' => $res->json('durations', []),
            'distances_m' => $res->json('distances', []),
        ];
    }

    /**
     * Render HTML to PDF using Gotenberg Chromium endpoint.
     */
    public function renderPdf(string $html, bool $landscape = false): string
    {
        $res = Http::timeout(30)
            ->attach('files', $html, 'index.html')
            ->post($this->gotenbergUrl().'/forms/chromium/convert/html', [
                'paperWidth' => '8.27',
                'paperHeight' => '11.69',
                'marginTop' => '0.5',
                'marginBottom' => '0.5',
                'marginLeft' => '0.5',
                'marginRight' => '0.5',
                'landscape' => $landscape ? 'true' : 'false',
                'printBackground' => 'true',
            ]);

        if (! $res->successful()) {
            throw new RuntimeException('Gotenberg HTTP '.$res->status().': '.$res->body());
        }

        return $res->body();
    }

    private function probe(string $url, callable $ok): array
    {
        $start = microtime(true);
        try {
            $res = Http::timeout(3)->get($url);
            $up = (bool) $ok($res);

            return [
                'up' => $up,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
            ];
        } catch (\Throwable $e) {
            return [
                'up' => false,
                'latency_ms' => (int) round((microtime(true) - $start) * 1000),
                'error' => $e->getMessage(),
            ];
        }
    }
}
