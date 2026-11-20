@extends('layouts.public', ['title' => $article->titre])

@section('content')
<article class="card" style="max-width:820px;margin:0 auto">
  <a href="{{ route('articles.index') }}" class="muted"><i class="fa-solid fa-arrow-left"></i> Tous les conseils</a>
  <h1 style="margin:12px 0 6px;color:var(--leaf-dark)">{{ $article->titre }}</h1>
  <p class="muted">
    <span class="chip {{ $article->type->value === 'ALERTE' ? 'danger' : '' }}">{{ $article->type->libelle() }}</span>
    {{ $article->date_publication?->translatedFormat('j F Y') }} · {{ $article->auteur->nomAffiche() }}
    @unless ($article->publie)<span class="chip warn">Brouillon</span>@endunless
  </p>
  @if ($article->image)<img src="{{ asset('storage/'.$article->image) }}" alt="" style="width:100%;border-radius:12px;margin:14px 0">@endif
  <div style="font-size:16px;line-height:1.75;margin-top:14px">{!! nl2br(e($article->contenu)) !!}</div>

  @if ($article->regions->isNotEmpty() || $article->saisons->isNotEmpty() || $article->temp_min !== null || $article->temp_max !== null)
    <div class="chips" style="display:flex;flex-wrap:wrap;gap:6px;margin-top:20px">
      @foreach ($article->regions as $r)<a href="{{ route('regions.show', $r) }}" class="chip"><i class="fa-solid fa-location-dot"></i> {{ $r->nom }}</a>@endforeach
      @foreach ($article->saisons->unique('nom') as $s)<span class="chip muted"><i class="fa-solid fa-cloud-sun"></i> {{ $s->nom }}</span>@endforeach
      @if ($article->temp_min !== null || $article->temp_max !== null)
        <span class="chip muted"><i class="fa-solid fa-temperature-half"></i> {{ $article->temp_min ?? '…' }}–{{ $article->temp_max ?? '…' }} °C</span>
      @endif
    </div>
  @endif
</article>
@endsection
