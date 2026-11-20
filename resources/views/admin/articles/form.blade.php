@extends('layouts.admin', ['title' => $article->exists ? 'Modifier l\'article' : 'Nouvel article'])

@section('content')
@php
  $regionsChoisies = old('regions', $article->exists ? $article->regions->pluck('id')->all() : []);
  $saisonsChoisies = old('saisons', $article->exists ? $article->saisons->pluck('id')->all() : []);
@endphp
<div class="card">
  <form method="post" enctype="multipart/form-data"
        action="{{ $article->exists ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
    @csrf
    @if ($article->exists) @method('PUT') @endif

    <div class="form-grid">
      <div class="field" style="grid-column:1/-1"><label for="titre">Titre</label><input id="titre" name="titre" value="{{ old('titre', $article->titre) }}" required maxlength="200"></div>
      <div class="field">
        <label for="type">Type</label>
        <select id="type" name="type">
          @foreach ($types as $t)<option value="{{ $t->value }}" @selected(old('type', $article->type?->value) === $t->value)>{{ $t->libelle() }}</option>@endforeach
        </select>
      </div>
      <div class="field"><label for="date_publication">Publication</label>
        <input type="datetime-local" id="date_publication" name="date_publication" value="{{ old('date_publication', $article->date_publication?->format('Y-m-d\TH:i')) }}">
        <div class="hint">Vide = maintenant.</div></div>
      <div class="field"><label for="temp_min">Température min (°C)</label><input type="number" step="0.5" id="temp_min" name="temp_min" value="{{ old('temp_min', $article->temp_min) }}"></div>
      <div class="field"><label for="temp_max">Température max (°C)</label><input type="number" step="0.5" id="temp_max" name="temp_max" value="{{ old('temp_max', $article->temp_max) }}">
        <div class="hint">Astuce affichée seulement si la météo de la région est dans cette plage.</div></div>
      <div class="field"><label for="image">Image</label><input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp">
        @if ($article->image)<div class="hint">Image actuelle conservée si vide.</div>@endif</div>
    </div>

    <div class="field" style="margin-top:14px"><label for="contenu">Contenu</label><textarea id="contenu" name="contenu" rows="10" required>{{ old('contenu', $article->contenu) }}</textarea></div>

    <div class="form-grid" style="margin-top:14px">
      <div class="field">
        <label for="regions">Régions ciblées (aucune = toutes)</label>
        <select id="regions" name="regions[]" multiple size="6">
          @foreach ($regions as $r)<option value="{{ $r->id }}" @selected(in_array($r->id, $regionsChoisies))>{{ $r->nom }}</option>@endforeach
        </select>
      </div>
      <div class="field">
        <label for="saisons">Saisons ciblées (aucune = toute l'année)</label>
        <select id="saisons" name="saisons[]" multiple size="6">
          @foreach ($saisons as $s)<option value="{{ $s->id }}" @selected(in_array($s->id, $saisonsChoisies))>{{ $s->region->nom }} — {{ $s->nom }}</option>@endforeach
        </select>
      </div>
    </div>

    <label style="display:flex;gap:8px;align-items:center;margin-top:14px">
      <input type="hidden" name="publie" value="0">
      <input type="checkbox" name="publie" value="1" @checked(old('publie', $article->publie))> Publié
    </label>

    <div class="actions-row">
      <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
      <a href="{{ route('admin.articles.index') }}" class="btn btn-secondary">Annuler</a>
    </div>
  </form>
</div>
@endsection
