<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Fiche diagnostic #{{ $diag->id }} — PlantDoc</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Segoe UI', Arial, sans-serif; color:#1b4332; background:#eef2f0; padding:24px; }
  .sheet { background:#fff; width:210mm; min-height:297mm; margin:0 auto; padding:18mm 16mm; box-shadow:0 8px 30px rgba(0,0,0,.12); }
  .pdf-head { display:flex; justify-content:space-between; align-items:flex-start; border-bottom:3px solid #52b788; padding-bottom:14px; margin-bottom:22px; }
  .brand { font-size:26px; font-weight:800; color:#1b4332; }
  .brand span { color:#f4a261; }
  .brand small { display:block; font-size:11px; font-weight:500; color:#6b7280; margin-top:2px; }
  .meta { text-align:right; font-size:12px; color:#6b7280; }
  .meta strong { color:#1b4332; }
  .row { display:flex; gap:20px; margin-bottom:22px; }
  .photo { width:58mm; height:58mm; object-fit:cover; border-radius:10px; border:2px solid #e5e7eb; flex-shrink:0; }
  .diag-title { font-size:22px; font-weight:800; margin-bottom:4px; }
  .diag-sci { font-style:italic; color:#6b7280; font-size:13px; margin-bottom:14px; }
  .badge { display:inline-block; padding:5px 14px; border-radius:20px; font-size:12px; font-weight:700; color:#fff; }
  .conf-bar { height:12px; background:#e5e7eb; border-radius:8px; overflow:hidden; margin-top:12px; }
  .conf-fill { height:100%; background:linear-gradient(90deg,#52b788,#2d6a4f); }
  .conf-label { font-size:12px; color:#6b7280; margin:10px 0 4px; display:flex; justify-content:space-between; }
  .block { border:1px solid #e5e7eb; border-left:4px solid #52b788; border-radius:8px; padding:14px 16px; margin-bottom:14px; }
  .block h3 { font-size:14px; margin-bottom:6px; color:#1b4332; }
  .block.warn { border-left-color:#f4a261; }
  .block.danger { border-left-color:#b91c1c; }
  .block p { font-size:13px; line-height:1.6; color:#374151; }
  .footer { margin-top:auto; border-top:1px solid #e5e7eb; padding-top:14px; display:flex; justify-content:space-between; align-items:center; }
  .qr-wrap { text-align:center; }
  .qr-wrap small { display:block; font-size:10px; color:#6b7280; margin-top:4px; }
  .foot-note { font-size:10px; color:#9ca3af; max-width:120mm; line-height:1.5; }
  .toolbar { width:210mm; margin:0 auto 16px; display:flex; gap:10px; justify-content:flex-end; }
  .btn { padding:10px 18px; border-radius:8px; border:none; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:8px; }
  .btn-print { background:#2d6a4f; color:#fff; }
  .btn-back { background:#fff; color:#1b4332; border:1px solid #d1d5db; }
  @media print {
    body { background:#fff; padding:0; }
    .sheet { box-shadow:none; width:auto; min-height:auto; padding:12mm; }
    .toolbar { display:none; }
    @page { size:A4; margin:0; }
  }
</style>
</head>
<body>

<div class="toolbar">
<div class="toolbar">
  <a href="{{ route('diagnostic.show', $diag) }}" class="btn btn-back"><i class="fa-solid fa-arrow-left"></i> Retour</a>
  <button onclick="window.print()" class="btn btn-print"><i class="fa-solid fa-download"></i> Télécharger / Imprimer en PDF</button>
</div>

@php
  $couleur = $diag->gravite === 'severe' ? '#b91c1c' : ($diag->gravite === 'moderee' ? '#b45309' : '#2d6a4f');
@endphp
<div class="sheet">
  <div class="pdf-head">
    <div class="brand">Plant<span>Doc</span><small>Diagnostic phytosanitaire par intelligence artificielle</small></div>
    <div class="meta">Fiche n° <strong>#{{ $diag->id }}</strong><br>{{ $diag->date_diagnostic->format('d/m/Y H:i') }}<br>
      @if ($diag->region){{ $diag->region->nom }}@endif</div>
  </div>

  <div class="row">
    @if ($diag->photoUrl())<img class="photo" src="{{ $diag->photoUrl() }}" alt="">@endif
    <div style="flex:1">
      <div class="diag-title">{{ $diag->resultat }}</div>
      <div class="diag-sci">{{ $diag->nom_scientifique }}{{ $diag->plante ? ' · '.$diag->plante->nom_commun : '' }}</div>
      @unless ($diag->plante_saine)<span class="badge" style="background:{{ $couleur }}">Gravité : {{ ucfirst($diag->gravite) }}</span>@endunless
      <div class="conf-label"><span>Confiance de l'IA</span><strong>{{ (int) $diag->taux_confiance }}%</strong></div>
      <div class="conf-bar"><div class="conf-fill" style="width:{{ (int) $diag->taux_confiance }}%"></div></div>
    </div>
  </div>

  @if ($diag->symptomes->isNotEmpty())
    <div class="block"><h3>Symptômes</h3><p>{{ $diag->symptomes->pluck('nom')->implode(' · ') }}</p></div>
  @endif
  @if ($diag->recommandation)
    <div class="block danger"><h3>Traitement recommandé</h3><p>{!! nl2br(e($diag->recommandation)) !!}</p></div>
  @endif
  @foreach ($diag->maladie?->traitements ?? [] as $t)
    <div class="block"><h3>{{ $t->nom }}</h3><p>{{ $t->description }}</p></div>
  @endforeach
  @if ($diag->prevention)
    <div class="block warn"><h3>Prévention</h3><p>{!! nl2br(e($diag->prevention)) !!}</p></div>
  @endif
  @if ($diag->commentaire_expert)
    <div class="block"><h3>Avis de l'expert</h3><p>{!! nl2br(e($diag->commentaire_expert)) !!}</p></div>
  @endif

  <div class="footer">
    <p class="foot-note">Ce diagnostic est produit automatiquement par une intelligence artificielle et ne remplace pas l'avis d'un agronome. En cas de doute, contactez le poste agricole le plus proche.</p>
  </div>
</div>
</body>
</html>
