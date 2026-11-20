@extends('layouts.auth', ['title' => 'Créer un compte', 'inscription' => true])

@section('content')
<h1>Créer un compte</h1>
<p class="subt">Facultatif et gratuit. Vos diagnostics et plantations faits sur cet appareil seront rattachés au compte.</p>

<form method="post" action="{{ route('register') }}">
  @csrf
  <div class="form-group">
    <label for="nom">Nom complet</label>
    <div class="input-wrap"><i class="fa-solid fa-user"></i>
      <input type="text" id="nom" name="nom" value="{{ old('nom', $moi?->nom) }}" class="form-control" placeholder="Jean Mbarga" required>
    </div>
  </div>
  <div class="form-group">
    <label for="email">Email</label>
    <div class="input-wrap"><i class="fa-solid fa-envelope"></i>
      <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control" placeholder="vous@exemple.com" required>
    </div>
  </div>
  <div class="form-group">
    <label for="telephone">Téléphone (optionnel)</label>
    <div class="input-wrap"><i class="fa-solid fa-mobile-screen"></i>
      <input type="tel" id="telephone" name="telephone" value="{{ old('telephone') }}" class="form-control" placeholder="+237 6XX XX XX XX">
    </div>
  </div>
  <div class="form-group">
    <label for="region_id">Région</label>
    <div class="input-wrap"><i class="fa-solid fa-map-location-dot"></i>
      <select id="region_id" name="region_id" class="form-control" style="padding-left:46px;appearance:none">
        <option value="">— Choisir —</option>
        @foreach ($regions as $r)
          <option value="{{ $r->id }}" @selected(old('region_id', $moi?->region_id) == $r->id)>{{ $r->nom }}</option>
        @endforeach
      </select>
    </div>
  </div>
  <div class="form-group">
    <label for="password">Mot de passe</label>
    <div class="input-wrap"><i class="fa-solid fa-lock"></i>
      <input type="password" id="password" name="password" class="form-control" minlength="8" placeholder="Au moins 8 caractères" required>
    </div>
  </div>
  <div class="form-group">
    <label for="password_confirmation">Confirmer le mot de passe</label>
    <div class="input-wrap"><i class="fa-solid fa-lock"></i>
      <input type="password" id="password_confirmation" name="password_confirmation" class="form-control" minlength="8" required>
    </div>
  </div>
  <button type="submit" class="btn-primary"><i class="fa-solid fa-user-plus"></i> Créer mon compte</button>
</form>
@endsection
