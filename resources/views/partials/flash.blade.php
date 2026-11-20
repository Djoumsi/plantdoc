@if (session('error'))
  <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> {{ session('error') }}</div>
@endif
@if (session('success'))
  <div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
@endif
@if ($errors->any())
  <div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i>
    <div>@foreach ($errors->all() as $erreur)<div>{{ $erreur }}</div>@endforeach</div>
  </div>
@endif
