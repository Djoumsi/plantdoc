@extends('layouts.app', ['title' => t('nav.notifications')])

@section('content')
<div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
  <div>
    <h1><i class="fa-solid fa-bell"></i> {{ t('nav.notifications') }}</h1>
    <p class="subtitle">Rappels de traitement, alertes météo et alertes maladies.</p>
  </div>
  @if ($nbNotifs > 0)
    <form method="post" action="{{ route('notifications.toutLire') }}">@csrf<button class="btn btn-secondary"><i class="fa-solid fa-check-double"></i> Tout marquer comme lu</button></form>
  @endif
</div>

<div class="card" style="padding:0;overflow:hidden">
  @if (! $notifications || $notifications->isEmpty())
    <div class="empty-state"><i class="fa-regular fa-bell-slash"></i><p>Aucune notification.</p></div>
  @else
    @foreach ($notifications as $n)
      <div class="notif-item {{ $n->lue ? '' : 'unread' }}">
        <div class="ic"><i class="fa-solid {{ $n->icone() }}"></i></div>
        <div style="flex:1">
          <div>{{ $n->message }}</div>
          <div class="meta">{{ $n->type->libelle() }} · {{ $n->date_envoi->diffForHumans() }}</div>
        </div>
        @if (! $n->lue || $n->application_traitement_id)
          <form method="post" action="{{ route('notifications.lire', $n) }}">@csrf
            <button class="btn btn-secondary btn-sm">{{ $n->application_traitement_id ? 'Ouvrir' : 'Lu' }}</button>
          </form>
        @endif
      </div>
    @endforeach
  @endif
</div>
@if ($notifications){{ $notifications->links() }}@endif
@endsection
