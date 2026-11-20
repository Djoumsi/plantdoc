# PlantDoc

Application de diagnostic phytosanitaire par IA pour les agriculteurs camerounais.
**Tous les services sont utilisables sans compte** ; le compte sert seulement à retrouver ses données sur plusieurs appareils et à administrer.

## Stack
- Laravel 13 · PHP 8.3+
- MySQL 8 (InnoDB)
- Claude (vision) pour l'analyse des photos, Open-Meteo pour la météo
- Blade + Vanilla JS, Leaflet, Chart.js, FontAwesome
- WAMP en développement

## Installation (WAMP)

```bash
composer install
cp .env.example .env && php artisan key:generate
# .env : DB_DATABASE=plantdoc_v2, ANTHROPIC_API_KEY, MAIL_* (SMTP Gmail…)
mysql -uroot -e "CREATE DATABASE plantdoc_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate
php artisan storage:link
```

Reprise des données de l'ancien PlantDoc (base `plantdoc`, connexion `legacy` dans `config/database.php`) :

```bash
php artisan plantdoc:importer-ancien   # régions, plantes, maladies (+ symptômes, traitements), comptes, diagnostics, puis saisons et astuces
```

Les photos des anciens diagnostics doivent être copiées dans `storage/app/public/diagnostics/`.
Les mots de passe des comptes existants restent valables.

URL locale : http://localhost/plantdoc (le `.htaccess` racine envoie tout vers `public/`). En production, faire pointer la racine web sur `public/`.

Rappels et alertes météo quotidiens : `php artisan plantdoc:rappels`, planifié à 6 h 30 (`routes/console.php`) — sous Windows, tâche planifiée qui lance `php artisan schedule:run` chaque minute.

## Modèle de données (diagramme de classes)

| Domaine | Tables |
|---|---|
| Référentiel | `regions`, `saisons`, `donnees_meteo`, `plantes`, `photos_plante`, `maladies`, `symptomes`, `traitements`, `maladie_symptome`, `maladie_traitement`, `maladie_regions` |
| Utilisateurs & contenus | `utilisateurs`, `articles`, `article_region`, `article_saison` |
| Exploitation | `plantations`, `cultures`, `activites_culture` |
| Diagnostic | `diagnostics`, `analyses_image`, `diagnostic_symptome` |
| Traitement | `suivis_traitement`, `applications_traitement`, `notifications` |

Enums (`app/Enums`) : `Role`, `TypePhoto`, `NiveauRisque`, `TypeArticle`, `StadeCroissance`, `TypeActivite`, `StatutSuivi`, `StatutApplication`, `TypeNotification`.

Méthodes du diagramme : `Saison::estEnCours()`, `Article::getAstuceDuJour()`, `DonneeMeteo::recupererMeteo()`, `Plantation::ajouterCulture()` / `consulterEtat()`, `SuiviTraitement::planifierApplications()` / `calculerProgression()`, `ApplicationTraitement::marquerEffectuee()`, `Utilisateur::creerCompte()` / `seConnecter()` / `modifierInfos()`.

## Accès sans compte

- À la première action enregistrée (diagnostic, plantation…), l'appareil reçoit un cookie chiffré (2 ans) ; la base n'en garde que l'empreinte SHA-256, sur un `Utilisateur` de rôle `UTILISATEUR` sans email ni mot de passe (`app/Services/Visiteur.php`).
- Créer un compte transforme ce visiteur en compte : rien n'est perdu. Se connecter à un compte existant y rattache les données du visiteur.
- Chaque ressource n'est visible que par son propriétaire (404 sinon) ; admins et experts voient les diagnostics pour les valider.
- Diagnostics limités à 5/heure par adresse IP sans compte, 10/heure avec compte (`RATE_DIAGNOSTIC_INVITE`, `RATE_DIAGNOSTIC_COMPTE`).

## Tests

```bash
php artisan test
```

## Sécurité
- CSRF Laravel sur tous les formulaires, déconnexion en POST
- Mots de passe bcrypt, session régénérée à la connexion, limitation des tentatives
- Contrôle de propriétaire sur chaque ressource, rôles `ADMIN` / `EXPERT` pour l'administration
- Photos validées (type, taille, dimensions) et renommées
- Échappement Blade systématique
