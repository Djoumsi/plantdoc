@extends('layouts.app', ['title' => $suivi->traitement->nom])

@section('content')
@php($progression = $suivi->calculerProgression())
<div class="page-header">
  <a href="{{ route('diagnostic.show', $suivi->diagnostic) }}" class="muted"><i class="fa-solid fa-arrow-left"></i> Diagnostic #{{ $suivi->diagnostic_id }} — {{ $suivi->diagnostic->resultat }}</a>
  <h1><i class="fa-solid fa-syringe"></i> {{ $suivi->traitement->nom }}</h1>
  <p class="subtitle">{{ $suivi->statut->libelle() }} · du {{ $suivi->date_debut->format('d/m/Y') }}@if ($suivi->date_fin) au {{ $suivi->date_fin->format('d/m/Y') }}@endif</p>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;font-size:14px;margin-bottom:6px"><strong>Progression</strong><span>{{ $progression }} %</span></div>
  <div class="progress-bar"><span style="width:{{ $progression }}%"></span></div>
  <p style="margin-top:14px">{{ $suivi->traitement->description }}</p>
  <p class="muted">Mode : {{ $suivi->traitement->mode_application ?? '—' }} · Dosage : {{ $suivi->traitement->dosage ?? '—' }} · tous les {{ $suivi->traitement->frequence_jours }} jours</p>
</div>

<div class="section-title"><h2><i class="fa-solid fa-calendar-days"></i> Applications prévues</h2></div>
<div class="card">
  <ul class="timeline">
    @foreach ($suivi->applications as $a)
      <li>
        <span class="dot {{ $a->statut->value }}"></span>
        <div style="flex:1">
          <strong>{{ $a->date_prevue->translatedFormat('l j F Y') }}</strong>
          <span class="chip {{ $a->statut->value === 'MANQUEE' ? 'danger' : ($a->statut->value === 'PLANIFIEE' ? 'warn' : '') }}">{{ $a->statut->libelle() }}</span>
          @if ($a->date_effective)
            <div class="muted">Fait le {{ $a->date_effective->format('d/m/Y H:i') }}@if ($a->dose_appliquee) · {{ $a->dose_appliquee }}@endif</div>
          @endif
          @if ($a->remarque)<div>{{ $a->remarque }}</div>@endif
          @if ($a->photo_apres)<img src="{{ asset('storage/'.$a->photo_apres) }}" alt="Après traitement" style="max-width:160px;border-radius:8px;margin-top:6px" loading="lazy">@endif

          @if ($a->statut->value !== 'EFFECTUEE' && $suivi->statut->value === 'EN_COURS')
            <details>
              <summary class="btn btn-secondary btn-sm" style="display:inline-block">Marquer comme effectuée</summary>
              <form method="post" action="{{ route('applications.effectuer', $a) }}" enctype="multipart/form-data" style="margin-top:10px">
                @csrf
                <div class="form-grid">
                  <div class="field"><label>Dose appliquée</label><input name="dose_appliquee" maxlength="120" placeholder="2 L de bouillie"></div>
                  <div class="field"><label>Photo après</label><input type="file" name="photo_apres" accept="image/jpeg,image/png,image/webp"></div>
                </div>
                <div class="field" style="margin-top:10px"><label>Remarque</label><textarea name="remarque" rows="2"></textarea></div>
                <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-check"></i> Valider</button></div>
              </form>
            </details>
          @endif
        </div>
      </li>
    @endforeach
  </ul>
</div>

<div class="section-title"><h2><i class="fa-solid fa-notes-medical"></i> Observation</h2></div>
<div class="card">
  <form method="post" action="{{ route('suivis.update', $suivi) }}">
    @csrf @method('PUT')
    <div class="form-grid">
      <div class="field">
        <label for="evolution">Évolution</label>
        <select id="evolution" name="evolution">
          <option value="">—</option>
          @foreach (['Amélioration', 'Stable', 'Aggravation'] as $e)<option @selected($suivi->evolution === $e)>{{ $e }}</option>@endforeach
        </select>
      </div>
    </div>
    <div class="field" style="margin-top:10px"><label for="observation">Notes</label><textarea id="observation" name="observation" rows="3">{{ $suivi->observation }}</textarea></div>
    <div class="actions-row">
      <button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button>
      @if ($suivi->statut->value === 'EN_COURS')
        <button name="abandonner" value="1" class="btn btn-secondary" onclick="return confirm('Abandonner ce traitement ? Les rappels seront arrêtés.')"><i class="fa-solid fa-ban"></i> Abandonner</button>
      @endif
    </div>
  </form>
</div>
@endsection
