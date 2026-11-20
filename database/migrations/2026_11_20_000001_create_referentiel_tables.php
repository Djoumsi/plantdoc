<?php

use App\Enums\NiveauRisque;
use App\Enums\TypePhoto;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Référentiel agronomique : Region, Saison, DonneeMeteo, Plante, PhotoPlante,
 * Maladie, Symptome, Traitement et les classes d'association
 * MaladieSymptome, MaladieTraitement, MaladieRegion.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('regions', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80)->unique();
            $table->string('pays', 60)->default('Cameroun');
            $table->string('zone_climatique', 80)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->longText('contour_geo_json')->nullable();
            $table->timestamps();
        });

        // Region 1..1 —a— 1..* Saison
        Schema::create('saisons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->string('nom', 80);
            $table->unsignedTinyInteger('mois_debut');
            $table->unsignedTinyInteger('mois_fin');
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Region 1..1 —enregistre— 0..* DonneeMeteo
        Schema::create('donnees_meteo', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->dateTime('date_releve');
            $table->double('temperature')->nullable();
            $table->double('humidite')->nullable();
            $table->double('precipitation')->nullable();
            $table->double('vitesse_vent')->nullable();
            $table->string('conditions', 120)->nullable();
            $table->string('source', 60)->default('open-meteo');
            $table->timestamps();
            $table->index(['region_id', 'date_releve']);
        });

        Schema::create('plantes', function (Blueprint $table) {
            $table->id();
            $table->string('nom_commun', 80)->unique();
            $table->string('nom_scientifique', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('famille', 80)->nullable();
            $table->string('cycle_culture', 120)->nullable();
            // Présentation (front) — hors diagramme
            $table->string('icone', 40)->nullable();
            $table->string('couleur', 7)->nullable();
            $table->timestamps();
        });

        // Plante 1..1 —peut avoir— 0..* Maladie
        Schema::create('maladies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plante_id')->constrained('plantes')->restrictOnDelete();
            $table->string('nom', 150);
            $table->text('description')->nullable();
            $table->string('gravite', 20)->default('moderee');
            $table->text('conditions_favorables')->nullable();
            // Compléments utiles au catalogue — hors diagramme
            $table->string('nom_scientifique', 150)->nullable();
            $table->string('type_pathologie', 20)->nullable();
            $table->text('prevention')->nullable();
            $table->timestamps();
            $table->index('nom');
        });

        // Plante ◆—illustrée par— 0..* PhotoPlante ; PhotoPlante 0..* —montre— 0..1 Maladie
        Schema::create('photos_plante', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plante_id')->constrained('plantes')->cascadeOnDelete();
            $table->foreignId('maladie_id')->nullable()->constrained('maladies')->nullOnDelete();
            $table->string('url');
            $table->enum('type', TypePhoto::valeurs());
            $table->string('legende')->nullable();
            $table->dateTime('date_ajout')->useCurrent();
            $table->timestamps();
        });

        Schema::create('symptomes', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('traitements', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 150);
            $table->text('description')->nullable();
            $table->string('mode_application', 150)->nullable();
            $table->string('dosage', 150)->nullable();
            $table->unsignedSmallInteger('frequence_jours')->default(7);
            $table->unsignedSmallInteger('duree_jours')->default(21);
            $table->string('source', 150)->nullable();
            $table->timestamps();
        });

        Schema::create('maladie_symptome', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maladie_id')->constrained('maladies')->cascadeOnDelete();
            $table->foreignId('symptome_id')->constrained('symptomes')->cascadeOnDelete();
            $table->unique(['maladie_id', 'symptome_id']);
        });

        Schema::create('maladie_traitement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maladie_id')->constrained('maladies')->cascadeOnDelete();
            $table->foreignId('traitement_id')->constrained('traitements')->cascadeOnDelete();
            $table->unique(['maladie_id', 'traitement_id']);
        });

        // Classe d'association Region —— Maladie, avec Saison « période à risque »
        Schema::create('maladie_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->foreignId('maladie_id')->constrained('maladies')->cascadeOnDelete();
            $table->foreignId('saison_id')->nullable()->constrained('saisons')->nullOnDelete();
            $table->enum('niveau_risque', NiveauRisque::valeurs())->default(NiveauRisque::FAIBLE->value);
            $table->unsignedInteger('nb_signalements')->default(0);
            $table->date('dernier_signalement')->nullable();
            $table->timestamps();
            $table->unique(['region_id', 'maladie_id']);
        });
    }

    public function down(): void
    {
        foreach (['maladie_regions', 'maladie_traitement', 'maladie_symptome', 'traitements', 'symptomes',
            'photos_plante', 'maladies', 'plantes', 'donnees_meteo', 'saisons', 'regions'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
