<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.head')
</head>
<body>
<div class="auth-split">
  <aside class="visual {{ $inscription ? 'register-img' : '' }}">
    <a href="{{ url('/') }}" class="brand-light"><i class="fa-solid fa-seedling"></i> Plant<span>Doc</span></a>
    <div class="quote-block">
      @if ($inscription)
        <h2>Un compte pour retrouver vos cultures partout</h2>
        <p>PlantDoc fonctionne sans compte. Le compte vous permet de retrouver vos diagnostics, plantations et traitements sur tous vos appareils.</p>
        <div class="feature-list">
          <div class="fl"><i class="fa-solid fa-mobile-screen"></i> Vos données sur téléphone et ordinateur</div>
          <div class="fl"><i class="fa-solid fa-arrows-rotate"></i> Ce que vous avez fait sans compte est conservé</div>
          <div class="fl"><i class="fa-solid fa-envelope"></i> Avis de l'expert envoyé par e-mail</div>
          <div class="fl"><i class="fa-solid fa-shield-halved"></i> Vos données restent privées</div>
        </div>
      @else
        <h2>Sauvez vos récoltes grâce à l'intelligence artificielle</h2>
        <p>Identifiez les maladies de vos plantes en quelques secondes et suivez vos traitements, avec ou sans compte.</p>
        <div class="feature-list">
          <div class="fl"><i class="fa-solid fa-camera-retro"></i> Photographiez la plante malade</div>
          <div class="fl"><i class="fa-solid fa-brain"></i> Notre IA analyse en temps réel</div>
          <div class="fl"><i class="fa-solid fa-prescription-bottle-medical"></i> Recevez un traitement personnalisé</div>
        </div>
      @endif
    </div>
  </aside>
  <main class="form-side">
    <div class="form-card">
      <div class="top-link">
        <a href="{{ url('/dashboard') }}"><i class="fa-solid fa-arrow-left"></i> Continuer sans compte</a>
        @if ($inscription)
          <span>Déjà un compte ? <a href="{{ route('login') }}">Se connecter</a></span>
        @else
          <span>Pas de compte ? <a href="{{ route('register') }}">En créer un</a></span>
        @endif
      </div>
      <div class="brand-mobile">
        <a href="{{ url('/') }}" class="brand"><i class="fa-solid fa-seedling" style="color:var(--leaf)"></i> Plant<span style="color:var(--gold)">Doc</span></a>
      </div>
      @include('partials.flash')
      @yield('content')
    </div>
  </main>
</div>
</body>
</html>
