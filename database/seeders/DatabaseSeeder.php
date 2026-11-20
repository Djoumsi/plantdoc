<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\TypeArticle;
use App\Models\Article;
use App\Models\Region;
use App\Models\Saison;
use App\Models\Utilisateur;
use Illuminate\Database\Seeder;

/**
 * Données de référence qui n'existaient pas dans l'ancien PlantDoc :
 * saisons agricoles par région et premières astuces / articles.
 * Rejouable (firstOrCreate). Lancé automatiquement par plantdoc:importer-ancien.
 */
class DatabaseSeeder extends Seeder
{
    /** Calendriers agricoles camerounais par zone : [nom, mois début, mois fin, description]. */
    private const CALENDRIERS = [
        'sahel' => [
            ['Saison sèche', 11, 4, 'Harmattan, cultures irriguées et maraîchage de contre-saison.'],
            ['Saison des pluies', 5, 10, 'Semis du mil, du sorgho, du maïs et de l\'arachide.'],
        ],
        'adamaoua' => [
            ['Saison sèche', 11, 3, 'Récoltes et préparation des sols.'],
            ['Saison des pluies', 4, 10, 'Maïs, arachide, igname, pomme de terre.'],
        ],
        'monomodal' => [
            ['Saison sèche', 12, 2, 'Courte saison sèche : récolte du café et du cacao.'],
            ['Saison des pluies', 3, 11, 'Longue saison humide : forte pression des maladies fongiques.'],
        ],
        'bimodal' => [
            ['Grande saison sèche', 12, 2, 'Récolte du cacao, préparation des parcelles.'],
            ['Petite saison des pluies', 3, 6, 'Premier cycle de maïs, arachide et manioc.'],
            ['Petite saison sèche', 7, 8, 'Récoltes du premier cycle.'],
            ['Grande saison des pluies', 9, 11, 'Second cycle ; vigilance pourriture brune du cacao.'],
        ],
    ];

    private const ZONES = [
        'Extrême-Nord' => 'sahel', 'Nord' => 'sahel', 'Adamaoua' => 'adamaoua',
        'Littoral' => 'monomodal', 'Sud-Ouest' => 'monomodal', 'Nord-Ouest' => 'monomodal', 'Ouest' => 'monomodal',
        'Centre' => 'bimodal', 'Sud' => 'bimodal', 'Est' => 'bimodal',
    ];

    public function run(): void
    {
        $this->saisons();
        $this->articles();
    }

    private function saisons(): void
    {
        foreach (Region::all() as $region) {
            foreach (self::CALENDRIERS[self::ZONES[$region->nom] ?? 'bimodal'] as [$nom, $debut, $fin, $description]) {
                Saison::firstOrCreate(['region_id' => $region->id, 'nom' => $nom],
                    ['mois_debut' => $debut, 'mois_fin' => $fin, 'description' => $description]);
            }
        }
    }

    private function articles(): void
    {
        $auteur = Utilisateur::where('role', Role::ADMIN)->orderBy('id')->first();
        if (! $auteur) {
            $this->command?->warn('Aucun administrateur : articles non créés.');

            return;
        }

        $astuces = [
            ['Arrosez au pied, pas sur les feuilles', 'Mouiller le feuillage favorise le mildiou de la tomate. Arrosez au pied, tôt le matin, et paillez le sol pour garder l\'humidité.', null, null, ['Saison sèche', 'Grande saison sèche']],
            ['Récoltez les cabosses malades chaque semaine', 'Une cabosse atteinte de pourriture brune contamine les voisines. Retirez-la, enterrez-la loin de la cacaoyère et taillez pour aérer.', 18, 30, ['Saison des pluies', 'Grande saison des pluies', 'Petite saison des pluies']],
            ['Plantez des boutures de manioc saines', 'La mosaïque africaine se transmet par les boutures et la mouche blanche. Choisissez des boutures sans taches jaunes, de variétés résistantes.', null, null, []],
            ['Protégez vos cultures de la chaleur', 'Au-delà de 35 °C, arrosez le soir et ombragez les jeunes plants. Un paillage de 5 cm réduit fortement l\'évaporation.', 32, null, []],
            ['Faites tourner vos cultures', 'Ne replantez pas tomate, piment ou aubergine au même endroit avant 3 ans : le flétrissement bactérien reste dans le sol.', null, null, []],
            ['Surveillez la rouille du caféier', 'Retournez les feuilles : des taches orange poudreuses dessous signalent la rouille. Aérez, fertilisez et traitez au cuivre tôt.', 18, 28, []],
        ];

        foreach ($astuces as $i => [$titre, $contenu, $min, $max, $saisons]) {
            $article = Article::firstOrCreate(['titre' => $titre], [
                'auteur_id' => $auteur->id,
                'contenu' => $contenu,
                'type' => TypeArticle::ASTUCE_DU_JOUR,
                'date_publication' => now()->subDays(count($astuces) - $i),
                'temp_min' => $min,
                'temp_max' => $max,
                'publie' => true,
            ]);
            if ($saisons && $article->wasRecentlyCreated) {
                $article->saisons()->sync(Saison::whereIn('nom', $saisons)->pluck('id'));
            }
        }

        Article::firstOrCreate(['titre' => 'Bienvenue sur le nouveau PlantDoc'], [
            'auteur_id' => $auteur->id,
            'contenu' => "PlantDoc évolue : vous pouvez désormais diagnostiquer vos plantes, suivre vos plantations et vos traitements sans créer de compte. Créez un compte quand vous le souhaitez pour retrouver vos données sur tous vos appareils.\n\nNouveautés : suivi des traitements avec rappels, météo de votre région, carte des risques par maladie et astuce du jour adaptée à la saison.",
            'type' => TypeArticle::ARTICLE_BLOG,
            'date_publication' => now(),
            'publie' => true,
        ]);
    }
}
