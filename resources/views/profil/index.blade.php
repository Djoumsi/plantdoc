@extends('layouts.app', ['title' => t('nav.profile')])

@section('content')
@php($compte = $moi && ! $moi->estInvite())
<div class="page-header">
  <h1><i class="fa-solid fa-user"></i> {{ t('nav.profile') }}</h1>
  <p class="subtitle">{{ $compte ? $moi->email.' · '.$moi->role->libelle() : 'Utilisation sans compte' }}</p>
</div>

<div class="stats-row-pro">
  <div class="stat-pro leaf"><div class="ic"><i class="fa-solid fa-microscope"></i></div><div class="lbl">Diagnostics</div><div class="val">{{ $stats['diagnostics'] }}</div></div>
  <div class="stat-pro gold"><div class="ic"><i class="fa-solid fa-tractor"></i></div><div class="lbl">Plantations</div><div class="val">{{ $stats['plantations'] }}</div></div>
  <div class="stat-pro success"><div class="ic"><i class="fa-solid fa-syringe"></i></div><div class="lbl">Traitements suivis</div><div class="val">{{ $stats['suivis'] }}</div></div>
</div>

<div class="card">
  <h3 style="margin-top:0">Mes informations</h3>
  <form method="post" action="{{ route('profil.update') }}">
    @csrf
    <div class="form-grid">
      @if ($compte)
        <div class="field"><label for="nom">Nom</label><input id="nom" name="nom" value="{{ old('nom', $moi->nom) }}" required></div>
        <div class="field"><label for="telephone">Téléphone</label><input id="telephone" name="telephone" value="{{ old('telephone', $moi->telephone) }}"></div>
      @endif
      <div class="field">
        <label for="region_id">Ma région</label>
        <select id="region_id" name="region_id">
          <option value="">— Non précisée —</option>
          @foreach ($regions as $r)<option value="{{ $r->id }}" @selected(old('region_id', $moi?->region_id) == $r->id)>{{ $r->nom }}</option>@endforeach
        </select>
        <div class="hint">Météo, saison et astuce du jour de votre tableau de bord.</div>
      </div>
      <div class="field">
        <label for="langue">Langue</label>
        <select id="langue" name="langue">
          <option value="fr" @selected(($moi?->langue ?? app()->getLocale()) === 'fr')>Français</option>
          <option value="en" @selected(($moi?->langue ?? app()->getLocale()) === 'en')>English</option>
        </select>
      </div>
    </div>
    <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Enregistrer</button></div>
  </form>
</div>

@if ($compte)
<div class="card">
  <h3 style="margin-top:0">Changer de mot de passe</h3>
  <form method="post" action="{{ route('profil.password') }}">
    @csrf
    <div class="form-grid">
      <div class="field"><label for="current_password">Mot de passe actuel</label><input type="password" id="current_password" name="current_password" required></div>
      <div class="field"><label for="password">Nouveau</label><input type="password" id="password" name="password" minlength="8" required></div>
      <div class="field"><label for="password_confirmation">Confirmation</label><input type="password" id="password_confirmation" name="password_confirmation" minlength="8" required></div>
    </div>
    <div class="actions-row"><button class="btn btn-primary"><i class="fa-solid fa-key"></i> Modifier</button></div>
  </form>
</div>
@else
<div class="card" style="border-left:4px solid var(--gold)">
  <h3 style="margin-top:0"><i class="fa-solid fa-user-plus"></i> Créer un compte (facultatif)</h3>
  <p>Vos données sont liées à ce navigateur. Si vous changez de téléphone ou effacez vos cookies, elles ne seront plus accessibles. Un compte les conserve et les rend disponibles sur tous vos appareils.</p>
  <div class="actions-row">
    <a href="{{ route('register') }}" class="btn btn-primary">Créer un compte</a>
    <a href="{{ route('login') }}" class="btn btn-secondary">J'ai déjà un compte</a>
  </div>
</div>
@endif
@endsection
