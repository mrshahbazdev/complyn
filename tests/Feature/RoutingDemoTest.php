<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoutingDemoTest extends TestCase
{
    public function test_demo_page_and_health_endpoint_render(): void
    {
        Http::fake([
            '*/route/v1/driving/*' => Http::response(['code' => 'Ok'], 200),
            '*:3000/health' => Http::response('', 200),
            '*:3001/health' => Http::response(['status' => 'up'], 200),
        ]);

        $this->get('/demo')
            ->assertOk()
            ->assertSee('Compliance-Tourenplaner');

        $this->getJson('/demo/health')
            ->assertOk()
            ->assertJsonPath('osrm.up', true)
            ->assertJsonPath('vroom.up', true)
            ->assertJsonPath('gotenberg.up', true);
    }

    public function test_demo_optimize_and_pdf_endpoints(): void
    {
        Http::fake([
            'http://127.0.0.1:3000*' => Http::response([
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
            'http://127.0.0.1:5000*' => Http::response([
                'code' => 'Ok',
                'routes' => [[
                    'distance' => 410000,
                    'duration' => 7200,
                    'geometry' => ['type' => 'LineString', 'coordinates' => [[8.6821, 50.1109], [9.1829, 48.7758], [8.6821, 50.1109]]],
                    'legs' => [
                        ['distance' => 205000, 'duration' => 3600],
                        ['distance' => 205000, 'duration' => 3600],
                    ],
                ]],
            ], 200),
            'http://127.0.0.1:3001/*' => Http::response('%PDF-1.4 fake-pdf-bytes', 200, ['Content-Type' => 'application/pdf']),
        ]);

        $opt = $this->postJson('/demo/optimize', [
            'depot' => ['name' => 'Frankfurt HQ', 'city' => 'Frankfurt', 'lat' => 50.1109, 'lng' => 8.6821],
            'stops' => [
                ['name' => 'Werk Stuttgart', 'city' => 'Stuttgart', 'audit_type' => 'ISO 9001', 'lat' => 48.7758, 'lng' => 9.1829, 'service_minutes' => 30],
            ],
            'round_trip' => true,
        ])->assertOk()
            ->assertJsonPath('summary.total_distance_km', 410)
            ->assertJsonPath('summary.stops_count', 1)
            ->json();

        $this->post('/demo/pdf', [
            'title' => 'Test Audit Tour',
            'summary' => $opt['summary'],
            'steps' => $opt['steps'],
        ])->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }
}
