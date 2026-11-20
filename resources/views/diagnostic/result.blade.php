@extends('layouts.app', ['title' => 'Diagnostic #'.$diag->id])

@section('content')
@php
  $proprietaire = $diag->appartientA($moi);
  $simule = $diag->analyseImage?->statut === 'SIMULEE';
  $traitements = $diag->maladie?->traitements ?? collect();
  $tts = collect(['Diagnostic numéro '.$diag->id.'.'])
    ->when($diag->plante_saine, fn ($c) => $c->push('Bonne nouvelle, votre plante est en bonne santé.'))
    ->when(! $diag->plante_saine, fn ($c) => $c->push('Maladie détectée : '.$diag->resultat.'.',
        'Niveau de confiance : '.(int) $diag->taux_confiance.' pour cent.', 'Gravité : '.$diag->gravite.'.',
        $diag->recommandation ? 'Traitement recommandé : '.$diag->recommandation.'.' : '',
        $diag->prevention ? 'Prévention : '.$diag->prevention.'.' : ''))
    ->filter()->implode(' ');
@endphp

<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px">
  <div>
    <h1><i class="fa-solid fa-clipboard-check"></i> Diagnostic #{{ $diag->id }}</h1>
    <p class="subtitle"><i class="fa-regular fa-calendar"></i> {{ $diag->date_diagnostic->format('d/m/Y H:i') }}
      @if ($diag->region) · <i class="fa-solid fa-location-dot"></i> {{ $diag->region->nom }}@endif
      @if ($diag->culture) · <a href="{{ route('cultures.show', $diag->culture) }}">{{ $diag->culture->plantation->nom }}</a>@endif</p>
  </div>
  <button type="button" id="ttsBtn" class="tts-btn" data-read="{{ t('common.read_aloud') }}" data-stop="{{ t('common.stop_reading') }}">
    <i class="fa-solid fa-volume-high"></i> <span>{{ t('common.read_aloud') }}</span>
  </button>
</div>

@if ($simule)
  <div class="alert alert-error"><i class="fa-solid fa-flask"></i> Résultat de démonstration : le service d'IA n'était pas disponible lors de cette analyse. Ne vous y fiez pas pour traiter vos cultures.</div>
@endif

<div class="result-hero">
  @if ($diag->photoUrl())<img src="{{ $diag->photoUrl() }}" alt="Photo analysée">@endif
  <div class="result-body">
    @if ($diag->plante_saine)
      <h2><i class="fa-solid fa-circle-check" style="color:var(--success)"></i> Plante en bonne santé</h2>
      <p>Aucun signe de maladie détecté sur cette photo.</p>
    @else
      <h2>{{ $diag->resultat }}</h2>
      <p class="sci">{{ $diag->nom_scientifique }}</p>
    @endif
    @if ($diag->plante)<p><i class="fa-solid fa-seedling"></i> {{ $diag->plante->nom_commun }}</p>@endif
    <div class="confidence-meter">
      <div style="display:flex;align-items:baseline;justify-content:space-between">
        <span style="font-size:13px;opacity:.9">Confiance du diagnostic</span>
        <span class="pct">{{ (int) $diag->taux_confiance }}%</span>
      </div>
      <div class="progress"><div class="progress-fill" style="width:{{ (int) $diag->taux_confiance }}%"></div></div>
    </div>
  </div>
</div>

@unless ($diag->plante_saine)
  <div class="info-block {{ classe_gravite($diag->gravite) }}">
    <h3><i class="fa-solid fa-triangle-exclamation"></i> Gravité : {{ ucfirst($diag->gravite) }}</h3>
    <p>@switch($diag->gravite)
      @case('severe') Action immédiate recommandée pour éviter la propagation et la perte de récolte. @break
      @case('moderee') Traitement à appliquer dans les prochains jours. @break
      @default Surveillance suffisante. Inspectez régulièrement vos plants.
    @endswitch</p>
  </div>

  @if ($diag->symptomes->isNotEmpty())
  <div class="info-block">
    <h3><i class="fa-solid fa-eye"></i> Symptômes</h3>
    <div style="display:flex;flex-wrap:wrap;gap:6px">@foreach ($diag->symptomes as $s)<span class="chip">{{ $s->nom }}</span>@endforeach</div>
  </div>
  @endif

  @if ($diag->recommandation)
  <div class="info-block">
    <h3><i class="fa-solid fa-prescription-bottle-medical"></i> Traitement recommandé</h3>
    <p>{!! nl2br(e($diag->recommandation)) !!}</p>
  </div>
  @endif

  @if ($diag->prevention)
  <div class="info-block warning">
    <h3><i class="fa-solid fa-shield-halved"></i> Prévention</h3>
    <p>{!! nl2br(e($diag->prevention)) !!}</p>
  </div>
  @endif

  @if ($diag->maladie)
    <p><a href="{{ route('maladies.show', $diag->maladie) }}"><i class="fa-solid fa-book-open"></i> Fiche complète : {{ $diag->maladie->nom }}</a></p>
  @endif
@endunless

