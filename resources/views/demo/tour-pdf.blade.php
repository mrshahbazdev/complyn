<!DOCTYPE html>
<html lang="{{ $locale ?? 'de' }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            color: #0f172a;
            background: #ffffff;
            font-size: 12px;
            line-height: 1.5;
        }
        .header {
            background: #020617;
            color: #ffffff;
            padding: 22px 26px;
            border-bottom: 4px solid #f59e0b;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .logo {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            background: #f59e0b;
            color: #020617;
            font-weight: 800;
            font-size: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-name {
            font-weight: 800;
            letter-spacing: 0.16em;
            font-size: 13px;
        }
        .meta {
            text-align: right;
            font-size: 11px;
            color: #cbd5e1;
        }
        .body {
            padding: 24px 26px;
        }
        h1 {
            font-size: 20px;
            font-weight: 800;
            color: #020617;
            margin-bottom: 4px;
        }
        .subtitle {
            color: #64748b;
            font-size: 12px;
            margin-bottom: 18px;
        }
        .metrics {
            display: table;
            width: 100%;
            border-collapse: separate;
            border-spacing: 10px 0;
            margin: 0 -10px 22px -10px;
        }
        .metric {
            display: table-cell;
            width: 25%;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-top: 3px solid #f59e0b;
            border-radius: 8px;
            padding: 12px 14px;
        }
        .metric-lbl {
            font-size: 10px;
            color: #64748b;
            font-weight: 600;
            margin-bottom: 4px;
        }
        .metric-val {
            font-size: 18px;
            font-weight: 800;
            color: #020617;
            font-variant-numeric: tabular-nums;
        }
        table.itinerary {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }
        table.itinerary th {
            background: #0f172a;
            color: #ffffff;
            text-align: left;
            padding: 9px 10px;
            font-size: 11px;
            font-weight: 700;
        }
        table.itinerary td {
            padding: 9px 10px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: top;
            font-variant-numeric: tabular-nums;
        }
        table.itinerary tr:nth-child(even) td {
            background: #f8fafc;
        }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: 700;
        }
        .badge-depot {
            background: #0f172a;
            color: #ffffff;
        }
        .badge-stop {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #f59e0b;
        }
        .signoff {
            margin-top: 28px;
            display: table;
            width: 100%;
        }
        .sign-col {
            display: table-cell;
            width: 50%;
            padding-right: 24px;
        }
        .sign-line {
            border-top: 1px solid #94a3b8;
            padding-top: 6px;
            margin-top: 34px;
            font-size: 11px;
            color: #64748b;
        }
        .footer {
            margin-top: 24px;
            padding-top: 10px;
            border-top: 1px solid #e2e8f0;
            font-size: 10px;
            color: #64748b;
            display: flex;
            justify-content: space-between;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">
            <div class="logo">C</div>
            <div>
                <div class="brand-name">COMPLYN</div>
                <div style="font-size:11px;color:#94a3b8;">{{ $companyName }}</div>
            </div>
        </div>
        <div class="meta">
            <div>{{ __('Erstellt am') }}: {{ $generatedAt }}</div>
            <div>OSRM + VROOM + Gotenberg 8</div>
        </div>
    </div>

    <div class="body">
        <h1>{{ $title }}</h1>
        <div class="subtitle">{{ __('Optimierte Compliance-Prüfroute für Standorte in Deutschland') }}</div>

        @php
            $driveMin = (int) ($summary['drive_minutes'] ?? 0);
            $serviceMin = (int) ($summary['service_minutes'] ?? 0);
            $fmt = fn (int $m) => intdiv($m, 60).'h '.($m % 60).'m';
        @endphp

        <div class="metrics">
            <div class="metric">
                <div class="metric-lbl">{{ __('Gesamtstrecke') }}</div>
                <div class="metric-val">{{ number_format((float) ($summary['total_distance_km'] ?? 0), 1, ',', '.') }} km</div>
            </div>
            <div class="metric">
                <div class="metric-lbl">{{ __('Fahrzeit') }}</div>
                <div class="metric-val">{{ $fmt($driveMin) }}</div>
            </div>
            <div class="metric">
                <div class="metric-lbl">{{ __('Audit-Zeit vor Ort') }}</div>
                <div class="metric-val">{{ $fmt($serviceMin) }}</div>
            </div>
            <div class="metric">
                <div class="metric-lbl">{{ __('Standorte') }}</div>
                <div class="metric-val">{{ (int) ($summary['stops_count'] ?? 0) }}</div>
            </div>
        </div>

        <table class="itinerary">
            <thead>
                <tr>
                    <th style="width:42px;">#</th>
                    <th>{{ __('Standort') }}</th>
                    <th>{{ __('Prüfart') }}</th>
                    <th style="width:80px;">{{ __('Strecke') }}</th>
                    <th style="width:76px;">{{ __('Fahrt') }}</th>
                    <th style="width:76px;">{{ __('Vor Ort') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($steps as $i => $step)
                    @php
                        $isDepot = in_array($step['type'] ?? '', ['start', 'end'], true);
                        $svcMin = (int) round(((int) ($step['service_seconds'] ?? 0)) / 60);
                    @endphp
                    <tr>
                        <td>
                            <span class="badge {{ $isDepot ? 'badge-depot' : 'badge-stop' }}">
                                {{ $isDepot ? (($step['type'] ?? '') === 'start' ? 'S' : 'E') : $i }}
                            </span>
                        </td>
                        <td>
                            <strong>{{ $step['name'] ?? '' }}</strong>
                            @if(!empty($step['city']))
                                <div style="font-size:10px;color:#64748b;">{{ $step['city'] }}</div>
                            @endif
                        </td>
                        <td>{{ $step['audit_type'] ?? '' }}</td>
                        <td>{{ number_format((float) ($step['leg_distance_km'] ?? 0), 1, ',', '.') }} km</td>
                        <td>{{ (int) ($step['leg_duration_min'] ?? 0) }} min</td>
                        <td>{{ $svcMin > 0 ? $svcMin.' min' : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="signoff">
            <div class="sign-col">
                <div class="sign-line">{{ __('Datum / Unterschrift Auditor') }}</div>
            </div>
            <div class="sign-col" style="padding-right:0;">
                <div class="sign-line">{{ __('Freigabe Compliance-Leitung') }}</div>
            </div>
        </div>

        <div class="footer">
            <span>COMPLYN — {{ $companyName }}</span>
            <span>{{ __('Generiert mit Gotenberg 8 PDF Engine') }}</span>
        </div>
    </div>
</body>
</html>
