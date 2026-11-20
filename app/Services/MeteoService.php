<?php

namespace App\Services;

use App\Models\DonneeMeteo;
use App\Models\Region;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Météo actuelle des régions via Open-Meteo (gratuit, sans clé).
 * Un relevé est conservé par appel ; on ne rappelle pas l'API plus d'une fois par heure et par région.
 */
class MeteoService
{
    private const FRAICHEUR_MINUTES = 60;

    private const CODES = [
        0 => 'Ciel dégagé', 1 => 'Peu nuageux', 2 => 'Partiellement nuageux', 3 => 'Couvert',
        45 => 'Brouillard', 48 => 'Brouillard givrant', 51 => 'Bruine légère', 53 => 'Bruine', 55 => 'Bruine dense',
        61 => 'Pluie faible', 63 => 'Pluie', 65 => 'Forte pluie', 80 => 'Averses', 81 => 'Averses', 82 => 'Averses violentes',
        95 => 'Orage', 96 => 'Orage avec grêle', 99 => 'Orage violent',
    ];

    public function pourRegion(Region $region): ?DonneeMeteo
    {
        $dernier = $region->derniereMeteo();
        if ($dernier && $dernier->date_releve->gt(now()->subMinutes(self::FRAICHEUR_MINUTES))) {
            return $dernier;
        }
        if ($region->latitude === null || $region->longitude === null) {
            return $dernier;
        }
        // Après un échec (pas d'Internet…), on n'essaie plus pendant 15 min : les pages restent rapides.
        $cleEchec = 'meteo-echec:'.$region->id;
        if (Cache::has($cleEchec)) {
            return $dernier;
        }

        try {
            $reponse = Http::connectTimeout(3)->timeout(6)
                ->withOptions(is_file($ca = storage_path('certs/cacert.pem')) ? ['verify' => $ca] : [])
                ->get(config('services.open_meteo.url'), [
                    'latitude' => $region->latitude,
                    'longitude' => $region->longitude,
                    'current' => 'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m,weather_code',
                    'timezone' => config('app.timezone'),
                ]);
        } catch (Throwable $e) {
            Log::warning('Open-Meteo injoignable', ['region' => $region->nom, 'message' => $e->getMessage()]);
            Cache::put($cleEchec, true, now()->addMinutes(15));

            return $dernier;
        }

        $actuel = $reponse->successful() ? $reponse->json('current') : null;
        if (! is_array($actuel)) {
            Log::warning('Open-Meteo en erreur', ['region' => $region->nom, 'status' => $reponse->status()]);
            Cache::put($cleEchec, true, now()->addMinutes(15));

            return $dernier;
        }

        return $region->donneesMeteo()->create([
            'date_releve' => now(),
            'temperature' => $actuel['temperature_2m'] ?? null,
            'humidite' => $actuel['relative_humidity_2m'] ?? null,
            'precipitation' => $actuel['precipitation'] ?? null,
            'vitesse_vent' => $actuel['wind_speed_10m'] ?? null,
            'conditions' => self::CODES[(int) ($actuel['weather_code'] ?? -1)] ?? 'Variable',
            'source' => 'open-meteo',
        ]);
    }

    /** Message d'alerte si la météo favorise les maladies ou stresse les cultures, sinon null. */
    public function alertePour(DonneeMeteo $meteo): ?string
    {
        $region = $meteo->region->nom;

        return match (true) {
            ($meteo->precipitation ?? 0) >= 10 => "Fortes pluies en cours ($region) : vérifiez le drainage et surveillez les maladies fongiques.",
            ($meteo->humidite ?? 0) >= 85 && ($meteo->temperature ?? 0) >= 18 && ($meteo->temperature ?? 0) <= 30
                => "Humidité élevée ($region, {$meteo->humidite}%) : risque accru de mildiou et de pourriture brune.",
            ($meteo->temperature ?? 0) >= 35 => "Forte chaleur ($region, {$meteo->temperature}°C) : arrosez tôt le matin ou le soir.",
            default => null,
        };
    }
}
