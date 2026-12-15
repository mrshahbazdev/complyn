@php
    $locale = app()->getLocale();
    $isAuth = auth()->check();
    $germanCities = [
        ['name' => 'Standort Berlin-Mitte', 'city' => 'Berlin', 'lat' => 52.5200, 'lng' => 13.4050],
        ['name' => 'Hub Hamburg-Mitte', 'city' => 'Hamburg', 'lat' => 53.5511, 'lng' => 9.9937],
        ['name' => 'Standort München-Nord', 'city' => 'München', 'lat' => 48.1351, 'lng' => 11.5820],
        ['name' => 'Regionalbüro Köln', 'city' => 'Köln', 'lat' => 50.9375, 'lng' => 6.9603],
        ['name' => 'COMPLYN Zentrale Frankfurt', 'city' => 'Frankfurt am Main', 'lat' => 50.1109, 'lng' => 8.6821],
        ['name' => 'Werk Stuttgart-Vaihingen', 'city' => 'Stuttgart', 'lat' => 48.7758, 'lng' => 9.1829],
        ['name' => 'Produktion Düsseldorf', 'city' => 'Düsseldorf', 'lat' => 51.2277, 'lng' => 6.7735],
        ['name' => 'Werk Leipzig', 'city' => 'Leipzig', 'lat' => 51.3397, 'lng' => 12.3731],
        ['name' => 'Lager Dortmund-West', 'city' => 'Dortmund', 'lat' => 51.5136, 'lng' => 7.4653],
        ['name' => 'Werk Essen', 'city' => 'Essen', 'lat' => 51.4556, 'lng' => 7.0116],
        ['name' => 'Hafen-Terminal Bremen', 'city' => 'Bremen', 'lat' => 53.0793, 'lng' => 8.8017],
        ['name' => 'Werk Dresden', 'city' => 'Dresden', 'lat' => 51.0504, 'lng' => 13.7373],
        ['name' => 'Werk Hannover', 'city' => 'Hannover', 'lat' => 52.3759, 'lng' => 9.7320],
        ['name' => 'Logistikzentrum Nürnberg', 'city' => 'Nürnberg', 'lat' => 49.4521, 'lng' => 11.0767],
        ['name' => 'Niederlassung Würzburg', 'city' => 'Würzburg', 'lat' => 49.7913, 'lng' => 9.9534],
        ['name' => 'Standort Freiburg', 'city' => 'Freiburg', 'lat' => 47.9990, 'lng' => 7.8421],
        ['name' => 'Werk Augsburg', 'city' => 'Augsburg', 'lat' => 48.3705, 'lng' => 10.8978],
        ['name' => 'Werk Mannheim', 'city' => 'Mannheim', 'lat' => 49.4875, 'lng' => 8.4660],
        ['name' => 'Standort Karlsruhe', 'city' => 'Karlsruhe', 'lat' => 49.0069, 'lng' => 8.4037],
        ['name' => 'Büro Bonn', 'city' => 'Bonn', 'lat' => 50.7374, 'lng' => 7.0982],
    ];
@endphp

@if($isAuth)
<x-app-layout>
    <x-slot name="header">{{ __('Routen- & PDF-Demo') }}</x-slot>
    @include('demo.partials.routing-workspace', ['health' => $health, 'presets' => $presets, 'germanCities' => $germanCities, 'locale' => $locale])
</x-app-layout>
@else
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>COMPLYN — {{ __('Routen- & PDF-Demo') }}</title>
    <link rel="stylesheet" href="{{ asset('css/uikit.css') }}">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body>
    <div style="min-height:100vh;display:flex;flex-direction:column;background:var(--slate-100);">
        <header class="topbar">
            <div class="topbar-inner" style="max-width:1360px;margin:0 auto;width:100%;">
                <a href="{{ url('/') }}" style="display:flex;align-items:center;gap:10px;text-decoration:none;">
                    <span class="logo-mark">C</span>
                    <span style="font-weight:800;letter-spacing:.16em;font-size:13px;color:var(--slate-950);">COMPLYN</span>
                    <span class="pro-badge" style="color:var(--brand-700);background:#fef3c7;border-color:#f59e0b;">DEMO</span>
                </a>
                <div style="margin-left:auto;display:flex;align-items:center;gap:10px;">
                    <div style="display:inline-flex;border:1px solid var(--slate-200);border-radius:10px;overflow:hidden;background:#fff;">
                        <a href="{{ route('lang.switch', 'de') }}" style="padding:6px 10px;font-size:12px;font-weight:700;{{ $locale === 'de' ? 'background:#f59e0b;color:#020617;' : 'color:#64748b;' }}">DE</a>
                        <a href="{{ route('lang.switch', 'en') }}" style="padding:6px 10px;font-size:12px;font-weight:700;{{ $locale === 'en' ? 'background:#f59e0b;color:#020617;' : 'color:#64748b;' }}">EN</a>
                    </div>
                    <a href="{{ route('login') }}" class="btn btn-dark" style="padding:8px 14px;font-size:13px;">{{ __('Anmelden') }}</a>
                </div>
            </div>
        </header>
        <main class="content" style="max-width:1360px;">
            @include('demo.partials.routing-workspace', ['health' => $health, 'presets' => $presets, 'germanCities' => $germanCities, 'locale' => $locale])
        </main>
    </div>
</body>
</html>
@endif
