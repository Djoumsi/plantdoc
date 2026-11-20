<?php

use App\Enums\Role;
use App\Enums\TypeArticle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Utilisateur (avec accès invité sans compte) et Article (+ cibles Saison / Region).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Utilisateur 0..* —habite— 0..1 Region
        Schema::create('utilisateurs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('region_id')->nullable()->constrained('regions')->nullOnDelete();
            $table->string('nom', 120)->nullable();
            // email / password nuls = visiteur sans compte (role UTILISATEUR)
            $table->string('email')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('telephone', 30)->nullable();
            $table->enum('role', Role::valeurs())->default(Role::UTILISATEUR->value);
            // Hors diagramme : identification du visiteur et administration
            $table->char('jeton_invite', 64)->nullable()->unique()->comment('sha256 du cookie visiteur');
            $table->boolean('actif')->default(true);
            $table->string('langue', 5)->default('fr');
            $table->timestamp('derniere_connexion')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->index('role');
        });

        // Utilisateur 1..1 —rédige— 0..* Article
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('auteur_id')->constrained('utilisateurs')->restrictOnDelete();
            $table->string('titre', 200);
            $table->longText('contenu');
            $table->string('image')->nullable();
            $table->enum('type', TypeArticle::valeurs());
            $table->dateTime('date_publication')->nullable();
            $table->double('temp_min')->nullable()->comment('Article pertinent si la température régionale est >= temp_min');
            $table->double('temp_max')->nullable();
            $table->boolean('publie')->default(false);
            $table->timestamps();
            $table->index(['publie', 'type', 'date_publication']);
        });

        // Article 0..* —cible— 0..* Saison
        Schema::create('article_saison', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('saison_id')->constrained('saisons')->cascadeOnDelete();
            $table->unique(['article_id', 'saison_id']);
        });

        // Article 0..* —cible— 0..* Region
        Schema::create('article_region', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('regions')->cascadeOnDelete();
            $table->unique(['article_id', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_region');
        Schema::dropIfExists('article_saison');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('utilisateurs');
    }
};
