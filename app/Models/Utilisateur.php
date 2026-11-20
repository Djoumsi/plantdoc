<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Utilisateur de PlantDoc.
 *
 * Un visiteur sans compte est un Utilisateur de rôle UTILISATEUR, sans email ni
 * mot de passe, reconnu par le jeton de son cookie (voir App\Services\Visiteur).
 * creerCompte() le transforme en compte sans perdre ses données.
 */
class Utilisateur extends Authenticatable
{
    protected $table = 'utilisateurs';

    protected $fillable = ['region_id', 'nom', 'email', 'password', 'telephone', 'role', 'langue', 'actif'];

    protected $hidden = ['password', 'remember_token', 'jeton_invite'];

    /** Valeurs par défaut aussi en mémoire (sinon « actif » est nul juste après create()). */
    protected $attributes = ['actif' => true, 'role' => 'UTILISATEUR', 'langue' => 'fr'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'actif' => 'boolean',
            'derniere_connexion' => 'datetime',
        ];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'auteur_id');
    }

    public function plantations(): HasMany
    {
        return $this->hasMany(Plantation::class);
    }

    public function diagnostics(): HasMany
    {
        return $this->hasMany(Diagnostic::class);
    }

    public function suivis(): HasMany
    {
        return $this->hasMany(SuiviTraitement::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class)->latest('date_envoi');
    }

    public function estInvite(): bool
    {
        return $this->email === null;
    }

    public function estAdmin(): bool
    {
        return $this->role === Role::ADMIN;
    }

    public function estExpert(): bool
    {
        return $this->role === Role::EXPERT;
    }

    /** Admin ou expert : peut valider les diagnostics et publier des articles. */
    public function peutModerer(): bool
    {
        return $this->estAdmin() || $this->estExpert();
    }

    public function nomAffiche(): string
    {
        return $this->nom ?: ($this->estInvite() ? 'Visiteur' : (string) $this->email);
    }

    /** Transforme un visiteur en compte (ou crée un compte neuf) en gardant son historique. */
    public function creerCompte(array $infos): self
    {
        $this->fill([
            'nom' => $infos['nom'],
            'email' => strtolower($infos['email']),
            'password' => $infos['password'],
            'telephone' => $infos['telephone'] ?? null,
            'region_id' => $infos['region_id'] ?? $this->region_id,
        ]);
        if ($this->role === null || $this->role === Role::UTILISATEUR) {
            $this->role = Role::AGRICULTEUR;
        }
        $this->jeton_invite = null;
        $this->save();

        return $this;
    }

    public function seConnecter(): void
    {
        $this->forceFill(['derniere_connexion' => now()])->save();
    }

    public function modifierInfos(array $infos): self
    {
        $this->fill(array_intersect_key($infos, array_flip(['nom', 'telephone', 'region_id', 'langue'])))->save();

        return $this;
    }

    public function notificationsNonLues(): int
    {
        return $this->notifications()->where('lue', false)->count();
    }
}
