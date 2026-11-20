@extends('layouts.app', ['title' => t('nav.map')])

@section('content')
<div class="page-header">
  <h1><i class="fa-solid fa-map-location-dot"></i> Carte des risques du Cameroun</h1>
  <p class="subtitle">Maladies signalées par région, niveau de risque et météo locale.</p>
</div>

<div class="stats-row-pro" style="margin-bottom:24px">
  <div class="stat-pro leaf"><div class="ic"><i class="fa-solid fa-microscope"></i></div><div class="lbl">Diagnostics</div><div class="val">{{ number_format($stats['total'], 0, ',', ' ') }}</div></div>
  <div class="stat-pro danger"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="lbl">Cas sévères</div><div class="val">{{ $stats['severes'] }}</div></div>
  <div class="stat-pro gold"><div class="ic"><i class="fa-solid fa-location-dot"></i></div><div class="lbl">Régions touchées</div><div class="val">{{ $stats['regions_actives'] }}/{{ $regions->count() }}</div></div>
</div>

<div class="dash-grid">
  <div class="card" style="padding:0;overflow:hidden">
    <div class="card-header" style="padding:18px 24px;border-bottom:1px solid var(--border);margin-bottom:0">
      <h2><i class="fa-solid fa-globe"></i> Carte interactive</h2>
      <div style="display:flex;gap:12px;font-size:12px">
        <span><i class="fa-solid fa-circle" style="color:#e63946;font-size:8px"></i> Risque élevé</span>
        <span><i class="fa-solid fa-circle" style="color:#f4a261;font-size:8px"></i> Moyen</span>
        <span><i class="fa-solid fa-circle" style="color:#06d6a0;font-size:8px"></i> Faible</span>
      </div>
    </div>
    <div id="map" style="height:520px;width:100%"></div>
  </div>

  <div>
    <div class="card">
      <div class="card-header"><h2><i class="fa-solid fa-ranking-star"></i> Maladies les plus signalées</h2></div>
      @forelse ($topMaladies as $i => $tm)
        <a href="{{ route('maladies.show', $tm->maladie_id) }}" style="display:flex;gap:10px;align-items:center;padding:8px 0;border-bottom:1px solid var(--border);text-decoration:none;color:inherit">
          <strong style="color:var(--gold)">{{ $i + 1 }}</strong>
          <div style="flex:1"><div>{{ $tm->maladie->nom }}</div><small class="muted">{{ $tm->maladie->plante->nom_commun }}</small></div>
          <span class="chip">{{ $tm->total }}</span>
        </a>
      @empty
        <div class="empty-state"><i class="fa-solid fa-leaf"></i><p>Aucun signalement</p></div>
      @endforelse
    </div>
    <div class="card">
      <div class="card-header"><h2 style="font-size:15px"><i class="fa-solid fa-list"></i> Régions</h2></div>
      @foreach ($regions as $r)
        <a href="{{ route('regions.show', $r) }}" style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);text-decoration:none;color:inherit">
          <span>{{ $r->nom }}</span><span class="muted">{{ $r->diagnostics_count }} diag.</span>
        </a>
      @endforeach
    </div>
  </div>
</div>
@endsection

@push('scripts')
<link rel="stylesheet" href="{{ asset('vendor/leaflet/leaflet.css') }}">
<script src="{{ asset('vendor/leaflet/leaflet.js') }}"></script>
@php
  $niveaux = ['FAIBLE' => 1, 'MOYEN' => 2, 'ELEVE' => 3];
  $points = $regions->map(fn ($r) => [
    'nom' => $r->nom, 'lat' => $r->latitude, 'lng' => $r->longitude, 'url' => route('regions.show', $r),
    'total' => $r->diagnostics_count, 'severes' => $r->severes_count,
    'risque' => $r->maladiesRegion->max(fn ($m) => $niveaux[$m->niveau_risque->value]) ?? 0,
    'maladies' => $r->maladiesRegion->take(3)->map(fn ($m) => $m->maladie->nom.' ('.$m->nb_signalements.')')->values(),
  ])->values();
@endphp
<script>
(function () {
  const regions = @json($points);
  const map = L.map('map').setView([7.0, 12.0], 6);
  const fond = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap', maxZoom: 12 }).addTo(map);
  // Hors ligne : pas de fond de carte, mais les régions restent cliquables.
  fond.once('tileerror', () => {
    document.getElementById('map').style.background = '#e8f5e9';
    const note = L.control({ position: 'bottomleft' });
    note.onAdd = () => Object.assign(document.createElement('div'), {
      textContent: 'Fond de carte indisponible hors connexion — les cercles indiquent les régions.',
      style: 'background:#fff;padding:6px 10px;border-radius:8px;font-size:12px;box-shadow:0 2px 8px rgba(0,0,0,.15)',
    });
    note.addTo(map);
  });
  const couleurs = { 0: '#06d6a0', 1: '#06d6a0', 2: '#f4a261', 3: '#e63946' };
  const echapper = s => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  regions.forEach(r => {
    if (r.lat === null || r.lng === null) return;
    L.circleMarker([r.lat, r.lng], {
      radius: Math.min(12 + r.total * 3, 40), fillColor: couleurs[r.risque], color: '#fff', weight: 2, fillOpacity: .7,
    }).addTo(map).bindPopup(
      `<strong>${echapper(r.nom)}</strong><br>${r.total} diagnostic(s), ${r.severes} sévère(s)` +
      (r.maladies.length ? `<br><small>${r.maladies.map(echapper).join('<br>')}</small>` : '') +
      `<br><a href="${r.url}">Météo et détails →</a>`);
  });
})();
</script>
@endpush
