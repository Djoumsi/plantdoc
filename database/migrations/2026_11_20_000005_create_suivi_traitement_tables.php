<?php

use App\Enums\StatutApplication;
use App\Enums\StatutSuivi;
use App\Enums\TypeNotification;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SuiviTraitement ◆— ApplicationTraitement —déclenche→ Notification.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suivis_traitement', function (Blueprint $table) {
            $table->id();
            // Utilisateur 1..1 —réalise— 0..* SuiviTraitement
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            // SuiviTraitement 0..* —fait suite à— 1..1 Diagnostic
            $table->foreignId('diagnostic_id')->constrained('diagnostics')->cascadeOnDelete();
            // SuiviTraitement 0..* —applique— 1..1 Traitement
            $table->foreignId('traitement_id')->constrained('traitements')->restrictOnDelete();
            $table->date('date_debut');
            $table->date('date_fin')->nullable();
            $table->enum('statut', StatutSuivi::valeurs())->default(StatutSuivi::EN_COURS->value);
            $table->text('observation')->nullable();
            $table->string('evolution', 120)->nullable();
            $table->timestamps();
        });

        // SuiviTraitement ◆—planifie— 1..* ApplicationTraitement
        Schema::create('applications_traitement', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suivi_traitement_id')->constrained('suivis_traitement')->cascadeOnDelete();
            $table->dateTime('date_prevue');
            $table->dateTime('date_effective')->nullable();
            $table->string('dose_appliquee', 120)->nullable();
            $table->enum('statut', StatutApplication::valeurs())->default(StatutApplication::PLANIFIEE->value);
            $table->text('remarque')->nullable();
            $table->string('photo_apres')->nullable();
            $table->timestamps();
            $table->index(['statut', 'date_prevue']);
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            // Utilisateur 1..1 —reçoit— 0..* Notification
            $table->foreignId('utilisateur_id')->constrained('utilisateurs')->cascadeOnDelete();
            // ApplicationTraitement 1..1 —déclenche— 0..* Notification (nul pour les alertes météo/maladie)
            $table->foreignId('application_traitement_id')->nullable()->constrained('applications_traitement')->cascadeOnDelete();
            $table->text('message');
            $table->dateTime('date_envoi');
            $table->enum('type', TypeNotification::valeurs());
            $table->boolean('lue')->default(false);
            $table->timestamps();
            $table->index(['utilisateur_id', 'lue']);
            $table->unique(['application_traitement_id', 'type'], 'notif_application_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('applications_traitement');
        Schema::dropIfExists('suivis_traitement');
    }
};
