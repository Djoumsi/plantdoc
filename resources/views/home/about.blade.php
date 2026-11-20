@extends('layouts.public')

@section('nude', true)
@section('content')
<!-- HERO -->
<section class="page-hero">
  <div class="container">
    <div class="breadcrumb"><i class="fa-solid fa-leaf"></i> Notre histoire</div>
    <h1>Notre mission : sauver les récoltes du Cameroun</h1>
    <p class="lead">PlantDoc est né d'un constat simple : 70% des Camerounais vivent de l'agriculture, mais des milliers d'hectares sont perdus chaque année faute d'un diagnostic phytosanitaire rapide et fiable.</p>
  </div>
</section>

<!-- MISSION / VISION -->
<section class="section" style="background:#fff">
  <div class="container">
    <div style="text-align:center;max-width:700px;margin:0 auto 20px">
      <div class="eyebrow" style="justify-content:center">Qui sommes-nous</div>
      <h2>Une plateforme pensée pour l'Afrique</h2>
      <p class="sub" style="margin-left:auto;margin-right:auto">Contrairement aux outils génériques importés, PlantDoc est conçu, entraîné et déployé pour les réalités du terrain camerounais.</p>
    </div>

    <div class="mission-vision">
      <div class="mv-card leaf">
        <div class="big-icon"><i class="fa-solid fa-bullseye"></i></div>
        <h3>Notre mission</h3>
        <p>Démocratiser l'accès au diagnostic phytosanitaire intelligent pour tous les petits producteurs camerounais. Permettre à chaque agriculteur, même dans le village le plus reculé, de protéger ses cultures grâce à l'intelligence artificielle.</p>
      </div>
      <div class="mv-card gold">
        <div class="big-icon"><i class="fa-solid fa-eye"></i></div>
        <h3>Notre vision</h3>
        <p>Devenir d'ici 2030 le compagnon numérique de référence des 4 millions d'agriculteurs d'Afrique Centrale, en couvrant les 50 maladies les plus impactantes sur 15 cultures stratégiques, et en réduisant de 40% les pertes post-récolte.</p>
      </div>
    </div>
  </div>
</section>

<!-- IMPACT STATS -->
<section class="impact-stats">
  <div class="container">
    <h2>Notre impact en chiffres</h2>
    <p class="sub">Depuis le lancement de PlantDoc en mai 2026</p>
    <div class="impact-grid">
      <div class="impact-item">
        <div class="ic"><i class="fa-solid fa-users"></i></div>
        <div class="num">1 247</div>
        <div class="lbl">Agriculteurs actifs</div>
      </div>
      <div class="impact-item">
        <div class="ic"><i class="fa-solid fa-microscope"></i></div>
        <div class="num">8 542</div>
        <div class="lbl">Diagnostics réalisés</div>
      </div>
      <div class="impact-item">
        <div class="ic"><i class="fa-solid fa-virus"></i></div>
        <div class="num">15+</div>
        <div class="lbl">Maladies détectées</div>
      </div>
      <div class="impact-item">
        <div class="ic"><i class="fa-solid fa-map-location-dot"></i></div>
        <div class="num">10/10</div>
        <div class="lbl">Régions couvertes</div>
      </div>
    </div>
  </div>
</section>

<!-- VALEURS -->
<section class="section" style="background:var(--bg)">
  <div class="container">
    <div style="text-align:center;max-width:700px;margin:0 auto 50px">
      <div class="eyebrow" style="justify-content:center">Nos valeurs</div>
      <h2>Ce qui nous anime au quotidien</h2>
    </div>

    <div class="values-grid">
      <div class="value-card v1">
        <div class="vic"><i class="fa-solid fa-heart"></i></div>
        <h3>Accessibilité</h3>
        <p>PlantDoc est et restera 100% gratuit pour les agriculteurs. Pas d'abonnement caché.</p>
      </div>
      <div class="value-card v2">
        <div class="vic"><i class="fa-solid fa-seedling"></i></div>
        <h3>Durabilité</h3>
        <p>Nous privilégions toujours les solutions biologiques avant les traitements chimiques.</p>
      </div>
      <div class="value-card v3">
        <div class="vic"><i class="fa-solid fa-handshake"></i></div>
        <h3>Communauté</h3>
        <p>Une plateforme co-construite avec les coopératives agricoles et le MINADER.</p>
      </div>
      <div class="value-card v4">
        <div class="vic"><i class="fa-solid fa-shield-halved"></i></div>
        <h3>Confiance</h3>
        <p>Validation systématique des diagnostics douteux par des experts agronomes diplômés.</p>
      </div>
      <div class="value-card v5">
        <div class="vic"><i class="fa-solid fa-globe"></i></div>
        <h3>Made in Cameroon</h3>
        <p>Conçu, développé et hébergé au Cameroun, par des Camerounais, pour les Camerounais.</p>
      </div>
      <div class="value-card v6">
        <div class="vic"><i class="fa-solid fa-lightbulb"></i></div>
        <h3>Innovation</h3>
        <p>Une équipe qui repousse les limites de l'IA appliquée à l'agriculture tropicale.</p>
      </div>
    </div>
  </div>
</section>

