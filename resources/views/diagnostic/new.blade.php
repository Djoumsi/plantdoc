@extends('layouts.app', ['title' => t('nav.new_diag')])

@section('content')
<div class="page-header">
  <h1><i class="fa-solid fa-camera"></i> {{ t('nav.new_diag') }}</h1>
  <p class="subtitle">Téléversez une photo nette d'une feuille, d'un fruit ou d'une tige suspecte. Aucun compte n'est nécessaire.</p>
</div>

<div class="card">
  <form method="post" action="{{ route('diagnostic.store') }}" enctype="multipart/form-data" id="diag-form">
    @csrf
    <input type="hidden" name="latitude" id="lat">
    <input type="hidden" name="longitude" id="lng">

    <div class="upload-zone" id="dropzone">
      <i class="fa-solid fa-cloud-arrow-up"></i>
      <h3>Ajoutez une photo de la plante</h3>
      <p>JPG, PNG ou WebP · 5 Mo max</p>
      <img id="preview" class="preview-img" style="display:none" alt="Aperçu">
      <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" class="photo-input" required>
      <div class="photo-actions">
        <button type="button" class="photo-btn photo-btn-camera" id="btnCamera"><i class="fa-solid fa-camera"></i><span>Prendre une photo</span></button>
        <button type="button" class="photo-btn photo-btn-gallery" id="btnGallery"><i class="fa-solid fa-images"></i><span>Choisir depuis la galerie</span></button>
      </div>
    </div>

    <div class="form-grid" style="margin-top:18px">
      <div class="field">
        <label for="region_id">Région</label>
        <select name="region_id" id="region_id">
          <option value="">— Non précisée —</option>
          @foreach ($regions as $r)
            <option value="{{ $r->id }}" @selected(old('region_id', $regionParDefaut) == $r->id)>{{ $r->nom }}</option>
          @endforeach
        </select>
        <div class="hint">Sert à la carte des risques et aux conseils météo.</div>
      </div>
      @if ($cultures->isNotEmpty())
      <div class="field">
        <label for="culture_id">Culture concernée (optionnel)</label>
        <select name="culture_id" id="culture_id">
          <option value="">— Aucune —</option>
          @foreach ($cultures as $c)
            <option value="{{ $c->id }}" @selected(old('culture_id', $cultureChoisie) == $c->id)>{{ $c->plante->nom_commun }} — {{ $c->plantation->nom }}</option>
          @endforeach
        </select>
        <div class="hint">L'état de santé de la culture sera mis à jour.</div>
      </div>
      @endif
      <div class="field">
        <label>Position</label>
        <button type="button" class="btn btn-secondary" id="btnGeo"><i class="fa-solid fa-location-crosshairs"></i> Ajouter ma position</button>
        <div class="hint" id="geoHint">Facultatif.</div>
      </div>
    </div>

    <div class="alert alert-info" style="margin-top:18px">
      <i class="fa-solid fa-lightbulb" style="color:var(--gold)"></i>
      <div><strong>Conseils pour une bonne photo :</strong> cadrage proche, bon éclairage naturel, feuille bien visible, éviter le flou.</div>
    </div>
    <div class="alert" id="offlineNote" style="margin-top:14px;display:none;background:#fff3e0;border:1px solid #f4a261;color:#7c4a03;border-radius:10px;padding:12px 14px">
      <i class="fa-solid fa-wifi" style="margin-right:8px"></i>
      <span><strong>Hors-ligne :</strong> votre photo sera enregistrée et analysée automatiquement dès le retour de la connexion.</span>
    </div>

    <button type="submit" class="btn btn-primary btn-block" style="margin-top:18px" id="btnSubmit">
      <i class="fa-solid fa-wand-magic-sparkles"></i> Lancer l'analyse IA
    </button>
  </form>
</div>

<style>
  .photo-actions{display:flex;gap:12px;flex-wrap:wrap;margin-top:18px;justify-content:center}
  .photo-btn{display:inline-flex;align-items:center;gap:10px;padding:14px 22px;border-radius:12px;font-size:14px;font-weight:600;cursor:pointer;transition:.2s;border:2px solid transparent;min-width:200px;justify-content:center}
  .photo-btn-camera{background:linear-gradient(135deg,var(--leaf,#52b788),var(--leaf-dark,#2d6a4f));color:#fff}
  .photo-btn-gallery{background:#fff;color:var(--leaf-dark,#1b4332);border-color:var(--leaf,#52b788)}
  .photo-btn:hover{transform:translateY(-2px)}
  .photo-input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}
  @media(max-width:480px){.photo-btn{width:100%;min-width:0}}
</style>
@endsection

@push('scripts')
<script>
(function () {
  const photo = document.getElementById('photo');
  const preview = document.getElementById('preview');
  const dropzone = document.getElementById('dropzone');
  const form = document.getElementById('diag-form');
  const offlineNote = document.getElementById('offlineNote');

  document.getElementById('btnCamera').addEventListener('click', () => { photo.setAttribute('capture', 'environment'); photo.click(); });
  document.getElementById('btnGallery').addEventListener('click', () => { photo.removeAttribute('capture'); photo.click(); });
  photo.addEventListener('change', () => {
    const file = photo.files[0];
    if (!file) return;
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
    dropzone.classList.add('has-image');
    dropzone.querySelectorAll(':scope > i, :scope > h3, :scope > p').forEach(el => el.style.display = 'none');
  });

  document.getElementById('btnGeo').addEventListener('click', () => {
    const hint = document.getElementById('geoHint');
    if (!navigator.geolocation) { hint.textContent = 'Géolocalisation indisponible.'; return; }
    hint.textContent = 'Localisation…';
    navigator.geolocation.getCurrentPosition(p => {
      document.getElementById('lat').value = p.coords.latitude.toFixed(6);
      document.getElementById('lng').value = p.coords.longitude.toFixed(6);
      hint.textContent = 'Position ajoutée ✔';
    }, () => { hint.textContent = 'Position refusée — ce n\'est pas grave.'; }, { timeout: 8000 });
  });

  const refreshOnline = () => { offlineNote.style.display = navigator.onLine ? 'none' : 'block'; };
  window.addEventListener('online', refreshOnline);
  window.addEventListener('offline', refreshOnline);
  refreshOnline();

  form.addEventListener('submit', async function (e) {
    if (navigator.onLine) {
      const btn = document.getElementById('btnSubmit');
      btn.disabled = true;
      btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Analyse en cours…';
      return;
    }
    e.preventDefault();
    const file = photo.files[0];
    if (!file) return;
    try {
      await window.PlantDocOffline.enqueue(file, form.querySelector('input[name="_token"]').value);
      form.reset();
      preview.style.display = 'none';
      alert('Vous êtes hors-ligne. Votre diagnostic sera envoyé automatiquement dès le retour de la connexion.');
    } catch (err) {
      alert('Impossible d\'enregistrer le diagnostic hors-ligne.');
    }
  });
})();
</script>
@endpush
