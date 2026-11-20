<div style="font-family:Arial,sans-serif;max-width:560px;margin:0 auto;border:1px solid #e5e7eb;border-radius:12px;overflow:hidden">
  <div style="background:linear-gradient(135deg,#2d6a4f,#52b788);padding:22px 28px;color:#fff">
    <span style="font-size:22px;font-weight:800">Plant<span style="color:#f4a261">Doc</span></span>
    <div style="font-size:12px;opacity:.9">Diagnostic phytosanitaire intelligent</div>
  </div>
  <div style="padding:26px 28px;color:#1b4332">
    <h2 style="margin:0 0 14px;font-size:18px">{{ $titre }}</h2>
    <p>Bonjour <strong>{{ $nom }}</strong>,</p>
    @foreach ($lignes as $ligne)
      <p>{!! $ligne !!}</p>
    @endforeach
    <p style="margin-top:22px">
      <a href="{{ $lien }}" style="background:#2d6a4f;color:#fff;text-decoration:none;padding:12px 22px;border-radius:8px;font-weight:600;display:inline-block">{{ $bouton }}</a>
    </p>
  </div>
  <div style="background:#f9fafb;padding:16px 28px;font-size:11px;color:#9ca3af;border-top:1px solid #e5e7eb">
    PlantDoc &copy; {{ date('Y') }} — Au service des agriculteurs camerounais.<br>
    Cet e-mail vous est envoyé automatiquement, merci de ne pas y répondre.
  </div>
</div>
