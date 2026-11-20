@extends('layouts.app', ['title' => $region->nom])

@section('content')
<div class="page-header">
  <a href="{{ route('carte') }}" class="muted"><i class="fa-solid fa-arrow-left"></i> {{ t('nav.map') }}</a>
  <h1><i class="fa-solid fa-location-dot"></i> {{ $region->nom }}</h1>
  <p class="subtitle">{{ $region->pays }}@if ($region->zone_climatique) · climat {{ mb_strtolower($region->zone_climatique) }}@endif</p>
</div>

@if ($meteo)
  <div class="meteo-card">
    <div class="temp">{{ round($meteo->temperature) }}°C</div>
    <div>
      <strong>{{ $meteo->conditions }}</strong>
      <div class="det">
        <span><i class="fa-solid fa-droplet"></i> {{ round($meteo->humidite) }} %</span>
        <span><i class="fa-solid fa-cloud-rain"></i> {{ $meteo->precipitation }} mm</span>
        <span><i class="fa-solid fa-wind"></i> {{ round($meteo->vitesse_vent) }} km/h</span>
      </div>
      <small class="muted">Relevé {{ $meteo->date_releve->diffForHumans() }} · {{ $meteo->source }}</small>
    </div>
  </div>
  @if ($alerte = app(\App\Services\MeteoService::class)->alertePour($meteo))
    <div class="info-block warning" style="margin-top:14px"><h3><i class="fa-solid fa-cloud-showers-heavy"></i> Alerte météo</h3><p>{{ $alerte }}</p></div>
  @endif
@else
  <p class="muted">Météo indisponible pour le moment.</p>
@endif

@if ($astuce)
  <a href="{{ route('articles.show', $astuce) }}" class="tip-card" style="text-decoration:none;margin-top:18px">
    <div class="ic"><i class="fa-solid fa-lightbulb"></i></div>
    <div class="ct"><h4>Astuce du jour — {{ $astuce->titre }}</h4><p>{{ $astuce->resume(200) }}</p></div>
  </a>
@endif

<div class="section-title"><h2><i class="fa-solid fa-calendar"></i> Saisons agricoles</h2></div>
<div class="grid-cards">
  @php($mois = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'])
  @foreach ($region->saisons as $s)
    <div class="tile" style="{{ $s->estEnCours() ? 'border-color:var(--leaf);box-shadow:0 0 0 2px var(--leaf-pale)' : '' }}">
      <h3>{{ $s->nom }} @if ($s->estEnCours())<span class="chip">En cours</span>@endif</h3>
      <p class="muted">{{ $mois[$s->mois_debut] }} → {{ $mois[$s->mois_fin] }}</p>
      <p style="font-size:13px">{{ $s->description }}</p>
    </div>
  @endforeach
</div>

<div class="section-title"><h2><i class="fa-solid fa-virus"></i> Maladies signalées</h2></div>
@if ($region->maladiesRegion->isEmpty())
  <p class="muted">Aucune maladie signalée dans cette région.</p>
@else
<div class="table-wrap"><table class="table-simple">
  <thead><tr><th>Maladie</th><th>Plante</th><th>Risque</th><th>Signalements</th><th>Dernier</th></tr></thead>
  <tbody>
  @foreach ($region->maladiesRegion->sortByDesc('nb_signalements') as $mr)
    <tr>
      <td><a href="{{ route('maladies.show', $mr->maladie) }}">{{ $mr->maladie->nom }}</a></td>
      <td>{{ $mr->maladie->plante->nom_commun }}</td>
      <td><span class="chip {{ $mr->niveau_risque->value === 'ELEVE' ? 'danger' : ($mr->niveau_risque->value === 'MOYEN' ? 'warn' : '') }}">{{ $mr->niveau_risque->libelle() }}</span></td>
      <td>{{ $mr->nb_signalements }}</td>
      <td>{{ $mr->dernier_signalement?->format('d/m/Y') ?? '—' }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

@if ($historique->count() > 1)
<div class="section-title"><h2><i class="fa-solid fa-chart-line"></i> Derniers relevés</h2></div>
<div class="table-wrap"><table class="table-simple">
  <thead><tr><th>Date</th><th>Temp.</th><th>Humidité</th><th>Pluie</th><th>Conditions</th></tr></thead>
  <tbody>
  @foreach ($historique as $h)
    <tr><td>{{ $h->date_releve->format('d/m H:i') }}</td><td>{{ round($h->temperature, 1) }}°C</td><td>{{ round($h->humidite) }} %</td><td>{{ $h->precipitation }} mm</td><td>{{ $h->conditions }}</td></tr>
  @endforeach
  </tbody>
</table></div>
@endif

@if ($articles->isNotEmpty())
<div class="section-title"><h2><i class="fa-solid fa-newspaper"></i> Conseils pour la région</h2></div>
<div class="grid-cards">
  @foreach ($articles as $a)<a href="{{ route('articles.show', $a) }}" class="tile"><h3>{{ $a->titre }}</h3><p class="muted">{{ $a->resume(120) }}</p></a>@endforeach
</div>
@endif
@endsection