@if ($diag->commentaire_expert || $diag->statut_validation !== 'a_verifier')
<div class="info-block">
  <h3><i class="fa-solid fa-user-doctor" style="color:var(--info)"></i>
    {{ $diag->statut_validation === 'valide' ? 'Diagnostic confirmé' : ($diag->statut_validation === 'rejete' ? 'Diagnostic réévalué' : 'Avis de l\'expert') }}
    @if ($diag->validateur) par {{ $diag->validateur->nomAffiche() }}@endif</h3>
  @if ($diag->commentaire_expert)<p>{!! nl2br(e($diag->commentaire_expert)) !!}</p>@endif
</div>
@endif

{{-- Suivi de traitement --}}
@if ($proprietaire && ! $diag->plante_saine)
  <div class="section-title"><h2><i class="fa-solid fa-syringe"></i> Suivi du traitement</h2></div>
  @foreach ($diag->suivis as $suivi)
    <a href="{{ route('suivis.show', $suivi) }}" class="tile" style="margin-bottom:12px">
      <h3>{{ $suivi->traitement->nom }}</h3>
      <p class="muted">{{ $suivi->statut->libelle() }} · depuis le {{ $suivi->date_debut->format('d/m/Y') }}</p>
      <div class="progress-bar" style="margin-top:8px"><span style="width:{{ $suivi->calculerProgression() }}%"></span></div>
    </a>
  @endforeach
  @if ($traitements->isNotEmpty())
    <div class="card">
      <form method="post" action="{{ route('suivis.store', $diag) }}" class="form-grid" style="align-items:end">
        @csrf
        <div class="field">
          <label for="traitement_id">Traitement à suivre</label>
          <select name="traitement_id" id="traitement_id" required>
            @foreach ($traitements as $t)
              <option value="{{ $t->id }}">{{ $t->nom }} (tous les {{ $t->frequence_jours }} j, {{ $t->duree_jours }} j)</option>
            @endforeach
          </select>
        </div>
        <div class="field">
          <label for="date_debut">Début</label>
          <input type="date" name="date_debut" id="date_debut" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" required>
        </div>
        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-calendar-check"></i> Planifier les rappels</button>
      </form>
    </div>
  @else
    <p class="muted">Aucun protocole de traitement n'est encore référencé pour ce résultat dans le catalogue.</p>
  @endif
@endif

@if ($moi?->peutModerer() && ! $proprietaire)
<div class="card" style="margin-top:20px">
  <h3 style="margin-top:0"><i class="fa-solid fa-user-check"></i> Validation expert</h3>
  <form method="post" action="{{ route('admin.diagnostics.valider', $diag) }}">
    @csrf
    <div class="field"><label for="commentaire">Commentaire</label><textarea name="commentaire" id="commentaire" rows="3">{{ $diag->commentaire_expert }}</textarea></div>
    <div class="actions-row">
      <button name="statut" value="valide" class="btn btn-primary"><i class="fa-solid fa-check"></i> Valider</button>
      <button name="statut" value="rejete" class="btn btn-secondary"><i class="fa-solid fa-xmark"></i> Rejeter</button>
    </div>
  </form>
</div>
@endif

@php
  $waTexte = rawurlencode('PlantDoc — Diagnostic : '.$diag->resultat.' ('.(int) $diag->taux_confiance.'% de confiance).'
    .($diag->recommandation ? ' Traitement : '.$diag->recommandation : ''));
@endphp
<div class="actions-row" style="margin-top:24px">
  <a href="{{ route('diagnostic.create') }}" class="btn btn-primary"><i class="fa-solid fa-camera"></i> Nouveau diagnostic</a>
  <a href="{{ route('diagnostic.pdf', $diag) }}" class="btn btn-secondary"><i class="fa-solid fa-file-pdf"></i> {{ t('common.download_pdf') }}</a>
  <a href="https://wa.me/?text={{ $waTexte }}" target="_blank" rel="noopener" class="btn btn-secondary" style="background:#25D366;color:#fff;border-color:#25D366">
    <i class="fa-brands fa-whatsapp"></i> {{ t('common.share_whatsapp') }}</a>
  <a href="{{ route('history') }}" class="btn btn-secondary"><i class="fa-solid fa-clock-rotate-left"></i> {{ t('nav.history') }}</a>
</div>
@endsection

@push('scripts')
<script>
(function () {
  const btn = document.getElementById('ttsBtn');
  const synth = window.speechSynthesis;
  if (!btn || !synth) { if (btn) btn.style.display = 'none'; return; }
  const texte = @json($tts);
  const langue = @json(app()->getLocale() === 'en' ? 'en-US' : 'fr-FR');
  const libelle = btn.querySelector('span');
  btn.addEventListener('click', () => {
    if (synth.speaking) { synth.cancel(); return; }
    const u = new SpeechSynthesisUtterance(texte);
    u.lang = langue;
    u.onstart = () => { btn.classList.add('speaking'); libelle.textContent = btn.dataset.stop; };
    u.onend = u.onerror = () => { btn.classList.remove('speaking'); libelle.textContent = btn.dataset.read; };
    synth.speak(u);
  });
})();
</script>
@endpush
