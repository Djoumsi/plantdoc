<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Servi depuis http://localhost/plantdoc via le .htaccess racine (réécriture vers public/) :
// on présente le script comme /plantdoc/index.php pour que Laravel retrouve le préfixe.
// Sans effet quand public/ est la racine web (production).
$dossierScript = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
if (str_ends_with($dossierScript, '/public') && ! str_starts_with($_SERVER['REQUEST_URI'] ?? '', $dossierScript.'/')) {
    $_SERVER['SCRIPT_NAME'] = substr($dossierScript, 0, -strlen('/public')).'/index.php';
    $_SERVER['PHP_SELF'] = $_SERVER['SCRIPT_NAME'];
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
