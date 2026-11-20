<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
@include('partials.head')
<style>
.pub-toggle{display:none;background:none;border:none;font-size:22px;color:var(--leaf-dark);cursor:pointer;padding:6px}
.pub-drawer{display:none;position:fixed;top:0;right:-100%;width:75%;max-width:300px;height:100vh;background:#fff;box-shadow:-10px 0 40px rgba(0,0,0,.15);z-index:999;transition:right .3s;padding:30px 24px}
.pub-drawer.open{right:0}
.pub-drawer .close{position:absolute;top:14px;right:14px;background:none;border:none;font-size:22px;color:var(--muted);cursor:pointer}
.pub-drawer a{display:block;padding:14px 0;color:var(--text);text-decoration:none;font-weight:500;font-size:15px;border-bottom:1px solid var(--border)}
.pub-drawer a.btn-primary{background:var(--leaf);color:#fff;text-align:center;border-radius:10px;border:none;margin-top:18px;padding:14px}
.pub-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:998}
.pub-overlay.open{display:block}
@media(max-width:900px){.pub-toggle{display:block}.pub-drawer{display:block}.public-nav .nav-links{display:none}}
</style>
</head>
<body>
@php($estCompte = $moi && ! $moi->estInvite())
<nav class="public-nav">
  <div class="container">
    <a href="{{ url('/') }}" class="brand"><i class="fa-solid fa-seedling"></i> Plant<span>Doc</span></a>
    <div class="nav-links">
      <a href="{{ route('maladies.index') }}">{{ t('nav.diseases') }}</a>
      <a href="{{ route('carte') }}">{{ t('nav.map_short') }}</a>
      <a href="{{ route('articles.index') }}">{{ t('nav.articles') }}</a>
      <a href="{{ route('about') }}">À propos</a>
      @if ($estCompte)
        <a href="{{ url('/dashboard') }}">{{ t('nav.dashboard') }}</a>
      @else
        <a href="{{ route('login') }}">{{ t('nav.login') }}</a>
      @endif
      <a href="{{ route('diagnostic.create') }}" class="btn-primary"><i class="fa-solid fa-camera"></i> {{ t('nav.diagnose') }}</a>
    </div>
    <button class="pub-toggle" onclick="document.querySelector('.pub-drawer').classList.add('open');document.querySelector('.pub-overlay').classList.add('open')"><i class="fa-solid fa-bars"></i></button>
  </div>
</nav>

<div class="pub-overlay" onclick="document.querySelector('.pub-drawer').classList.remove('open');this.classList.remove('open')"></div>
<aside class="pub-drawer">
  <button class="close" onclick="document.querySelector('.pub-drawer').classList.remove('open');document.querySelector('.pub-overlay').classList.remove('open')"><i class="fa-solid fa-xmark"></i></button>
  <a href="{{ url('/') }}"><i class="fa-solid fa-house" style="color:var(--leaf);width:24px"></i> {{ t('nav.home') }}</a>
  <a href="{{ url('/dashboard') }}"><i class="fa-solid fa-table-columns" style="color:var(--leaf);width:24px"></i> {{ t('nav.dashboard') }}</a>
  <a href="{{ route('maladies.index') }}"><i class="fa-solid fa-virus" style="color:var(--leaf);width:24px"></i> {{ t('nav.diseases') }}</a>
  <a href="{{ route('carte') }}"><i class="fa-solid fa-map-location-dot" style="color:var(--leaf);width:24px"></i> {{ t('nav.map') }}</a>
  <a href="{{ route('articles.index') }}"><i class="fa-solid fa-lightbulb" style="color:var(--leaf);width:24px"></i> {{ t('nav.articles') }}</a>
  <a href="{{ route('contact') }}"><i class="fa-solid fa-envelope" style="color:var(--leaf);width:24px"></i> Contact</a>
  @unless ($estCompte)
    <a href="{{ route('login') }}"><i class="fa-solid fa-right-to-bracket" style="color:var(--leaf);width:24px"></i> {{ t('nav.login') }}</a>
  @endunless
  <a href="{{ route('diagnostic.create') }}" class="btn-primary"><i class="fa-solid fa-camera"></i> {{ t('nav.diagnose') }} — sans compte</a>
</aside>

@hasSection('nude')
  @yield('content')
@else
  <main class="container" style="padding-top:24px;padding-bottom:60px">
    @include('partials.flash')
    @yield('content')
  </main>
@endif

<footer>
  <div class="container">
    <p>Fait avec <i class="fa-solid fa-heart"></i> au Cameroun · <strong>PlantDoc</strong> &copy; {{ date('Y') }} · <a href="{{ route('contact') }}">Contact</a></p>
  </div>
</footer>
@include('partials.pwa')
@stack('scripts')
</body>
</html>
