<?php

namespace App\Console\Commands;

use App\Services\Rappels;
use Illuminate\Console\Command;

class EnvoyerRappels extends Command
{
    protected $signature = 'plantdoc:rappels';

    protected $description = 'Rappels de traitement, applications manquées et alertes météo';

    public function handle(Rappels $rappels): int
    {
        foreach ($rappels->pourTous() as $type => $nombre) {
            $this->line("$type : $nombre");
        }

        return self::SUCCESS;
    }
}
