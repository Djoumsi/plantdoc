@extends('layouts.app', ['title' => $culture->plante->nom_commun])

@section('content')
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
  <div>
    <a href="{{ route('plantations.show', $culture->plantation) }}" class="muted"><i class="fa-solid fa-arrow-left"></i> {{ $culture->plantation->nom }}</a>
    <h1><i class="fa-solid {{ $culture->plante->icone ?? 'fa-seedling' }}"></i> {{ $culture->plante->nom_commun }}</h1>
    <p class="subtitle">Plantée le {{ $culture->date_plantation->format('d/m/Y') }} · {{ $culture->stade_croissance->libelle() }} · {{ $culture->etat_sante }}</p>
  </div>
  <a href="{{ route('diagnostic.create', ['culture' => $culture->id]) }}" class="btn btn-primary"><i class="fa-solid fa-camera"></i> Diagnostiquer cette culture</a>
</div>

<div class="card">
  <h3 style="margin-top:0">Mettre à jour</h3>
  <form method="post" action="{{ route('cultures.update', $culture) }}">
    @csrf @method('PUT')
    <div class="form-grid">
      <div class="field">
        <label for="stade_croissance">Stade de croissance</label>
        <select id="stade_croissance" name="stade_croissance">
          @foreach ($stades as $s)<option value="{{ $s->value }}" @selected($culture->stade_croissance === $s)>{{ $s->libelle() }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="etat_sante">État de santé</label>
        <input id="etat_sante" name="etat_sante" value="{{ $culture->etat_sante }}" list="etats" required>
        <datalist id="etats"><option value="Sain"><option value="À surveiller"><option value="Malade"></datalist>
      </div>
      <div class="field">
        <label for="quantite">Nombre de plants</label>
        <input type="number" id="quantite" name="quantite" min="0" value="{{ $culture->quantite }}">
      </div>
      <div class="field">
        <label for="date_recolte_prevue">Récolte prévue</label>
        <input type="date" id="date_recolte_prevue" name="date_recolte_prevue" value="{{ $culture->date_recolte_prevue?->toDateString() }}">
      </div>
    </div>
    <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button></div>
  </form>
</div>

<div class="section-title"><h2><i class="fa-solid fa-book"></i> Journal d'activités</h2></div>
<div class="card">
  <form method="post" action="{{ route('activites.store', $culture) }}" enctype="multipart/form-data">
    @csrf
    <div class="form-grid">
      <div class="field">
        <label for="type">Activité</label>
        <select id="type" name="type">@foreach ($typesActivite as $t)<option value="{{ $t->value }}">{{ $t->libelle() }}</option>@endforeach</select>
      </div>
      <div class="field">
        <label for="date_activite">Date</label>
        <input type="datetime-local" id="date_activite" name="date_activite" value="{{ now()->format('Y-m-d\TH:i') }}" max="{{ now()->format('Y-m-d\TH:i') }}" required>
      </div>
      <div class="field">
        <label for="photo">Photo (optionnel)</label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
      </div>
    </div>
    <div class="field" style="margin-top:12px"><label for="description">Notes</label><textarea id="description" name="description" rows="2" placeholder="Engrais NPK, 2 sacs…"></textarea></div>
    <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-plus"></i> Ajouter au journal</button></div>
  </form>

  @if ($culture->activites->isNotEmpty())
    <ul class="timeline" style="margin-top:16px">
      @foreach ($culture->activites as $a)
        <li>
          <span class="dot EFFECTUEE"></span>
          <div style="flex:1">
            <strong>{{ $a->type->libelle() }}</strong> <span class="muted">— {{ $a->date_activite->format('d/m/Y H:i') }}</span>
            @if ($a->description)<div>{{ $a->description }}</div>@endif
            @if ($a->photo)<img src="{{ asset('storage/'.$a->photo) }}" alt="" style="max-width:160px;border-radius:8px;margin-top:6px" loading="lazy">@endif
          </div>
        </li>
      @endforeach
    </ul>
  @endif
</div>

@if ($culture->diagnostics->isNotEmpty())
  <div class="section-title"><h2><i class="fa-solid fa-microscope"></i> Diagnostics de cette culture</h2></div>
  <div class="card">@include('diagnostic._liste', ['diagnostics' => $culture->diagnostics])</div>
@endif

@if ($culture->plante->maladies->isNotEmpty())
  <div class="section-title"><h2><i class="fa-solid fa-virus"></i> Maladies à surveiller</h2></div>
  <div class="chips" style="display:flex;flex-wrap:wrap;gap:8px">
    @foreach ($culture->plante->maladies as $m)<a href="{{ route('maladies.show', $m) }}" class="chip">{{ $m->nom }}</a>@endforeach
  </div>
@endif

<form method="post" action="{{ route('cultures.destroy', $culture) }}" style="margin-top:30px" onsubmit="return confirm('Supprimer cette culture et son journal ?')">
  @csrf @method('DELETE')
  <button class="btn btn-secondary"><i class="fa-solid fa-trash"></i> Supprimer la culture</button>
</form>
@endsection
