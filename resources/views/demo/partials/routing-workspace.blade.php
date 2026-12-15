<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

<style>
  .rd-head { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 16px; }
  .rd-head h1 { font-size: 26px; font-weight: 800; letter-spacing: -.02em; color: var(--slate-950); line-height: 1.2; }
  .rd-head p { font-size: 14px; color: var(--slate-500); margin-top: 4px; max-width: 64ch; }
  .rd-pills { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
  .rd-pill { display: inline-flex; align-items: center; gap: 7px; padding: 6px 11px; border-radius: 999px; font-size: 12px; font-weight: 700; border: 1px solid var(--slate-200); background: #fff; color: var(--slate-800); font-variant-numeric: tabular-nums; }
  .rd-dot { width: 8px; height: 8px; border-radius: 999px; flex-shrink: 0; }
  .rd-dot.up { background: #16a34a; }
  .rd-dot.down { background: #dc2626; }
  .rd-grid { display: grid; grid-template-columns: 360px minmax(0, 1fr); gap: 20px; align-items: start; }
  @media (max-width: 1024px) { .rd-grid { grid-template-columns: 1fr; } }
  .rd-card { background: #fff; border: 1px solid var(--slate-200); border-radius: 16px; padding: 18px; }
  .rd-card-title { font-size: 14px; font-weight: 800; color: var(--slate-950); margin-bottom: 12px; display: flex; align-items: center; justify-content: space-between; gap: 8px; }
  .rd-presets { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
  .rd-preset { padding: 6px 11px; border-radius: 10px; font-size: 12px; font-weight: 700; border: 1px solid var(--slate-200); background: var(--slate-50); color: var(--slate-700); transition: background .15s, border-color .15s; }
  .rd-preset:hover { border-color: var(--slate-400); color: var(--slate-950); }
  .rd-preset.active { background: var(--slate-950); color: #fff; border-color: var(--slate-950); }
  .rd-depot { padding: 12px; border-radius: 12px; background: var(--slate-50); border: 1px solid var(--slate-200); margin-bottom: 14px; }
  .rd-depot-lbl { font-size: 11px; font-weight: 700; color: var(--slate-500); margin-bottom: 4px; }
  .rd-depot-name { font-size: 14px; font-weight: 700; color: var(--slate-950); }
  .rd-depot-sub { font-size: 12px; color: var(--slate-500); font-variant-numeric: tabular-nums; }
  .rd-stops { display: flex; flex-direction: column; gap: 8px; margin-bottom: 14px; max-height: 300px; overflow-y: auto; }
  .rd-stop { display: flex; align-items: flex-start; gap: 10px; padding: 10px 12px; border: 1px solid var(--slate-200); border-radius: 12px; background: #fff; }
  .rd-stop-num { width: 24px; height: 24px; border-radius: 8px; background: var(--brand-500); color: var(--slate-950); font-size: 12px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; font-variant-numeric: tabular-nums; }
  .rd-stop-info { flex: 1; min-width: 0; }
  .rd-stop-name { font-size: 13px; font-weight: 700; color: var(--slate-950); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
  .rd-stop-meta { font-size: 11.5px; color: var(--slate-500); margin-top: 2px; }
  .rd-del { border: 0; background: transparent; color: var(--slate-400); font-size: 16px; line-height: 1; padding: 2px 6px; border-radius: 6px; }
  .rd-del:hover { background: #fee2e2; color: #b91c1c; }
  .rd-add-row { display: flex; gap: 8px; margin-bottom: 14px; }
  .rd-select { flex: 1; min-width: 0; padding: 9px 10px; border: 1px solid var(--slate-200); border-radius: 10px; font-size: 13px; background: #fff; color: var(--slate-900); }
  .rd-check { display: flex; align-items: center; gap: 8px; font-size: 13px; color: var(--slate-700); margin-bottom: 14px; cursor: pointer; }
  .rd-actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .rd-actions .btn { flex: 1; justify-content: center; font-size: 13px; padding: 10px 14px; }
  .rd-map-wrap { background: #fff; border: 1px solid var(--slate-200); border-radius: 16px; overflow: hidden; }
  #complynRouteMap { height: 460px; width: 100%; background: var(--slate-100); z-index: 1; }
  .rd-metrics { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); border-top: 1px solid var(--slate-200); background: var(--slate-50); }
  @media (max-width: 640px) { .rd-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
  .rd-metric { padding: 14px 16px; border-right: 1px solid var(--slate-200); }
  .rd-metric:last-child { border-right: 0; }
  .rd-metric-lbl { font-size: 12px; color: var(--slate-500); font-weight: 600; }
  .rd-metric-val { font-size: 20px; font-weight: 800; color: var(--slate-950); margin-top: 2px; font-variant-numeric: tabular-nums; }
  .rd-table-wrap { overflow-x: auto; }
  .rd-table { width: 100%; border-collapse: collapse; font-size: 13px; }
  .rd-table th { text-align: left; font-size: 12px; font-weight: 700; color: var(--slate-500); padding: 10px 12px; border-bottom: 1px solid var(--slate-200); }
  .rd-table td { padding: 11px 12px; border-bottom: 1px solid var(--slate-100); color: var(--slate-800); font-variant-numeric: tabular-nums; }
  .rd-table tr:last-child td { border-bottom: 0; }
  .rd-seq { display: inline-flex; align-items: center; justify-content: center; width: 24px; height: 24px; border-radius: 999px; font-size: 11px; font-weight: 800; }
  .rd-seq.depot { background: var(--slate-950); color: #fff; }
  .rd-seq.job { background: var(--brand-500); color: var(--slate-950); }
  .rd-alert { padding: 12px 14px; border-radius: 12px; font-size: 13px; font-weight: 600; background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
  .rd-pin { display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 999px; font-weight: 800; font-size: 12px; border: 2px solid #fff; box-shadow: 0 2px 6px rgba(2,6,23,.35); }
  .rd-pin.depot { background: #020617; color: #fff; }
  .rd-pin.job { background: #f59e0b; color: #020617; }
</style>

<div class="stack" x-data="complynRoutingDemo()" x-init="init()">
    <div class="rd-head">
        <div>
            <h1>{{ __('Compliance-Tourenplaner & PDF-Engine') }}</h1>
            <p>{{ __('Live-Anbindung an OSRM (Deutschland-Karte), VROOM (Routenoptimierung) und Gotenberg 8 (Audit-Protokoll als PDF).') }}</p>
        </div>
        <div class="rd-pills">
            <span class="rd-pill">
                <span class="rd-dot" :class="health.osrm?.up ? 'up' : 'down'"></span>
                OSRM <span style="color:var(--slate-400);" x-text="health.osrm?.up ? (health.osrm.latency_ms + ' ms') : 'OFF'"></span>
            </span>
            <span class="rd-pill">
                <span class="rd-dot" :class="health.vroom?.up ? 'up' : 'down'"></span>
                VROOM <span style="color:var(--slate-400);" x-text="health.vroom?.up ? (health.vroom.latency_ms + ' ms') : 'OFF'"></span>
            </span>
            <span class="rd-pill">
                <span class="rd-dot" :class="health.gotenberg?.up ? 'up' : 'down'"></span>
                Gotenberg <span style="color:var(--slate-400);" x-text="health.gotenberg?.up ? (health.gotenberg.latency_ms + ' ms') : 'OFF'"></span>
            </span>
            <button type="button" class="btn btn-outline" style="padding:6px 12px;font-size:12px;" @click="refreshHealth()" :disabled="checkingHealth">
                <span x-text="checkingHealth ? '...' : '{{ __('Status prüfen') }}'"></span>
            </button>
        </div>
    </div>

    <template x-if="error">
        <div class="rd-alert" x-text="error"></div>
    </template>

    <div class="rd-grid">
        <div class="rd-card">
            <div class="rd-card-title">
                <span>{{ __('Tour-Konfiguration') }}</span>
                <span style="font-size:12px;font-weight:600;color:var(--slate-500);" x-text="stops.length + ' {{ __('Standorte') }}'"></span>
            </div>

            <div class="rd-presets">
                <template x-for="(p, key) in presets" :key="key">
                    <button type="button" class="rd-preset" :class="{ active: activePreset === key }" @click="loadPreset(key)" x-text="locale === 'en' ? p.label_en : p.label_de"></button>
                </template>
            </div>

            <div class="rd-depot">
                <div class="rd-depot-lbl">{{ __('Start-Standort (Depot)') }}</div>
                <div class="rd-depot-name" x-text="depot.name"></div>
                <div class="rd-depot-sub" x-text="depot.city + ' · ' + depot.lat.toFixed(4) + ', ' + depot.lng.toFixed(4)"></div>
            </div>

            <div class="rd-stops">
                <template x-for="(stop, idx) in stops" :key="idx">
                    <div class="rd-stop">
                        <div class="rd-stop-num" x-text="idx + 1"></div>
                        <div class="rd-stop-info">
                            <div class="rd-stop-name" x-text="stop.name"></div>
                            <div class="rd-stop-meta" x-text="stop.city + ' · ' + stop.audit_type + ' · ' + stop.service_minutes + ' min'"></div>
                        </div>
                        <button type="button" class="rd-del" @click="removeStop(idx)" :disabled="stops.length <= 1" title="{{ __('Entfernen') }}">&times;</button>
                    </div>
                </template>
            </div>

            <div class="rd-add-row">
                <select class="rd-select" x-model="selectedCityIdx">
                    <option value="">{{ __('Standort hinzufügen…') }}</option>
                    <template x-for="(c, i) in cities" :key="i">
                        <option :value="i" x-text="c.city + ' — ' + c.name"></option>
                    </template>
                </select>
                <button type="button" class="btn btn-outline" style="padding:8px 12px;font-size:13px;" @click="addSelectedCity()">+</button>
            </div>

            <label class="rd-check">
                <input type="checkbox" x-model="roundTrip" @change="dirty = true">
                <span>{{ __('Rückfahrt zum Start-Standort einplanen') }}</span>
            </label>

            <div class="rd-actions">
                <button type="button" class="btn btn-brand" @click="optimize()" :disabled="loading">
                    <span x-text="loading ? '{{ __('Optimiere…') }}' : '{{ __('Tour optimieren') }}'"></span>
                </button>
                <button type="button" class="btn btn-dark" @click="exportPdf()" :disabled="exporting || !result || dirty">
                    <span x-text="exporting ? '{{ __('Erstelle PDF…') }}' : '{{ __('PDF exportieren') }}'"></span>
                </button>
            </div>
        </div>

        <div class="stack" style="gap:16px;">
            <div class="rd-map-wrap">
                <div id="complynRouteMap"></div>
                <div class="rd-metrics">
                    <div class="rd-metric">
                        <div class="rd-metric-lbl">{{ __('Gesamtstrecke') }}</div>
                        <div class="rd-metric-val" x-text="result ? (result.summary.total_distance_km.toLocaleString('de-DE', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' km') : '—'"></div>
                    </div>
                    <div class="rd-metric">
                        <div class="rd-metric-lbl">{{ __('Fahrzeit') }}</div>
                        <div class="rd-metric-val" x-text="result ? formatMinutes(result.summary.drive_minutes) : '—'"></div>
                    </div>
                    <div class="rd-metric">
                        <div class="rd-metric-lbl">{{ __('Audit-Zeit vor Ort') }}</div>
                        <div class="rd-metric-val" x-text="result ? formatMinutes(result.summary.service_minutes) : '—'"></div>
                    </div>
                    <div class="rd-metric">
                        <div class="rd-metric-lbl">{{ __('Rechenzeit') }}</div>
                        <div class="rd-metric-val" x-text="result ? (result.summary.compute_ms + ' ms') : '—'"></div>
                    </div>
                </div>
            </div>

            <div class="rd-card">
                <div class="rd-card-title">
                    <span>{{ __('Optimierte Reihenfolge') }}</span>
                    <span style="font-size:12px;font-weight:600;color:var(--slate-500);" x-show="result" x-text="result ? ('VROOM + OSRM · ' + result.steps.length + ' {{ __('Etappen') }}') : ''"></span>
                </div>
                <div class="rd-table-wrap">
                    <table class="rd-table">
                        <thead>
                            <tr>
                                <th style="width:48px;">#</th>
                                <th>{{ __('Standort') }}</th>
                                <th>{{ __('Prüfart') }}</th>
                                <th>{{ __('Etappe') }}</th>
                                <th>{{ __('Fahrt') }}</th>
                                <th>{{ __('Vor Ort') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template x-if="!result">
                                <tr>
                                    <td colspan="6" style="text-align:center;color:var(--slate-400);padding:20px;">{{ __('Route wird berechnet…') }}</td>
                                </tr>
                            </template>
                            <template x-for="(step, i) in (result ? result.steps : [])" :key="i">
                                <tr>
                                    <td>
                                        <span class="rd-seq" :class="(step.type === 'start' || step.type === 'end') ? 'depot' : 'job'"
                                              x-text="step.type === 'start' ? 'S' : (step.type === 'end' ? 'E' : i)"></span>
                                    </td>
                                    <td>
                                        <div style="font-weight:700;color:var(--slate-950);" x-text="step.name"></div>
                                        <div style="font-size:11.5px;color:var(--slate-500);" x-text="step.city"></div>
                                    </td>
                                    <td x-text="step.audit_type"></td>
                                    <td x-text="i === 0 ? '—' : ((step.leg_distance_km ?? 0).toLocaleString('de-DE', {minimumFractionDigits: 1, maximumFractionDigits: 1}) + ' km')"></td>
                                    <td x-text="i === 0 ? '—' : ((step.leg_duration_min ?? 0) + ' min')"></td>
                                    <td x-text="step.service_seconds ? (Math.round(step.service_seconds / 60) + ' min') : '—'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function complynRoutingDemo() {
    const presets = @json($presets);
    const cities = @json($germanCities);
    const initialHealth = @json($health);
    const locale = @json($locale);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    return {
        locale,
        presets,
        cities,
        health: initialHealth,
        checkingHealth: false,
        activePreset: 'south',
        depot: JSON.parse(JSON.stringify(presets.south.depot)),
        stops: JSON.parse(JSON.stringify(presets.south.stops)),
        selectedCityIdx: '',
        roundTrip: true,
        dirty: false,
        loading: false,
        exporting: false,
        error: '',
        result: null,
        map: null,
        routeLayer: null,
        markersLayer: null,

        init() {
            this.$nextTick(() => {
                this.initMap();
                this.optimize();
            });
        },

        initMap() {
            if (this.map || typeof L === 'undefined') return;
            this.map = L.map('complynRouteMap', { scrollWheelZoom: true }).setView([50.8, 10.2], 6);
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19,
            }).addTo(this.map);
            this.routeLayer = L.layerGroup().addTo(this.map);
            this.markersLayer = L.layerGroup().addTo(this.map);
        },

        loadPreset(key) {
            if (!this.presets[key]) return;
            this.activePreset = key;
            this.depot = JSON.parse(JSON.stringify(this.presets[key].depot));
            this.stops = JSON.parse(JSON.stringify(this.presets[key].stops));
            this.optimize();
        },

        addSelectedCity() {
            if (this.selectedCityIdx === '') return;
            const c = this.cities[Number(this.selectedCityIdx)];
            if (!c) return;
            this.stops.push({
                name: c.name,
                city: c.city,
                audit_type: 'Compliance-Prüfung',
                lat: c.lat,
                lng: c.lng,
                service_minutes: 45,
            });
            this.selectedCityIdx = '';
            this.dirty = true;
        },

        removeStop(idx) {
            if (this.stops.length <= 1) return;
            this.stops.splice(idx, 1);
            this.dirty = true;
        },

        formatMinutes(mins) {
            const m = Number(mins || 0);
            const h = Math.floor(m / 60);
            const r = m % 60;
            return h > 0 ? `${h}h ${r}m` : `${r} min`;
        },

        async refreshHealth() {
            this.checkingHealth = true;
            try {
                const res = await fetch('/demo/health', { headers: { Accept: 'application/json' } });
                if (res.ok) this.health = await res.json();
            } finally {
                this.checkingHealth = false;
            }
        },

        async optimize() {
            this.loading = true;
            this.error = '';
            try {
                const res = await fetch('/demo/optimize', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        depot: this.depot,
                        stops: this.stops,
                        round_trip: this.roundTrip,
                    }),
                });
                const json = await res.json();
                if (!res.ok) {
                    this.error = json.error || json.message || 'Optimization failed';
                    return;
                }
                this.result = json;
                this.dirty = false;
                this.renderMap();
            } catch (e) {
                this.error = e.message || 'Network error';
            } finally {
                this.loading = false;
            }
        },

        renderMap() {
            if (!this.map || !this.result) return;
            this.routeLayer.clearLayers();
            this.markersLayer.clearLayers();

            const bounds = [];
            if (this.result.geometry && this.result.geometry.coordinates) {
                const geo = L.geoJSON(this.result.geometry, {
                    style: { color: '#0f172a', weight: 4, opacity: 0.9 },
                }).addTo(this.routeLayer);
                bounds.push(geo.getBounds());
            }

            this.result.steps.forEach((step, idx) => {
                if (step.type === 'end') return;
                const isDepot = step.type === 'start';
                const label = isDepot ? 'S' : String(idx);
                const icon = L.divIcon({
                    className: '',
                    html: `<div class="rd-pin ${isDepot ? 'depot' : 'job'}">${label}</div>`,
                    iconSize: [28, 28],
                    iconAnchor: [14, 14],
                });
                L.marker([step.lat, step.lng], { icon })
                    .bindPopup(`<strong>${step.name}</strong><br>${step.city || ''}<br>${step.audit_type || ''}`)
                    .addTo(this.markersLayer);
                bounds.push(L.latLngBounds([[step.lat, step.lng], [step.lat, step.lng]]));
            });

            if (bounds.length) {
                let merged = bounds[0];
                for (let i = 1; i < bounds.length; i++) merged.extend(bounds[i]);
                this.map.fitBounds(merged, { padding: [36, 36] });
            }
        },

        async exportPdf() {
            if (!this.result) return;
            this.exporting = true;
            this.error = '';
            try {
                const p = this.presets[this.activePreset];
                const title = p ? (this.locale === 'en' ? p.label_en : p.label_de) : 'COMPLYN Audit Tour';
                const res = await fetch('/demo/pdf', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({
                        title,
                        summary: this.result.summary,
                        steps: this.result.steps,
                    }),
                });
                if (!res.ok) {
                    this.error = 'PDF export failed (HTTP ' + res.status + ')';
                    return;
                }
                const blob = await res.blob();
                const url = URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = 'complyn-audit-tour.pdf';
                document.body.appendChild(a);
                a.click();
                a.remove();
                setTimeout(() => URL.revokeObjectURL(url), 5000);
            } catch (e) {
                this.error = e.message || 'PDF export failed';
            } finally {
                this.exporting = false;
            }
        },
    };
}
</script>