<!-- HISTOIRE -->
<section class="section" style="background:#fff">
  <div class="container">
    <div style="text-align:center;max-width:700px;margin:0 auto 50px">
      <div class="eyebrow" style="justify-content:center">Notre parcours</div>
      <h2>L'histoire de PlantDoc</h2>
    </div>

    <div class="timeline">
      <div class="tl-item">
        <div class="tl-dot">1</div>
        <div class="tl-card">
          <span class="tl-date">Janvier 2026</span>
          <h4>Le constat</h4>
          <p>Lors d'un séjour à Mbalmayo, nous découvrons qu'une famille de producteurs a perdu 80% de sa récolte de cacao faute d'avoir identifié à temps la pourriture brune.</p>
        </div>
      </div>
      <div class="tl-item gold">
        <div class="tl-dot">2</div>
        <div class="tl-card">
          <span class="tl-date">Février 2026</span>
          <h4>L'idée prend forme</h4>
          <p>Naissance du projet PlantDoc dans le cadre d'un mémoire de licence en informatique, avec l'ambition d'utiliser l'IA pour démocratiser le diagnostic phytosanitaire.</p>
        </div>
      </div>
      <div class="tl-item">
        <div class="tl-dot">3</div>
        <div class="tl-card">
          <span class="tl-date">Mars 2026</span>
          <h4>Prototype et premiers tests</h4>
          <p>Première version fonctionnelle avec l'API Claude Vision. Tests sur 200 photos de maladies courantes (cacao, tomate, manioc).</p>
        </div>
      </div>
      <div class="tl-item gold">
        <div class="tl-dot">4</div>
        <div class="tl-card">
          <span class="tl-date">Mai 2026</span>
          <h4>Lancement public</h4>
          <p>Mise en ligne de la plateforme. Partenariats avec 3 coopératives agricoles du Centre et du Sud-Ouest.</p>
        </div>
      </div>
      <div class="tl-item">
        <div class="tl-dot"><i class="fa-solid fa-star" style="font-size:12px"></i></div>
        <div class="tl-card">
          <span class="tl-date">Aujourd'hui</span>
          <h4>Une communauté qui grandit</h4>
          <p>1 247 agriculteurs utilisent PlantDoc dans les 10 régions du Cameroun. Plus de 8 500 diagnostics réalisés avec une précision moyenne de 87%.</p>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ÉQUIPE -->
<section class="section" style="background:var(--bg)">
  <div class="container">
    <div style="text-align:center;max-width:700px;margin:0 auto 50px">
      <div class="eyebrow" style="justify-content:center">L'équipe</div>
      <h2>Les humains derrière PlantDoc</h2>
      <p class="sub" style="margin-left:auto;margin-right:auto">Une équipe pluridisciplinaire qui combine ingénierie logicielle, agronomie et terrain.</p>
    </div>

    <div class="team-grid">
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,var(--leaf-light),var(--leaf-dark))">BV</div>
        <h4>Brayan VINIL</h4>
        <div class="role">Fondateur · Dev</div>
        <p>Étudiant en licence informatique, passionné par l'IA et le développement local.</p>
        <div class="socials">
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#"><i class="fa-brands fa-github"></i></a>
          <a href="#"><i class="fa-solid fa-envelope"></i></a>
        </div>
      </div>
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,var(--gold),var(--earth))">JM</div>
        <h4>Jeanne Mbarga</h4>
        <div class="role">Agronome conseil</div>
        <p>Ingénieure agronome, ancienne du MINADER avec 15 ans de terrain dans le Centre.</p>
        <div class="socials">
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#"><i class="fa-solid fa-envelope"></i></a>
        </div>
      </div>
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,#118ab2,#06d6a0)">PN</div>
        <h4>Paul Ndongo</h4>
        <div class="role">Ambassadeur terrain</div>
        <p>Producteur de cacao à Mbalmayo, formateur des coopératives partenaires.</p>
        <div class="socials">
          <a href="#"><i class="fa-brands fa-whatsapp"></i></a>
          <a href="#"><i class="fa-solid fa-phone"></i></a>
        </div>
      </div>
      <div class="team-card">
        <div class="team-avatar" style="background:linear-gradient(135deg,var(--earth),var(--gold))">AM</div>
        <h4>Aïcha Mohamadou</h4>
        <div class="role">Designer UX</div>
        <p>Designer spécialisée dans les interfaces pour publics à faible littératie numérique.</p>
        <div class="socials">
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
          <a href="#"><i class="fa-brands fa-dribbble"></i></a>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- TECH -->
<section class="section" style="background:#fff">
  <div class="container" style="text-align:center">
    <div class="eyebrow" style="justify-content:center">Technologies utilisées</div>
    <h2>Une stack moderne et fiable</h2>
    <p class="sub" style="margin-left:auto;margin-right:auto">Nous utilisons les meilleures technologies open source et l'IA de pointe pour offrir un service rapide et précis.</p>

    <div class="tech-stack">
      <span class="tech-pill"><i class="fa-brands fa-php"></i> PHP 8.2</span>
      <span class="tech-pill gold"><i class="fa-solid fa-database"></i> MySQL 8</span>
      <span class="tech-pill danger"><i class="fa-brands fa-js"></i> JavaScript</span>
      <span class="tech-pill info"><i class="fa-solid fa-brain"></i> Claude AI Vision</span>
      <span class="tech-pill"><i class="fa-solid fa-mobile-screen"></i> PWA</span>
      <span class="tech-pill gold"><i class="fa-solid fa-shield-halved"></i> HTTPS / Bcrypt</span>
      <span class="tech-pill"><i class="fa-solid fa-server"></i> Apache</span>
      <span class="tech-pill info"><i class="fa-solid fa-cloud-arrow-up"></i> Service Worker</span>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-final">
  <div class="container">
    <h2>Envie de nous rejoindre ?</h2>
    <p>Que vous soyez agriculteur, agronome ou développeur, votre contribution est bienvenue.</p>
    <a href="{{ url('/contact') }}" class="btn">
      <i class="fa-solid fa-envelope"></i> Nous contacter
    </a>
  </div>
</section>

@endsection
