<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.head')
</head>
<body>
<div class="app-shell">

@php
  $nomAffiche = $moi?->nomAffiche() ?? t('nav.guest');
  $estCompte = $moi && ! $moi->estInvite();
  $initiale = mb_strtoupper(mb_substr($nomAffiche, 0, 1));
@endphp

<header class="app-header">
  <div class="container">
    <a href="{{ url('/dashboard') }}" class="brand"><i class="fa-solid fa-seedling"></i> Plant<span>Doc</span></a>
    <nav class="nav-links">
      <a href="{{ url('/dashboard') }}"><i class="fa-solid fa-house" style="color:var(--leaf)"></i> <span class="nav-txt">{{ t('nav.home') }}</span></a>
      <a href="{{ route('diagnostic.create') }}"><i class="fa-solid fa-camera" style="color:var(--gold)"></i> <span class="nav-txt">{{ t('nav.diagnose') }}</span></a>
      <a href="{{ route('plantations.index') }}"><i class="fa-solid fa-tractor" style="color:var(--leaf)"></i> <span class="nav-txt">{{ t('nav.plantations') }}</span></a>
      <a href="{{ route('history') }}"><i class="fa-solid fa-clock-rotate-left" style="color:var(--info)"></i> <span class="nav-txt">{{ t('nav.history') }}</span></a>
      <a href="{{ route('notifications.index') }}" class="notif-link" title="{{ t('nav.notifications') }}">
        <i class="fa-solid fa-bell"></i>@if ($nbNotifs > 0)<span class="notif-badge">{{ $nbNotifs }}</span>@endif
      </a>

      @if ($moi?->peutModerer())
        <a href="{{ url('/admin') }}" class="back-admin-btn"><i class="fa-solid fa-shield-halved"></i> <span class="nav-txt">Admin</span></a>
      @endif

      <button type="button" id="iconsOnlyToggle" class="a11y-btn" title="{{ t('common.icons_only') }}" aria-label="{{ t('common.icons_only') }}">
        <i class="fa-solid fa-icons"></i>
      </button>
      <div class="lang-switch">
        <button type="button" class="a11y-btn">{{ strtoupper(app()->getLocale()) }}</button>
        <div class="lang-menu">
          <a href="{{ route('lang', 'fr') }}" class="{{ app()->getLocale() === 'fr' ? 'active' : '' }}">🇫🇷 Français</a>
          <a href="{{ route('lang', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">🇬🇧 English</a>
        </div>
      </div>

      <div class="user-menu">
        <div class="info" style="text-align:right">
          <strong>{{ $nomAffiche }}</strong>
          <small>{{ $estCompte ? $moi->role->libelle() : t('nav.guest') }}</small>
        </div>
        <a href="{{ route('profil') }}" class="avatar" title="{{ t('nav.profile') }}">{{ $initiale }}</a>
        @if ($estCompte)
          <form method="post" action="{{ route('logout') }}" class="inline-form">@csrf
            <button type="submit" title="{{ t('nav.logout') }}" class="icon-btn danger"><i class="fa-solid fa-right-from-bracket"></i></button>
          </form>
        @else
          <a href="{{ route('login') }}" class="btn btn-secondary btn-sm">{{ t('nav.login') }}</a>
        @endif
      </div>
    </nav>
    <button class="mobile-toggle" onclick="document.querySelector('.mobile-menu').classList.add('open');document.querySelector('.mobile-overlay').classList.add('open')" aria-label="Menu">
      <i class="fa-solid fa-bars"></i>
    </button>
  </div>
</header>

