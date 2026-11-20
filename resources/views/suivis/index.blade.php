@extends('layouts.app', ['title' => t('nav.suivis')])

@section('content')
<div class="page-header">
  <h1><i class="fa-solid fa-syringe"></i> {{ t('nav.suivis') }}</h1>
  <p class="subtitle">Lancez un suivi depuis le résultat d'un diagnostic : PlantDoc planifie les applications et vous les rappelle.</p>
</div>

@if ($suivis->isEmpty())
  <div class="card empty-state">
    <i class="fa-solid fa-calendar-check"></i>
    <p>Aucun traitement suivi. Après un diagnostic de maladie, choisissez un traitement et planifiez vos rappels.</p>
    <a href="{{ route('history') }}" class="btn btn-primary">Voir mes diagnostics</a>
  </div>
@else
  <div class="grid-cards">
    @foreach ($suivis as $s)
      <a href="{{ route('suivis.show', $s) }}" class="tile">
        <h3>{{ $s->traitement->nom }}</h3>
        <p class="muted">{{ $s->diagnostic->resultat }} · depuis le {{ $s->date_debut->format('d/m/Y') }}</p>
        <div class="progress-bar" style="margin:10px 0"><span style="width:{{ $s->calculerProgression() }}%"></span></div>
        <div class="chips">
          <span class="chip {{ $s->statut->value === 'ABANDONNE' ? 'muted' : '' }}">{{ $s->statut->libelle() }}</span>
          <span class="chip muted">{{ $s->calculerProgression() }} % effectué</span>
        </div>
      </a>
    @endforeach
  </div>
@endif
@endsection
