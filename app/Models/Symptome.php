<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Symptome extends Model
{
    protected $fillable = ['nom', 'description'];

    public function maladies(): BelongsToMany
    {
        return $this->belongsToMany(Maladie::class, 'maladie_symptome');
    }

    public function diagnostics(): BelongsToMany
    {
        return $this->belongsToMany(Diagnostic::class, 'diagnostic_symptome');
    }
}
