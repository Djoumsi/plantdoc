<?php

namespace App\Http\Controllers;

use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

/**
 * Profil. Un visiteur peut choisir sa région ; nom, email et mot de passe demandent un compte.
 */
class ProfilController extends Controller
{
    public function show(): View
    {
        $moi = $this->moi();

        return view('profil.index', [
            'moi' => $moi,
            'regions' => Region::orderBy('nom')->get(['id', 'nom']),
            'stats' => [
                'diagnostics' => $moi?->diagnostics()->count() ?? 0,
                'plantations' => $moi?->plantations()->count() ?? 0,
                'suivis' => $moi?->suivis()->count() ?? 0,
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $moi = $this->moiOuVisiteur($request);
        $regles = ['region_id' => ['nullable', 'exists:regions,id'], 'langue' => ['nullable', 'in:fr,en']];
        if (! $moi->estInvite()) {
            $regles += ['nom' => ['required', 'string', 'min:2', 'max:120'], 'telephone' => ['nullable', 'string', 'max:30']];
        }
        $moi->modifierInfos($request->validate($regles));

        return back()->with('success', 'Profil mis à jour.');
    }

    public function password(Request $request): RedirectResponse
    {
        $moi = $this->moi();
        abort_if(! $moi || $moi->estInvite(), 403);
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $moi->forceFill(['password' => Hash::make($request->string('password'))])->save();

        return back()->with('success', 'Mot de passe modifié.');
    }
}
