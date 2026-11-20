<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Diagnostic, AnalyseImage et DiagnosticSymptome.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diagnostics', function (Blueprint $table) {
            $table->id();
            // Utilisateur 1..1 —effectue— 0..* Diagnostic
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            // Diagnostic 0..* —concerne— 1..1 Plante (nul tant que l'IA n'a pas reconnu la plante)
            $table->foreignId('plante_id')->nullable()->constrained('plantes')->nullOnDelete();
            // Diagnostic 0..* —porte sur— 0..1 Culture
            $table->foreignId('culture_id')->nullable()->constrained('cultures')->nullOnDelete();
            // Diagnostic 0..* —détecte— 0..1 Maladie
            $table->foreignId('maladie_id')->nullable()->constrained('maladies')->nullOnDelete();
            $table->dateTime('date_diagnostic');
            $table->string('resultat', 200);
            $table->double('taux_confiance')->default(0);
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            // Hors diagramme : détail du résultat IA et validation par un expert
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('gravite', 20)->default('inconnue');
            $table->boolean('plante_saine')->default(false);
            $table->string('nom_scientifique', 150)->nullable();
            $table->text('recommandation')->nullable();
            $table->text('prevention')->nullable();
            $table->string('statut_validation', 20)->default('a_verifier');
            $table->foreignId('validateur_id')->nullable()->constrained('utilisateurs')->nullOnDelete();
            $table->text('commentaire_expert')->nullable();
            $table->dateTime('valide_le')->nullable();
            $table->timestamps();
            $table->index('date_diagnostic');
            $table->index('statut_validation');
        });

        // Diagnostic 1..1 —exploite— 0..1 AnalyseImage
        Schema::create('analyses_image', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnostic_id')->unique()->constrained('diagnostics')->cascadeOnDelete();
            $table->string('chemin_image');
            $table->dateTime('date_analyse');
            $table->string('statut', 20)->default('TERMINEE');
            // Hors diagramme : audit de l'appel IA
            $table->string('modele_ia', 80)->nullable();
            $table->unsignedInteger('duree_ms')->nullable();
            $table->json('reponse_brute')->nullable();
            $table->timestamps();
        });

        Schema::create('diagnostic_symptome', function (Blueprint $table) {
            $table->id();
            $table->foreignId('diagnostic_id')->constrained('diagnostics')->cascadeOnDelete();
            $table->foreignId('symptome_id')->constrained('symptomes')->cascadeOnDelete();
            $table->unique(['diagnostic_id', 'symptome_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnostic_symptome');
        Schema::dropIfExists('analyses_image');
        Schema::dropIfExists('diagnostics');
    }
};
