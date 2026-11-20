@extends('layouts.app', ['title' => t('nav.dashboard')])

@section('content')
@php
  $heure = (int) now()->format('H');
  $salutation = $heure < 12 ? 'Bonjour' : ($heure < 18 ? 'Bon après-midi' : 'Bonsoir');
  $saison = $region?->saisonEnCours();
@endphp

<section class="welcome-hero">
  <div class="greet-row">
    <div class="greet">
      <h1>{{ $salutation }}{{ $moi && ! $moi->estInvite() ? ', '.$moi->nom : '' }}</h1>
      <p>Prêt à protéger vos cultures aujourd'hui ? Diagnostiquez une plante malade en quelques secondes.</p>
    </div>
    <a href="{{ route('diagnostic.create') }}" class="quick-action"><i class="fa-solid fa-camera"></i> Nouveau diagnostic</a>
  </div>
  <div class="meta-row">
    <div class="mi"><i class="fa-solid fa-location-dot"></i>
      @if ($region)
        <a href="{{ route('regions.show', $region) }}" style="color:inherit">{{ $region->nom }}</a>
      @else
        <form method="get" class="inline-form">
          <select name="region" onchange="this.form.submit()" aria-label="Choisir ma région" style="background:transparent;border:none;color:inherit;font:inherit">
            <option value="">Choisir ma région</option>
            @foreach ($regions as $r)<option value="{{ $r->id }}">{{ $r->nom }}</option>@endforeach
          </select>
        </form>
      @endif
    </div>
    <div class="mi"><i class="fa-regular fa-calendar"></i> {{ now()->translatedFormat('l j F Y') }}</div>
    @if ($saison)<div class="mi"><i class="fa-solid fa-cloud-sun"></i> {{ $saison->nom }}</div>@endif
    @if ($meteo)<div class="mi"><i class="fa-solid fa-temperature-half"></i> {{ round($meteo->temperature) }}°C · {{ $meteo->conditions }}</div>@endif
  </div>
</section>

@if ($astuce)
<a href="{{ route('articles.show', $astuce) }}" class="tip-card" style="text-decoration:none">
  <div class="ic"><i class="fa-solid fa-lightbulb"></i></div>
  <div class="ct"><h4>Astuce du jour — {{ $astuce->titre }}</h4><p>{{ $astuce->resume(200) }}</p></div>
</a>
@endif

<div class="stats-row-pro">
  <div class="stat-pro leaf"><div class="ic"><i class="fa-solid fa-microscope"></i></div><div class="lbl">Diagnostics</div><div class="val">{{ $stats['total'] }}</div></div>
  <div class="stat-pro danger"><div class="ic"><i class="fa-solid fa-triangle-exclamation"></i></div><div class="lbl">Cas sévères</div><div class="val">{{ $stats['severes'] }}</div></div>
  <div class="stat-pro success"><div class="ic"><i class="fa-solid fa-leaf"></i></div><div class="lbl">Plantes saines</div><div class="val">{{ $stats['saines'] }}</div></div>
  <div class="stat-pro gold"><div class="ic"><i class="fa-solid fa-tractor"></i></div><div class="lbl">Plantations</div><div class="val">{{ $stats['plantations'] }}</div></div>
</div>

@if ($aFaire->isNotEmpty())
<div class="section-title"><h2><i class="fa-solid fa-syringe"></i> Traitements à appliquer</h2><a href="{{ route('suivis.index') }}">Tous mes traitements</a></div>
<div class="card">
  <ul class="timeline">
    @foreach ($aFaire as $a)
      <li>
        <span class="dot {{ $a->statut->value }}"></span>
        <div style="flex:1">
          <strong>{{ $a->suivi->traitement->nom }}</strong>
          <div class="muted">{{ $a->date_prevue->isToday() ? "Aujourd'hui" : ($a->date_prevue->isPast() ? 'En retard — '.$a->date_prevue->format('d/m') : $a->date_prevue->translatedFormat('l j F')) }} · {{ $a->suivi->diagnostic->resultat }}</div>
        </div>
        <a href="{{ route('suivis.show', $a->suivi) }}" class="btn btn-secondary btn-sm">Ouvrir</a>
      </li>
    @endforeach
  </ul>
</div>
@endif

<div class="action-row-pro">
  <a href="{{ route('diagnostic.create') }}" class="action-pro hero-card">
    <div><h3>Diagnostiquer maintenant</h3><p>Prenez une photo de votre plante et obtenez une analyse en quelques secondes.</p></div>
    <span class="btn-inline"><i class="fa-solid fa-camera"></i> Lancer une analyse</span>
  </a>
  <a href="{{ route('plantations.index') }}" class="action-pro alt info">
    <div class="ic"><i class="fa-solid fa-tractor"></i></div><h3>Mes plantations</h3><p>Cultures, stades de croissance et journal d'activités</p>
  </a>
  <a href="{{ route('carte') }}" class="action-pro alt gold">
    <div class="ic"><i class="fa-solid fa-map-location-dot"></i></div><h3>Carte des risques</h3><p>Maladies signalées et météo par région</p>
  </a>
</div>

<div class="section-title"><h2><i class="fa-solid fa-clock-rotate-left"></i> Derniers diagnostics</h2>@if ($recents->isNotEmpty())<a href="{{ route('history') }}">Tout voir</a>@endif</div>
<div class="card">
  @include('diagnostic._liste', ['diagnostics' => $recents])
</div>
@endsection
