<?php

namespace Database\Seeders;

use App\Services\DatabaseMigration\SqliteToMysqlMigrator;
use Illuminate\Database\Seeder;
use RuntimeException;

class MigrateSqliteToMysqlSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (config('database.default') !== 'sqlite') {
            throw new RuntimeException(
                'La connexion par défaut doit être sqlite pour migrer vers MySQL.'
            );
        }

        if (! config('database.connections.mysql_source.database')) {
            throw new RuntimeException('MYSQL_SOURCE_DATABASE non configuré.');
        }

        app(SqliteToMysqlMigrator::class)->migrate();
    }
}
