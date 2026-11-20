@extends('layouts.admin', ['title' => 'Diagnostics'])

@section('content')
<div class="actions-row" style="margin:0 0 16px">
  <a href="{{ route('admin.diagnostics') }}" class="btn {{ $statut ? 'btn-secondary' : 'btn-primary' }} btn-sm">Tous</a>
  @foreach (['a_verifier' => 'À vérifier', 'valide' => 'Validés', 'rejete' => 'Rejetés'] as $cle => $libelle)
    <a href="{{ route('admin.diagnostics', ['statut' => $cle]) }}" class="btn {{ $statut === $cle ? 'btn-primary' : 'btn-secondary' }} btn-sm">{{ $libelle }}</a>
  @endforeach
  <a href="{{ route('admin.export') }}" class="btn btn-secondary btn-sm" style="margin-left:auto"><i class="fa-solid fa-file-csv"></i> Export CSV</a>
</div>

<div class="card">
  <div class="table-wrap"><table class="table-simple">
    <thead><tr><th>Photo</th><th>#</th><th>Date</th><th>Utilisateur</th><th>Région</th><th>Résultat</th><th>Conf.</th><th>Validation</th></tr></thead>
    <tbody>
    @forelse ($diagnostics as $d)
      <tr>
        <td>@if ($d->photoUrl())<img src="{{ $d->photoUrl() }}" alt="" style="width:54px;height:54px;object-fit:cover;border-radius:8px" loading="lazy">@endif</td>
        <td><a href="{{ route('diagnostic.show', $d) }}">{{ $d->id }}</a></td>
        <td>{{ $d->date_diagnostic->format('d/m/Y H:i') }}</td>
        <td>{{ $d->utilisateur->nomAffiche() }}@if ($d->utilisateur->estInvite())<br><small class="muted">sans compte</small>@endif</td>
        <td>{{ $d->region?->nom ?? '—' }}</td>
        <td>{{ $d->resultat }}@if ($d->analyseImage?->statut === 'SIMULEE')<br><small class="chip warn">simulation</small>@endif</td>
        <td>{{ (int) $d->taux_confiance }} %</td>
        <td style="min-width:240px">
          <span class="tag tag-{{ $d->statut_validation }}">{{ str_replace('_', ' ', $d->statut_validation) }}</span>
          @if ($d->validateur)<small class="muted">par {{ $d->validateur->nomAffiche() }}</small>@endif
          <form method="post" action="{{ route('admin.diagnostics.valider', $d) }}" style="margin-top:6px">
            @csrf
            <input name="commentaire" value="{{ $d->commentaire_expert }}" placeholder="Commentaire" style="width:100%;padding:6px;border:1px solid var(--border);border-radius:6px">
            <div style="display:flex;gap:6px;margin-top:6px">
              <button name="statut" value="valide" class="btn btn-primary btn-sm"><i class="fa-solid fa-check"></i></button>
              <button name="statut" value="rejete" class="btn btn-secondary btn-sm"><i class="fa-solid fa-xmark"></i></button>
            </div>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="8" class="muted">Aucun diagnostic.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
{{ $diagnostics->links() }}
@endsection
