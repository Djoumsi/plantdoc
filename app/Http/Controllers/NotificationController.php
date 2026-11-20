<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\Rappels;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Rappels $rappels): View
    {
        $moi = $this->moi();
        if ($moi) {
            $rappels->pourUtilisateur($moi);
        }

        return view('notifications.index', [
            'notifications' => $moi ? $moi->notifications()->with('application.suivi')->paginate(30) : null,
        ]);
    }

    public function lire(Notification $notification): RedirectResponse
    {
        $this->verifierProprietaire($notification->utilisateur_id);
        $notification->update(['lue' => true]);
        $suivi = $notification->application?->suivi;

        return $suivi ? redirect()->route('suivis.show', $suivi) : back();
    }

    public function toutLire(): RedirectResponse
    {
        $this->moi()?->notifications()->where('lue', false)->update(['lue' => true]);

        return back();
    }
}
