@extends('layouts.admin', ['title' => 'Utilisateurs'])

@section('content')
<div class="actions-row" style="margin:0 0 16px">
  <a href="{{ route('admin.users') }}" class="btn {{ $voirVisiteurs ? 'btn-secondary' : 'btn-primary' }} btn-sm">Comptes</a>
  <a href="{{ route('admin.users', ['visiteurs' => 1]) }}" class="btn {{ $voirVisiteurs ? 'btn-primary' : 'btn-secondary' }} btn-sm">Comptes + visiteurs sans compte</a>
</div>

<div class="card">
  <div class="table-wrap"><table class="table-simple">
    <thead><tr><th>Utilisateur</th><th>Région</th><th>Diag.</th><th>Rôle</th><th>Statut</th><th>Inscrit</th><th></th></tr></thead>
    <tbody>
    @foreach ($utilisateurs as $u)
      @php($soiMeme = $u->is($moi))
      <tr>
        <td><strong>{{ $u->nomAffiche() }}</strong><br><small class="muted">{{ $u->email ?? 'visiteur sans compte' }}{{ $u->telephone ? ' · '.$u->telephone : '' }}</small></td>
        <td>{{ $u->region?->nom ?? '—' }}</td>
        <td>{{ $u->diagnostics_count }}</td>
        <td>
          @if ($u->estInvite() || $soiMeme)
            {{ $u->role->libelle() }}
          @else
            <form method="post" action="{{ route('admin.users.role', $u) }}">@csrf
              <select name="role" onchange="this.form.submit()" aria-label="Rôle de {{ $u->nomAffiche() }}">
                @foreach ($roles as $r)
                  @continue($r->value === 'UTILISATEUR')
                  <option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->libelle() }}</option>
                @endforeach
              </select>
            </form>
          @endif
        </td>
        <td><span class="chip {{ $u->actif ? '' : 'danger' }}">{{ $u->actif ? 'Actif' : 'Suspendu' }}</span></td>
        <td>{{ $u->created_at?->format('d/m/Y') }}</td>
        <td style="white-space:nowrap">
          @unless ($soiMeme)
            <form method="post" action="{{ route('admin.users.status', $u) }}" class="inline-form">@csrf
              <button class="btn btn-secondary btn-sm" title="{{ $u->actif ? 'Suspendre' : 'Réactiver' }}"><i class="fa-solid {{ $u->actif ? 'fa-user-slash' : 'fa-user-check' }}"></i></button>
            </form>
            <form method="post" action="{{ route('admin.users.delete', $u) }}" class="inline-form" onsubmit="return confirm('Supprimer définitivement cet utilisateur et toutes ses données ?')">@csrf
              <button class="btn btn-secondary btn-sm" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
            </form>
          @endunless
        </td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
{{ $utilisateurs->links() }}
@endsection
