<?php

namespace Database\Seeders;

use App\Services\DatabaseMigration\MysqlToSqliteMigrator;
use Illuminate\Database\Seeder;
use RuntimeException;

class MigrateMysqlToSqliteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! config('database.connections.mysql_source.database')) {
            throw new RuntimeException('MYSQL_SOURCE_DATABASE non configuré.');
        }

        app(MysqlToSqliteMigrator::class)->migrate();
    }
}
