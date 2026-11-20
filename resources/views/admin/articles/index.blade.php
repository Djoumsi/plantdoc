@extends('layouts.admin', ['title' => 'Articles et astuces'])

@section('content')
<div class="actions-row" style="margin:0 0 16px">
  <a href="{{ route('admin.articles.create') }}" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Nouvel article</a>
</div>
<div class="card">
  <div class="table-wrap"><table class="table-simple">
    <thead><tr><th>Titre</th><th>Type</th><th>Publication</th><th>Auteur</th><th>État</th><th></th></tr></thead>
    <tbody>
    @forelse ($articles as $a)
      <tr>
        <td><a href="{{ route('articles.show', $a) }}">{{ $a->titre }}</a></td>
        <td>{{ $a->type->libelle() }}</td>
        <td>{{ $a->date_publication?->format('d/m/Y H:i') ?? '—' }}</td>
        <td>{{ $a->auteur->nomAffiche() }}</td>
        <td><span class="chip {{ $a->publie ? '' : 'warn' }}">{{ $a->publie ? 'Publié' : 'Brouillon' }}</span></td>
        <td style="white-space:nowrap">
          <a href="{{ route('admin.articles.edit', $a) }}" class="btn btn-secondary btn-sm"><i class="fa-solid fa-pen"></i></a>
          <form method="post" action="{{ route('admin.articles.destroy', $a) }}" class="inline-form" onsubmit="return confirm('Supprimer cet article ?')">
            @csrf @method('DELETE')<button class="btn btn-secondary btn-sm"><i class="fa-solid fa-trash"></i></button>
          </form>
        </td>
      </tr>
    @empty
      <tr><td colspan="6" class="muted">Aucun article.</td></tr>
    @endforelse
    </tbody>
  </table></div>
</div>
{{ $articles->links() }}
@endsection
