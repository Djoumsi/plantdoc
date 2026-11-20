<?php

use App\Enums\StadeCroissance;
use App\Enums\TypeActivite;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plantation ◆— Culture ◆— ActiviteCulture.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Utilisateur 1..1 —possède— 0..* Plantation ; Region 1..1 —situe— 0..* Plantation
        Schema::create('plantations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            $table->foreignId('region_id')->constrained('regions')->restrictOnDelete();
            $table->string('nom', 120);
            $table->double('superficie')->nullable()->comment('hectares');
            $table->string('type_sol', 80)->nullable();
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->date('date_creation');
            $table->timestamps();
        });

        // Plantation ◆—contient— 0..* Culture ; Culture 0..* —concerne— 1..1 Plante
        Schema::create('cultures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plantation_id')->constrained('plantations')->cascadeOnDelete();
            $table->foreignId('plante_id')->constrained('plantes')->restrictOnDelete();
            $table->date('date_plantation');
            $table->unsignedInteger('quantite')->default(0);
            $table->enum('stade_croissance', StadeCroissance::valeurs())->default(StadeCroissance::SEMIS->value);
            $table->string('etat_sante', 60)->default('Sain');
            $table->date('date_recolte_prevue')->nullable();
            $table->timestamps();
        });

        // Culture ◆—historique— 0..* ActiviteCulture
        Schema::create('activites_culture', function (Blueprint $table) {
            $table->id();
            $table->foreignId('culture_id')->constrained('cultures')->cascadeOnDelete();
            $table->dateTime('date_activite');
            $table->enum('type', TypeActivite::valeurs());
            $table->text('description')->nullable();
            $table->string('photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activites_culture');
        Schema::dropIfExists('cultures');
        Schema::dropIfExists('plantations');
    }
};
