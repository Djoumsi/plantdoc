@extends('layouts.admin', ['title' => 'Catalogue maladies'])

@section('content')
<div class="card">
  <div class="table-wrap"><table class="table-simple">
    <thead><tr><th>Maladie</th><th>Plante</th><th>Type</th><th>Gravité</th><th>Symptômes</th><th>Traitements</th><th>Diagnostics</th></tr></thead>
    <tbody>
    @foreach ($maladies as $m)
      <tr>
        <td><a href="{{ route('maladies.show', $m) }}">{{ $m->nom }}</a><br><small class="muted"><em>{{ $m->nom_scientifique }}</em></small></td>
        <td>{{ $m->plante->nom_commun }}</td>
        <td>{{ ucfirst($m->type_pathologie ?? '—') }}</td>
        <td><span class="tag tag-{{ $m->gravite }}">{{ ucfirst($m->gravite) }}</span></td>
        <td>{{ $m->symptomes_count }}</td>
        <td>{{ $m->traitements_count }}</td>
        <td>{{ $m->diagnostics_count }}</td>
      </tr>
    @endforeach
    </tbody>
  </table></div>
</div>
@endsection
