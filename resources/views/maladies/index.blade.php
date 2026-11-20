@extends('layouts.public', ['title' => 'Catalogue des maladies'])

@section('nude', true)
@section('content')
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><i class="fa-solid fa-virus"></i> Catalogue maladies</div>
    <h1>Encyclopédie des maladies des cultures</h1>
    <p class="lead">Consultez librement les {{ $maladies->count() }} pathologies couvertes par PlantDoc : symptômes, traitements et régions à risque.</p>
  </div>
</section>
<section class="section" style="background:var(--bg)">
  <div class="container">

<div class="card" style="margin-bottom:24px">
  <form method="get" class="form-grid" style="align-items:end">
    <div class="field">
      <label for="q">Rechercher</label>
      <input type="text" id="q" name="q" value="{{ $recherche }}" placeholder="Nom de la maladie, symptômes…">
    </div>
    <div class="field">
      <label for="plante">Plante</label>
      <select id="plante" name="plante">
        <option value="">Toutes</option>
        @foreach ($plantes as $p)
          <option value="{{ $p->id }}" @selected($filtres['plante'] == $p->id)>{{ $p->nom_commun }}</option>
        @endforeach
      </select>
    </div>
    <div class="field">
      <label for="type">Type</label>
      <select id="type" name="type">
        <option value="">Tous</option>
        @foreach (\App\Models\Maladie::TYPES_PATHOLOGIE as $type)
          <option value="{{ $type }}" @selected($filtres['type'] === $type)>{{ ucfirst($type) }}</option>
        @endforeach
      </select>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-filter"></i> Filtrer</button>
  </form>
</div>

@if ($maladies->isEmpty())
  <div class="card empty-state">
    <i class="fa-solid fa-magnifying-glass"></i>
    <p>Aucune maladie ne correspond à vos critères.</p>
    <a href="{{ route('maladies.index') }}" class="btn btn-secondary">Réinitialiser les filtres</a>
  </div>
@else
  <p class="muted"><strong>{{ $maladies->count() }}</strong> maladie(s) trouvée(s)</p>
  <div class="grid-cards">
    @foreach ($maladies as $m)
      <a href="{{ route('maladies.show', $m) }}" class="tile">
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">
          <div style="width:44px;height:44px;border-radius:12px;background:{{ $m->plante->couleur ?? '#52b788' }};color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px">
            <i class="fa-solid {{ $m->plante->icone ?? 'fa-seedling' }}"></i>
          </div>
          <div>
            <div style="font-size:11px;color:var(--gold);font-weight:700;text-transform:uppercase;letter-spacing:1px">{{ $m->plante->nom_commun }}</div>
            @if ($m->type_pathologie)<span class="tag tag-{{ $m->gravite }}" style="font-size:9px">{{ ucfirst($m->type_pathologie) }}</span>@endif
          </div>
        </div>
        <h3>{{ $m->nom }}</h3>
        <p class="muted" style="font-style:italic">{{ $m->nom_scientifique ?? '—' }}</p>
        <p style="font-size:13px;line-height:1.6">{{ \Illuminate\Support\Str::limit($m->description, 120) }}</p>
      </a>
    @endforeach
  </div>
@endif
  </div>
</section>

<section class="cta-final">
  <div class="container">
    <h2>Une plante présente ces symptômes ?</h2>
    <p>Envoyez une photo, sans créer de compte : PlantDoc vous propose un diagnostic et un traitement.</p>
    <a href="{{ route('diagnostic.create') }}" class="btn"><i class="fa-solid fa-camera"></i> Diagnostiquer</a>
  </div>
</section>
@endsection
