@extends('layouts.app', ['title' => $plantation->nom])

@section('content')
@php($saison = $plantation->region->saisonEnCours())
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
  <div>
    <a href="{{ route('plantations.index') }}" class="muted"><i class="fa-solid fa-arrow-left"></i> {{ t('nav.plantations') }}</a>
    <h1><i class="fa-solid fa-tractor"></i> {{ $plantation->nom }}</h1>
    <p class="subtitle">
      <a href="{{ route('regions.show', $plantation->region) }}"><i class="fa-solid fa-location-dot"></i> {{ $plantation->region->nom }}</a>
      @if ($plantation->superficie) · {{ $plantation->superficie }} ha @endif
      @if ($plantation->type_sol) · sol {{ mb_strtolower($plantation->type_sol) }} @endif
      · depuis le {{ $plantation->date_creation->format('d/m/Y') }}
      @if ($saison) · <i class="fa-solid fa-cloud-sun"></i> {{ $saison->nom }} @endif
    </p>
  </div>
  <form method="post" action="{{ route('plantations.destroy', $plantation) }}" onsubmit="return confirm('Supprimer cette plantation, ses cultures et leur journal ?')">
    @csrf @method('DELETE')
    <button class="btn btn-secondary"><i class="fa-solid fa-trash"></i> Supprimer</button>
  </form>
</div>

<div class="info-block {{ $plantation->cultures->every->estSaine() ? 'success' : 'warning' }}">
  <h3><i class="fa-solid fa-heart-pulse"></i> État</h3>
  <p>{{ $plantation->consulterEtat() }}</p>
</div>

<div class="section-title"><h2>Cultures</h2></div>
@if ($plantation->cultures->isEmpty())
  <p class="muted">Aucune culture pour l'instant — ajoutez-en une ci-dessous.</p>
@else
  <div class="grid-cards">
    @foreach ($plantation->cultures as $c)
      <a href="{{ route('cultures.show', $c) }}" class="tile">
        <h3><i class="fa-solid {{ $c->plante->icone ?? 'fa-seedling' }}" style="color:{{ $c->plante->couleur ?? 'var(--leaf)' }}"></i> {{ $c->plante->nom_commun }}</h3>
        <p class="muted">Plantée le {{ $c->date_plantation->format('d/m/Y') }}@if ($c->quantite) · {{ $c->quantite }} plants @endif</p>
        <div class="chips">
          <span class="chip">{{ $c->stade_croissance->libelle() }}</span>
          <span class="chip {{ $c->estSaine() ? '' : 'danger' }}">{{ $c->etat_sante }}</span>
          @if ($c->date_recolte_prevue)<span class="chip muted"><i class="fa-solid fa-basket-shopping"></i> {{ $c->date_recolte_prevue->format('d/m/Y') }}</span>@endif
        </div>
        @if ($c->activites->isNotEmpty())
          <p class="muted" style="margin-top:8px">Dernière activité : {{ $c->activites->first()->type->libelle() }}, {{ $c->activites->first()->date_activite->diffForHumans() }}</p>
        @endif
      </a>
    @endforeach
  </div>
@endif

<div class="card" style="margin-top:20px">
  <h3 style="margin-top:0"><i class="fa-solid fa-plus"></i> Ajouter une culture</h3>
  <form method="post" action="{{ route('cultures.store', $plantation) }}">
    @csrf
    <div class="form-grid">
      <div class="field">
        <label for="plante_id">Plante</label>
        <select id="plante_id" name="plante_id" required>
          @foreach ($plantes as $p)<option value="{{ $p->id }}">{{ $p->nom_commun }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="date_plantation">Date de plantation</label>
        <input type="date" id="date_plantation" name="date_plantation" value="{{ now()->toDateString() }}" required>
      </div>
      <div class="field">
        <label for="quantite">Nombre de plants</label>
        <input type="number" id="quantite" name="quantite" min="0">
      </div>
      <div class="field">
        <label for="stade_croissance">Stade</label>
        <select id="stade_croissance" name="stade_croissance">
          @foreach ($stades as $s)<option value="{{ $s->value }}">{{ $s->libelle() }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="date_recolte_prevue">Récolte prévue</label>
        <input type="date" id="date_recolte_prevue" name="date_recolte_prevue">
      </div>
    </div>
    <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-seedling"></i> Ajouter</button></div>
  </form>
</div>
@endsection
