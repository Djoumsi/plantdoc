@extends('layouts.admin', ['title' => 'Tableau de bord'])

@section('content')
<div class="stats-row-pro">
  <div class="stat-pro leaf"><div class="ic"><i class="fa-solid fa-microscope"></i></div><div class="lbl">Diagnostics</div><div class="val">{{ $stats['total'] }}</div><div class="delta">{{ $stats['aujourdhui'] }} aujourd'hui</div></div>
  <div class="stat-pro gold"><div class="ic"><i class="fa-solid fa-user-clock"></i></div><div class="lbl">À valider</div><div class="val">{{ $stats['a_valider'] }}</div><div class="delta"><a href="{{ route('admin.diagnostics', ['statut' => 'a_verifier']) }}">Ouvrir la file</a></div></div>
  <div class="stat-pro danger"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="lbl">Cas sévères</div><div class="val">{{ $stats['severes'] }}</div><div class="delta">Confiance moyenne {{ $stats['precision'] }} %</div></div>
  <div class="stat-pro success"><div class="ic"><i class="fa-solid fa-users"></i></div><div class="lbl">Comptes</div><div class="val">{{ $stats['comptes'] }}</div><div class="delta">+ {{ $stats['visiteurs'] }} visiteur(s) sans compte</div></div>
</div>

<div class="card">
  <div class="card-header"><h2><i class="fa-solid fa-chart-line"></i> Diagnostics des 30 derniers jours</h2>
    <a href="{{ route('admin.export') }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-file-csv"></i> Export CSV</a></div>
  <div style="padding:10px 4px"><canvas id="chartParJour" height="90" aria-label="Diagnostics par jour"></canvas></div>
</div>

<div class="dash-grid">
  <div class="card">
    <div class="card-header"><h2><i class="fa-solid fa-clock-rotate-left"></i> Derniers diagnostics</h2></div>
    <div class="table-wrap"><table class="table-simple">
      <thead><tr><th>#</th><th>Date</th><th>Utilisateur</th><th>Résultat</th><th>Conf.</th><th>Statut</th></tr></thead>
      <tbody>
      @foreach ($recents as $d)
        <tr>
          <td><a href="{{ route('diagnostic.show', $d) }}">{{ $d->id }}</a></td>
          <td>{{ $d->date_diagnostic->format('d/m H:i') }}</td>
          <td>{{ $d->utilisateur->nomAffiche() }}</td>
          <td>{{ $d->resultat }}</td>
          <td>{{ (int) $d->taux_confiance }} %</td>
          <td><span class="tag tag-{{ $d->statut_validation }}">{{ str_replace('_', ' ', $d->statut_validation) }}</span></td>
        </tr>
      @endforeach
      </tbody>
    </table></div>
  </div>
  <div>
    <div class="card">
      <div class="card-header"><h2><i class="fa-solid fa-ranking-star"></i> Top maladies</h2></div>
      @forelse ($topMaladies as $tm)
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border)"><span>{{ $tm->maladie->nom }}</span><strong>{{ $tm->total }}</strong></div>
      @empty
        <p class="muted">Aucun signalement.</p>
      @endforelse
    </div>
    <div class="card">
      <div class="card-header"><h2><i class="fa-solid fa-map"></i> Par région</h2></div>
      @foreach ($parRegion as $r)
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border)"><span>{{ $r->nom }}</span><strong>{{ $r->diagnostics_count }}</strong></div>
      @endforeach
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  const donnees = @json($parJour);
  const ctx = document.getElementById('chartParJour');
  if (!ctx || !window.Chart) return;
  new Chart(ctx, {
    type: 'line',
    data: { labels: donnees.map(d => d.jour.slice(5)), datasets: [{ label: 'Diagnostics', data: donnees.map(d => d.total),
      borderColor: '#2d6a4f', backgroundColor: 'rgba(82,183,136,.15)', fill: true, tension: .3 }] },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } },
  });
})();
</script>
@endpush
