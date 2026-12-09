<?php

namespace Tests;

use App\Support\Media\MediaArchive;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    private static ?string $preparedDatabase = null;

    /**
     * Cria a aplicação com um banco de testes próprio deste checkout.
     *
     * Vários checkouts (principal e worktrees) usam o mesmo servidor
     * PostgreSQL de testes. Com um nome de banco único, as execuções
     * simultâneas deixam de apagar as tabelas umas das outras.
     */
    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $connection = $app['config']->get('database.default');
        $settings = $app['config']->get("database.connections.{$connection}");

        if (($settings['driver'] ?? null) !== 'pgsql') {
            return $app;
        }

        $database = $settings['database'].'_'.substr(md5(base_path()), 0, 8);
        $app['config']->set("database.connections.{$connection}.database", $database);

        if (self::$preparedDatabase !== $database) {
            $this->createDatabaseIfMissing($app, $settings, $database);
            self::$preparedDatabase = $database;
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake(MediaArchive::DISK);
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    private function createDatabaseIfMissing(Application $app, array $settings, string $database): void
    {
        $app['config']->set('database.connections.testing_maintenance', [...$settings, 'database' => 'postgres']);
        $maintenance = $app['db']->connection('testing_maintenance');

        try {
            $exists = $maintenance->selectOne('select 1 from pg_database where datname = ?', [$database]) !== null;

            if (! $exists) {
                $maintenance->statement('create database "'.$database.'"');
            }
        } catch (QueryException $exception) {
            // 42P04: outro processo do mesmo checkout criou o banco ao mesmo tempo.
            if ($exception->getCode() !== '42P04') {
                throw $exception;
            }
        } finally {
            $app['db']->purge('testing_maintenance');
        }
    }
}
