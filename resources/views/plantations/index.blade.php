@extends('layouts.app', ['title' => t('nav.plantations')])

@section('content')
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
  <div>
    <h1><i class="fa-solid fa-tractor"></i> {{ t('nav.plantations') }}</h1>
    <p class="subtitle">Vos parcelles, leurs cultures et leur état de santé.</p>
  </div>
  <a href="{{ route('plantations.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouvelle plantation</a>
</div>

@if ($plantations->isEmpty())
  <div class="card empty-state">
    <i class="fa-solid fa-seedling"></i>
    <p>Aucune plantation enregistrée. Déclarez vos parcelles pour suivre vos cultures, leurs stades et leurs traitements.</p>
    <a href="{{ route('plantations.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Créer ma première plantation</a>
  </div>
@else
  <div class="grid-cards">
    @foreach ($plantations as $p)
      <a href="{{ route('plantations.show', $p) }}" class="tile">
        <h3>{{ $p->nom }}</h3>
        <p class="muted"><i class="fa-solid fa-location-dot"></i> {{ $p->region->nom }}@if ($p->superficie) · {{ rtrim(rtrim(number_format($p->superficie, 2, ',', ' '), '0'), ',') }} ha @endif</p>
        <p style="font-size:13px;margin-top:8px">{{ $p->consulterEtat() }}</p>
        <div class="chips">
          @foreach ($p->cultures as $c)
            <span class="chip {{ $c->estSaine() ? '' : 'danger' }}"><i class="fa-solid {{ $c->plante->icone ?? 'fa-seedling' }}"></i> {{ $c->plante->nom_commun }}</span>
          @endforeach
        </div>
      </a>
    @endforeach
  </div>
@endif
@endsection
