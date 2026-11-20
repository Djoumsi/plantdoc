<!DOCTYPE html>
<html lang="fr">
<head>
@include('partials.head')
</head>
<body>
<div class="admin-shell">
<aside class="admin-side">
  <a href="{{ url('/admin') }}" class="brand"><i class="fa-solid fa-seedling"></i> Plant<span style="color:var(--gold)">Doc</span></a>
  <nav class="admin-menu">
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->is('admin') ? 'active' : '' }}"><i class="fa-solid fa-gauge-high"></i> Tableau de bord</a>
    <a href="{{ route('admin.diagnostics') }}" class="{{ request()->is('admin/diagnostics*') ? 'active' : '' }}"><i class="fa-solid fa-microscope"></i> Diagnostics</a>
    <a href="{{ route('admin.maladies') }}" class="{{ request()->is('admin/maladies*') ? 'active' : '' }}"><i class="fa-solid fa-virus"></i> Catalogue maladies</a>
    <a href="{{ route('admin.articles.index') }}" class="{{ request()->is('admin/articles*') ? 'active' : '' }}"><i class="fa-solid fa-newspaper"></i> Articles & astuces</a>
    @if ($moi?->estAdmin())
      <a href="{{ route('admin.users') }}" class="{{ request()->is('admin/users*') ? 'active' : '' }}"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    @endif
    <a href="{{ url('/dashboard') }}"><i class="fa-solid fa-house"></i> Espace utilisateur</a>
    <form method="post" action="{{ route('logout') }}">@csrf
      <button type="submit" class="admin-logout"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</button>
    </form>
  </nav>
</aside>
<main class="admin-main">
  <div class="admin-topbar">
    <h1>{{ $title ?? 'Administration' }}</h1>
    <div class="user-menu">
      <div class="info" style="text-align:right"><strong>{{ $moi->nomAffiche() }}</strong><small>{{ $moi->role->libelle() }}</small></div>
      <div class="avatar">{{ mb_strtoupper(mb_substr($moi->nomAffiche(), 0, 1)) }}</div>
    </div>
  </div>
  @include('partials.flash')
  @yield('content')
</main>
</div>
@stack('scripts')
</body>
</html>
