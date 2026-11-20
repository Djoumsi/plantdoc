<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Copie la base MySQL courante dans un fichier SQLite, pour lancer PlantDoc
 * sur un PC sans WAMP (démonstration depuis une clé USB).
 */
class ExporterSqlite extends Command
{
    protected $signature = 'plantdoc:exporter-sqlite {fichier=database/demo.sqlite}';

    protected $description = 'Exporte la base MySQL vers un fichier SQLite autonome';

    /** Tables techniques qu'il est inutile de copier. */
    private const IGNOREES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function handle(): int
    {
        $fichier = base_path($this->argument('fichier'));
        @unlink($fichier);
        touch($fichier);

        Config::set('database.connections.demo', ['driver' => 'sqlite', 'database' => $fichier, 'prefix' => '', 'foreign_key_constraints' => false]);
        Artisan::call('migrate', ['--database' => 'demo', '--force' => true]);

        $source = DB::connection(config('database.default'));
        $cible = DB::connection('demo');
        $cible->statement('PRAGMA foreign_keys = OFF');

        foreach (Schema::connection('demo')->getTableListing() as $table) {
            $table = str_contains($table, '.') ? substr($table, strrpos($table, '.') + 1) : $table;
            if (in_array($table, self::IGNOREES, true)) {
                continue;
            }
            $lignes = $source->table($table)->get()->map(fn ($l) => (array) $l);
            foreach ($lignes->chunk(200) as $lot) {
                $cible->table($table)->insert($lot->all());
            }
            $this->line(str_pad($table, 26).$lignes->count());
        }

        $this->info('Base SQLite prête : '.$fichier);

        return self::SUCCESS;
    }
}
