@extends('layouts.app', ['title' => 'Nouvelle plantation'])

@section('content')
<div class="page-header">
  <a href="{{ route('plantations.index') }}" class="muted"><i class="fa-solid fa-arrow-left"></i> {{ t('nav.plantations') }}</a>
  <h1><i class="fa-solid fa-plus"></i> Nouvelle plantation</h1>
</div>

<div class="card">
  <form method="post" action="{{ route('plantations.store') }}">
    @csrf
    <div class="form-grid">
      <div class="field">
        <label for="nom">Nom de la parcelle</label>
        <input id="nom" name="nom" value="{{ old('nom') }}" placeholder="Champ derrière la maison" required maxlength="120">
      </div>
      <div class="field">
        <label for="region_id">Région</label>
        <select id="region_id" name="region_id" required>
          <option value="">— Choisir —</option>
          @foreach ($regions as $r)
            <option value="{{ $r->id }}" @selected(old('region_id', $regionParDefaut) == $r->id)>{{ $r->nom }}</option>
          @endforeach
        </select>
      </div>
      <div class="field">
        <label for="superficie">Superficie (ha)</label>
        <input id="superficie" name="superficie" type="number" step="0.01" min="0" value="{{ old('superficie') }}">
      </div>
      <div class="field">
        <label for="type_sol">Type de sol</label>
        <input id="type_sol" name="type_sol" list="sols" value="{{ old('type_sol') }}">
        <datalist id="sols"><option value="Argileux"><option value="Sableux"><option value="Limoneux"><option value="Latéritique"><option value="Volcanique"><option value="Humifère"></datalist>
      </div>
      <div class="field">
        <label for="date_creation">Date de création</label>
        <input id="date_creation" name="date_creation" type="date" value="{{ old('date_creation', now()->toDateString()) }}" max="{{ now()->toDateString() }}">
      </div>
      <div class="field">
        <label>Position GPS</label>
        <input type="hidden" name="latitude" id="lat" value="{{ old('latitude') }}">
        <input type="hidden" name="longitude" id="lng" value="{{ old('longitude') }}">
        <button type="button" class="btn btn-secondary" id="btnGeo"><i class="fa-solid fa-location-crosshairs"></i> Utiliser ma position</button>
        <div class="hint" id="geoHint">Facultatif — à faire depuis la parcelle.</div>
      </div>
    </div>
    <div class="actions-row">
      <button type="submit" class="btn btn-primary"><i class="fa-solid fa-check"></i> Créer la plantation</button>
    </div>
  </form>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('btnGeo').addEventListener('click', () => {
  const hint = document.getElementById('geoHint');
  if (!navigator.geolocation) { hint.textContent = 'Géolocalisation indisponible.'; return; }
  navigator.geolocation.getCurrentPosition(p => {
    document.getElementById('lat').value = p.coords.latitude.toFixed(6);
    document.getElementById('lng').value = p.coords.longitude.toFixed(6);
    hint.textContent = 'Position enregistrée ✔';
  }, () => hint.textContent = 'Position refusée.', { timeout: 8000 });
});
</script>
@endpush