<div class="mobile-overlay" onclick="document.querySelector('.mobile-menu').classList.remove('open');this.classList.remove('open')"></div>
<aside class="mobile-menu">
  <button class="close" onclick="document.querySelector('.mobile-menu').classList.remove('open');document.querySelector('.mobile-overlay').classList.remove('open')"><i class="fa-solid fa-xmark"></i></button>
  <div class="user-card">
    <div class="avatar">{{ $initiale }}</div>
    <div><strong>{{ $nomAffiche }}</strong><small>{{ $estCompte ? $moi->email : t('guest.banner') }}</small></div>
  </div>
  <nav class="menu-list">
    <a href="{{ url('/dashboard') }}"><i class="fa-solid fa-house"></i> {{ t('nav.dashboard') }}</a>
    <a href="{{ route('diagnostic.create') }}"><i class="fa-solid fa-camera"></i> {{ t('nav.new_diag') }}</a>
    <a href="{{ route('plantations.index') }}"><i class="fa-solid fa-tractor"></i> {{ t('nav.plantations') }}</a>
    <a href="{{ route('suivis.index') }}"><i class="fa-solid fa-syringe"></i> {{ t('nav.suivis') }}</a>
    <a href="{{ route('history') }}"><i class="fa-solid fa-clock-rotate-left"></i> {{ t('nav.my_history') }}</a>
    <a href="{{ route('notifications.index') }}"><i class="fa-solid fa-bell"></i> {{ t('nav.notifications') }} @if ($nbNotifs)({{ $nbNotifs }})@endif</a>
    <a href="{{ route('carte') }}"><i class="fa-solid fa-map-location-dot"></i> {{ t('nav.map') }}</a>
    <a href="{{ route('maladies.index') }}"><i class="fa-solid fa-virus"></i> {{ t('nav.diseases') }}</a>
    <a href="{{ route('articles.index') }}"><i class="fa-solid fa-lightbulb"></i> {{ t('nav.articles') }}</a>
    <a href="{{ route('profil') }}"><i class="fa-solid fa-user"></i> {{ t('nav.profile') }}</a>
    @if ($moi?->peutModerer())
      <a href="{{ url('/admin') }}"><i class="fa-solid fa-gauge-high"></i> {{ t('nav.admin') }}</a>
    @endif
    <div style="display:flex;gap:8px;padding:14px 14px 0">
      <a href="{{ route('lang', 'fr') }}" style="flex:1;justify-content:center;border:1px solid var(--border)">🇫🇷 FR</a>
      <a href="{{ route('lang', 'en') }}" style="flex:1;justify-content:center;border:1px solid var(--border)">🇬🇧 EN</a>
    </div>
    @if ($estCompte)
      <form method="post" action="{{ route('logout') }}">@csrf
        <button type="submit" class="logout menu-btn"><i class="fa-solid fa-right-from-bracket"></i> {{ t('nav.logout') }}</button>
      </form>
    @else
      <a href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket"></i> {{ t('nav.login') }}</a>
      <a href="{{ route('register') }}"><i class="fa-solid fa-user-plus"></i> {{ t('nav.register') }}</a>
    @endif
  </nav>
</aside>

<main class="container" style="padding-top:20px;padding-bottom:60px">
  @include('partials.bandeau-visiteur')
  @include('partials.flash')
  @yield('content')
</main>

<nav class="bottom-nav">
  <div class="bottom-nav-inner">
    <a href="{{ url('/dashboard') }}" class="{{ request()->is('dashboard') ? 'active' : '' }}"><i class="fa-solid fa-house"></i><span>{{ t('nav.home') }}</span></a>
    <a href="{{ route('plantations.index') }}" class="{{ request()->is('plantations*', 'cultures*') ? 'active' : '' }}"><i class="fa-solid fa-tractor"></i><span>{{ t('nav.plantations') }}</span></a>
    <a href="{{ route('diagnostic.create') }}" class="center"><i class="fa-solid fa-camera"></i><span>{{ t('nav.scan') }}</span></a>
    <a href="{{ route('carte') }}" class="{{ request()->is('map', 'regions*') ? 'active' : '' }}"><i class="fa-solid fa-map-location-dot"></i><span>{{ t('nav.map_short') }}</span></a>
    <a href="{{ route('notifications.index') }}" class="{{ request()->is('notifications') ? 'active' : '' }}"><i class="fa-solid fa-bell"></i><span>{{ t('nav.notifications') }}</span></a>
  </div>
</nav>

<footer>
  <div class="container">
    <p>{{ t('footer.made') }} <i class="fa-solid fa-heart"></i> {{ t('footer.in_cameroon') }} · <strong>PlantDoc</strong> &copy; {{ date('Y') }}
      · <a href="{{ route('maladies.index') }}">{{ t('nav.diseases') }}</a> · <a href="{{ route('articles.index') }}">{{ t('nav.articles') }}</a> · <a href="{{ route('about') }}">À propos</a></p>
  </div>
</footer>
</div>
<script src="{{ asset('js/app-shell.js') }}"></script>
@include('partials.pwa')
@stack('scripts')
</body>
</html>
