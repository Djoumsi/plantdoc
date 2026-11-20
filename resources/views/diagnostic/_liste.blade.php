@if ($diagnostics->isEmpty())
  <div class="empty-state">
    <i class="fa-solid fa-folder-open"></i>
    <p>Aucun diagnostic pour l'instant.</p>
    <a href="{{ route('diagnostic.create') }}" class="btn btn-primary"><i class="fa-solid fa-camera"></i> Lancer mon premier diagnostic</a>
  </div>
@else
  <div class="diag-list">
    @foreach ($diagnostics as $d)
      <a href="{{ route('diagnostic.show', $d) }}" class="diag-item">
        @if ($d->photoUrl())
          <img class="diag-thumb" src="{{ $d->photoUrl() }}" alt="" loading="lazy" style="object-fit:cover">
        @else
          <div class="diag-thumb"><i class="fa-solid fa-seedling"></i></div>
        @endif
        <div class="diag-info">
          <h4>{{ $d->resultat }}</h4>
          <p><i class="fa-regular fa-calendar"></i> {{ $d->date_diagnostic->format('d/m/Y H:i') }}@if ($d->plante) · {{ $d->plante->nom_commun }}@endif</p>
          <div class="diag-tags">
            @if ($d->plante_saine)
              <span class="tag tag-legere"><i class="fa-solid fa-check"></i> Saine</span>
            @else
              <span class="tag tag-{{ $d->gravite }}">{{ ucfirst($d->gravite) }}</span>
            @endif
            <span class="tag tag-confidence"><i class="fa-solid fa-percent"></i> {{ (int) $d->taux_confiance }}</span>
            <span class="tag tag-{{ $d->statut_validation }}">{{ str_replace('_', ' ', $d->statut_validation) }}</span>
          </div>
        </div>
        <i class="fa-solid fa-chevron-right diag-arrow"></i>
      </a>
    @endforeach
  </div>
@endif
