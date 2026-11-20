<?php

namespace App\Services;

use App\Models\Maladie;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Analyse d'une photo de plante par Claude (vision).
 * Sans clé API ou en cas d'erreur, renvoie un résultat simulé marqué comme tel.
 */
class DiagnosticIA
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    /**
     * @return array{ok: bool, diagnostic?: array, simule?: bool, duree_ms?: int, modele?: string, brut?: array, erreur?: string}
     */
    public function analyser(string $cheminAbsolu): array
    {
        $cle = (string) config('services.anthropic.key');
        if ($cle === '' || str_starts_with($cle, 'sk-ant-xxx')) {
            Log::warning('Clé Anthropic absente : diagnostic simulé');

            return $this->simuler('clé API absente');
        }
        if (! is_file($cheminAbsolu)) {
            return ['ok' => false, 'erreur' => 'Image introuvable'];
        }

        $debut = microtime(true);
        try {
            $reponse = $this->client($cle)->post(self::ENDPOINT, $this->requete($cheminAbsolu));
        } catch (Throwable $e) {
            Log::error('Appel Claude impossible', ['message' => $e->getMessage()]);

            return $this->simuler('service IA injoignable');
        }
        $duree = (int) ((microtime(true) - $debut) * 1000);

        if (! $reponse->successful()) {
            Log::error('Appel Claude en erreur', ['status' => $reponse->status(), 'body' => mb_substr($reponse->body(), 0, 500)]);

            return $this->simuler('erreur IA '.$reponse->status());
        }

        $diagnostic = $this->extraireJson((string) data_get($reponse->json(), 'content.0.text', ''));
        if ($diagnostic === null) {
            Log::warning('Réponse Claude illisible');

            return $this->simuler('réponse IA illisible');
        }

        return [
            'ok' => true,
            'diagnostic' => $diagnostic,
            'simule' => false,
            'duree_ms' => $duree,
            'modele' => (string) config('services.anthropic.model'),
            'brut' => $reponse->json(),
        ];
    }

    private function client(string $cle)
    {
        $ca = storage_path('certs/cacert.pem');

        return Http::withHeaders([
            'x-api-key' => $cle,
            'anthropic-version' => '2023-06-01',
        ])->connectTimeout(5)->timeout(60)->withOptions(is_file($ca) ? ['verify' => $ca] : []);
    }

    private function requete(string $chemin): array
    {
        return [
            'model' => config('services.anthropic.model'),
            'max_tokens' => config('services.anthropic.max_tokens'),
            'messages' => [[
                'role' => 'user',
                'content' => [
                    ['type' => 'image', 'source' => [
                        'type' => 'base64',
                        'media_type' => mime_content_type($chemin) ?: 'image/jpeg',
                        'data' => base64_encode((string) file_get_contents($chemin)),
                    ]],
                    ['type' => 'text', 'text' => $this->consigne()],
                ],
            ]],
        ];
    }

    private function consigne(): string
    {
        $catalogue = Maladie::with('plante:id,nom_commun')->get(['nom', 'plante_id'])
            ->map(fn ($m) => '- '.$m->nom.' ('.$m->plante?->nom_commun.')')
            ->implode("\n");

        return <<<PROMPT
Tu es un phytopathologiste expert en agriculture tropicale africaine, spécialisé dans les cultures du Cameroun.

Analyse cette image et identifie si la plante est malade. Réponds UNIQUEMENT en JSON valide, au format strict :

{
  "plante_saine": false,
  "culture_identifiee": "nom de la plante",
  "maladie_nom_commun": "nom français usuel",
  "maladie_nom_scientifique": "nom latin",
  "confiance": 87,
  "gravite": "severe",
  "symptomes_observes": ["symptôme 1", "symptôme 2"],
  "traitement": "traitements biologiques prioritaires, puis chimiques",
  "prevention": "mesures préventives"
}

Règles :
- "confiance" : entier de 0 à 100
- "gravite" : "legere", "moderee" ou "severe"
- "plante_saine" : true si aucun signe de maladie, et alors "maladie_nom_commun" vaut null
- Si la maladie fait partie du catalogue ci-dessous, reprends exactement son nom
- Privilégie les traitements biologiques adaptés au contexte camerounais

Catalogue PlantDoc :
{$catalogue}
PROMPT;
    }

    private function extraireJson(string $texte): ?array
    {
        if (! preg_match('/\{.*\}/s', $texte, $m)) {
            return null;
        }
        $json = json_decode($m[0], true);

        return is_array($json) ? $json : null;
    }

    private function simuler(string $raison): array
    {
        $exemples = [
            ['plante_saine' => false, 'culture_identifiee' => 'Tomate', 'maladie_nom_commun' => 'Mildiou de la tomate',
                'maladie_nom_scientifique' => 'Phytophthora infestans', 'confiance' => 87, 'gravite' => 'severe',
                'symptomes_observes' => ['Taches brun-noir sur feuilles', 'Moisissure blanche au revers'],
                'traitement' => 'Bouillie bordelaise, retrait des feuilles atteintes', 'prevention' => 'Arrosage au pied, paillage'],
            ['plante_saine' => false, 'culture_identifiee' => 'Cacao', 'maladie_nom_commun' => 'Pourriture brune du cacao',
                'maladie_nom_scientifique' => 'Phytophthora megakarya', 'confiance' => 92, 'gravite' => 'severe',
                'symptomes_observes' => ['Taches brunes sur cabosses'],
                'traitement' => 'Élimination des cabosses, fongicide cuprique', 'prevention' => 'Drainage, taille'],
            ['plante_saine' => true, 'culture_identifiee' => 'Manioc', 'maladie_nom_commun' => null, 'confiance' => 95,
                'gravite' => 'legere', 'symptomes_observes' => [], 'traitement' => null, 'prevention' => 'Surveillance continue'],
        ];

        return [
            'ok' => true,
            'diagnostic' => $exemples[array_rand($exemples)],
            'simule' => true,
            'raison_simulation' => $raison,
            'duree_ms' => 0,
            'modele' => 'simulation',
            'brut' => null,
        ];
    }
}
