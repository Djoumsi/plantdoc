@extends('layouts.public', ['title' => 'Conseils et actualités'])

@section('content')
<div class="page-header">
  <h1><i class="fa-solid fa-lightbulb"></i> Conseils et actualités</h1>
  <p class="subtitle">Astuces du jour, articles et alertes rédigés par nos agronomes.</p>
</div>

@if ($articles->isEmpty())
  <div class="card empty-state"><i class="fa-solid fa-newspaper"></i><p>Aucun article publié pour le moment.</p></div>
@else
  <div class="grid-cards">
    @foreach ($articles as $a)
      <a href="{{ route('articles.show', $a) }}" class="tile">
        @if ($a->image)<img src="{{ asset('storage/'.$a->image) }}" alt="" style="width:100%;height:150px;object-fit:cover;border-radius:10px;margin-bottom:10px" loading="lazy">@endif
        <span class="chip {{ $a->type->value === 'ALERTE' ? 'danger' : '' }}">{{ $a->type->libelle() }}</span>
        <h3 style="margin-top:8px">{{ $a->titre }}</h3>
        <p class="muted">{{ $a->date_publication?->format('d/m/Y') }} · {{ $a->auteur->nomAffiche() }}</p>
        <p style="font-size:13px">{{ $a->resume(140) }}</p>
      </a>
    @endforeach
  </div>
  {{ $articles->links() }}
@endif
@endsection
