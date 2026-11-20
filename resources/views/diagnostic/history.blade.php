@extends('layouts.app', ['title' => t('nav.my_history')])

@section('content')
<div class="page-header">
  <h1><i class="fa-solid fa-clock-rotate-left"></i> {{ t('nav.my_history') }}</h1>
  <p class="subtitle">{{ $diagnostics?->total() ?? 0 }} diagnostic(s) au total</p>
</div>

<div class="card">
  @include('diagnostic._liste', ['diagnostics' => $diagnostics ?? collect()])
</div>
@if ($diagnostics)
  {{ $diagnostics->links() }}
@endif
@endsection
