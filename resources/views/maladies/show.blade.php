@extends('layouts.public', ['title' => $maladie->nom])

@section('nude', true)
@section('content')
<section class="page-hero" style="padding:50px 0">
  <div class="container">
    <div class="breadcrumb"><a href="{{ route('maladies.index') }}" style="color:#fff"><i class="fa-solid fa-arrow-left"></i> Retour au catalogue</a></div>
    <h1>{{ $maladie->nom }}</h1>
    <p class="lead" style="font-style:italic;font-size:16px">{{ $maladie->nom_scientifique }}</p>
  </div>
</section>
<section class="section" style="background:#fff">
  <div class="container">

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;margin-bottom:24px">
  <div class="card" style="margin:0;padding:18px;text-align:center">
    <div style="width:50px;height:50px;border-radius:12px;background:{{ $maladie->plante->couleur ?? '#52b788' }};color:#fff;display:inline-flex;align-items:center;justify-content:center;font-size:22px;margin-bottom:10px">
      <i class="fa-solid {{ $maladie->plante->icone ?? 'fa-seedling' }}"></i>
    </div>
    <div class="muted" style="text-transform:uppercase;letter-spacing:1px;font-size:11px">Plante</div>
    <strong style="color:var(--leaf-dark)">{{ $maladie->plante->nom_commun }}</strong>
  </div>
  <div class="card" style="margin:0;padding:18px;text-align:center">
    <div class="icon-circle icon-info" style="margin:0 auto 10px"><i class="fa-solid fa-microscope"></i></div>
    <div class="muted" style="text-transform:uppercase;letter-spacing:1px;font-size:11px">Type</div>
    <strong style="color:var(--leaf-dark)">{{ ucfirst($maladie->type_pathologie ?? '—') }}</strong>
  </div>
  <div class="card" style="margin:0;padding:18px;text-align:center">
    <div class="icon-circle icon-{{ classe_gravite($maladie->gravite) }}" style="margin:0 auto 10px"><i class="fa-solid fa-triangle-exclamation"></i></div>
    <div class="muted" style="text-transform:uppercase;letter-spacing:1px;font-size:11px">Gravité typique</div>
    <strong style="color:var(--leaf-dark)">{{ ucfirst($maladie->gravite) }}</strong>
  </div>
</div>

<div class="info-block">
  <h3><i class="fa-solid fa-eye"></i> Description et symptômes</h3>
  <p>{!! nl2br(e($maladie->description)) !!}</p>
  @if ($maladie->symptomes->isNotEmpty())
    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:10px">
      @foreach ($maladie->symptomes as $s)<span class="chip">{{ $s->nom }}</span>@endforeach
    </div>
  @endif
</div>

@if ($maladie->conditions_favorables)
<div class="info-block warning">
  <h3><i class="fa-solid fa-cloud-rain"></i> Conditions favorables</h3>
  <p>{!! nl2br(e($maladie->conditions_favorables)) !!}</p>
</div>
@endif

@foreach ($maladie->traitements as $t)
  @php($chimique = str_contains($t->nom, 'chimique'))
<div class="info-block {{ $chimique ? 'danger' : 'success' }}">
  <h3><i class="fa-solid {{ $chimique ? 'fa-flask-vial' : 'fa-seedling' }}"></i> {{ $t->nom }}</h3>
  <p>{!! nl2br(e($t->description)) !!}</p>
  <p class="muted">Mode : {{ $t->mode_application ?? '—' }} · Dosage : {{ $t->dosage ?? '—' }} · Tous les {{ $t->frequence_jours }} j pendant {{ $t->duree_jours }} j</p>
</div>
@endforeach

@if ($maladie->prevention)
<div class="info-block">
  <h3><i class="fa-solid fa-shield-halved"></i> Prévention</h3>
  <p>{!! nl2br(e($maladie->prevention)) !!}</p>
</div>
@endif

@if ($maladie->regions->isNotEmpty())
<div class="section-title"><h2><i class="fa-solid fa-map-location-dot"></i> Régions où elle a été signalée</h2></div>
<div class="table-wrap"><table class="table-simple">
  <thead><tr><th>Région</th><th>Risque</th><th>Signalements</th><th>Dernier</th><th>Période à risque</th></tr></thead>
  <tbody>
  @foreach ($maladie->regions->sortByDesc('nb_signalements') as $mr)
    <tr>
      <td><a href="{{ route('regions.show', $mr->region) }}">{{ $mr->region->nom }}</a></td>
      <td><span class="chip {{ $mr->niveau_risque->value === 'ELEVE' ? 'danger' : ($mr->niveau_risque->value === 'MOYEN' ? 'warn' : '') }}">{{ $mr->niveau_risque->libelle() }}</span></td>
      <td>{{ $mr->nb_signalements }}</td>
      <td>{{ $mr->dernier_signalement?->format('d/m/Y') ?? '—' }}</td>
      <td>{{ $mr->periodeARisque?->nom ?? '—' }}</td>
    </tr>
  @endforeach
  </tbody>
</table></div>
@endif

<div class="actions-row">
  <a href="{{ route('diagnostic.create') }}" class="btn btn-primary"><i class="fa-solid fa-camera"></i> Diagnostiquer une plante</a>
  <a href="{{ route('maladies.index') }}" class="btn btn-secondary"><i class="fa-solid fa-arrow-left"></i> Catalogue</a>
</div>
  </div>
</section>
@endsection
