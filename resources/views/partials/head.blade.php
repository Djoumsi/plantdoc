<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<meta name="theme-color" content="#2d6a4f">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="manifest" href="{{ asset('manifest.json') }}">
<link rel="icon" href="{{ asset('images/icon-192.png') }}">
<link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
<title>{{ $title ?? 'PlantDoc' }} — PlantDoc</title>
<link href="{{ asset('vendor/fonts/inter.css') }}" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/all.min.css') }}">
<link rel="stylesheet" href="{{ asset('css/style.css') }}">
<link rel="stylesheet" href="{{ asset('css/redesign.css') }}">
<link rel="stylesheet" href="{{ asset('css/responsive.css') }}">
<link rel="stylesheet" href="{{ asset('css/pages.css') }}">
<link rel="stylesheet" href="{{ asset('css/app-shell.css') }}">
<link rel="stylesheet" href="{{ asset('css/plantdoc-v2.css') }}">
