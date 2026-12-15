<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoutingApiTest extends TestCase
{
    public function test_api_health_route_matrix_optimize_and_pdf(): void
    {
        Http::fake([
            'http://127.0.0.1:5000/route/*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 393000,
                    'duration' => 13980,
                    'geometry' => ['type' => 'LineString', 'coordinates' => [[8.6821, 50.1109], [11.5820, 48.1351]]],
                    'legs' => [['distance' => 393000, 'duration' => 13980]],
                ]],
            ], 200),
            'http://127.0.0.1:5000/table/*' => Http::response([
                'code' => 'Ok',
                'durations' => [[0, 7200], [7200, 0]],
                'distances' => [[0, 205000], [205000, 0]],
            ], 200),
            'http://127.0.0.1:3000/health' => Http::response('', 200),
            'http://127.0.0.1:3000' => Http::response([
                'code' => 0,
                'summary' => ['unassigned' => 0],
                'routes' => [[
                    'duration' => 7200,
                    'service' => 1800,
                    'steps' => [
                        ['type' => 'start', 'location' => [8.6821, 50.1109], 'arrival' => 0],
                        ['type' => 'job', 'job' => 1, 'location' => [9.1829, 48.7758], 'arrival' => 3600, 'service' => 1800],
                        ['type' => 'end', 'location' => [8.6821, 50.1109], 'arrival' => 9000],
                    ],
                ]],
            ], 200),
            'http://127.0.0.1:3001/health' => Http::response(['status' => 'up'], 200),
            'http://127.0.0.1:3001/forms/*' => Http::response('%PDF-1.4 mock', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');

        $this->postJson('/api/v1/route', [
            'waypoints' => [
                ['lat' => 50.1109, 'lng' => 8.6821],
                ['lat' => 48.1351, 'lng' => 11.5820],
            ],
        ])->assertOk()
            ->assertJsonPath('distance_km', 393);

        $this->postJson('/api/v1/matrix', [
            'locations' => [
                ['lat' => 50.1109, 'lng' => 8.6821],
                ['lat' => 48.7758, 'lng' => 9.1829],
            ],
        ])->assertOk()
            ->assertJsonPath('distances_m.0.1', 205000);

        $opt = $this->postJson('/api/v1/optimize', [
            'depot' => ['name' => 'Frankfurt', 'lat' => 50.1109, 'lng' => 8.6821],
            'stops' => [['name' => 'Stuttgart', 'lat' => 48.7758, 'lng' => 9.1829, 'service_minutes' => 30]],
        ])->assertOk()
            ->assertJsonPath('summary.stops_count', 1)
            ->json();

        $this->postJson('/api/v1/pdf/html', [
            'html' => '<h1>Test</h1>',
            'filename' => 'invoice.pdf',
        ])->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->postJson('/api/v1/pdf/tour', [
            'title' => 'API Tour',
            'summary' => $opt['summary'],
            'steps' => $opt['steps'],
        ])->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_api_key_guard_when_configured(): void
    {
        config(['services.routing_api.key' => 'secret-test-key']);

        Http::fake([
            'http://127.0.0.1:5000/*' => Http::response(['code' => 'Ok'], 200),
            'http://127.0.0.1:3000/*' => Http::response('', 200),
            'http://127.0.0.1:3001/*' => Http::response(['status' => 'up'], 200),
        ]);

        $this->getJson('/api/v1/health')->assertUnauthorized();
        $this->withHeader('X-API-Key', 'wrong')->getJson('/api/v1/health')->assertUnauthorized();
        $this->withHeader('X-API-Key', 'secret-test-key')->getJson('/api/v1/health')->assertOk();
        $this->withToken('secret-test-key')->getJson('/api/v1/health')->assertOk();
    }
}
