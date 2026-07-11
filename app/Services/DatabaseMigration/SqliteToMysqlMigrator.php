<?php

namespace App\Services\DatabaseMigration;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class SqliteToMysqlMigrator
{
    private const CHUNK_SIZE = 500;

    private string $targetConnection = 'mysql_source';

    public function migrate(): void
    {
        $sourceConnection = (string) config('database.default');

        $this->assertSourceIsSqlite($sourceConnection);
        $this->assertTargetIsReachable();

        info('Recréation du schéma MySQL (migrate:fresh)...');
        DB::disconnect($this->targetConnection);
        Artisan::call('migrate:fresh', [
            '--database' => $this->targetConnection,
            '--force' => true,
        ]);

        $migrateOutput = trim(Artisan::output());
        if ($migrateOutput !== '') {
            info($migrateOutput);
        }

        $tables = $this->getSourceTables($sourceConnection);
        info(sprintf('Migration de %d tables SQLite vers MySQL...', count($tables)));

        DB::connection($sourceConnection)->statement('PRAGMA busy_timeout = 30000');
        DB::connection($this->targetConnection)->statement('SET FOREIGN_KEY_CHECKS=0');

        try {
            foreach ($tables as $table) {
                $this->copyTable($table, $sourceConnection);
            }

            $this->resetAutoIncrements($tables);
        } finally {
            DB::connection($this->targetConnection)->statement('SET FOREIGN_KEY_CHECKS=1');
        }

        info('Migration SQLite → MySQL terminée.');
    }

    private function assertSourceIsSqlite(string $sourceConnection): void
    {
        $driver = config("database.connections.{$sourceConnection}.driver");

        if ($driver !== 'sqlite') {
            throw new RuntimeException(
                "La connexion par défaut ({$sourceConnection}) doit être SQLite, driver actuel : {$driver}."
            );
        }
    }

    private function assertTargetIsReachable(): void
    {
        $database = config('database.connections.mysql_source.database');

        if (empty($database)) {
            throw new RuntimeException('MYSQL_SOURCE_DATABASE non configuré.');
        }

        try {
            DB::connection($this->targetConnection)->select('SELECT 1');
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Connexion MySQL cible impossible : '.$exception->getMessage(),
                0,
                $exception
            );
        }
    }

    /**
     * @return list<string>
     */
    private function getSourceTables(string $sourceConnection): array
    {
        $results = DB::connection($sourceConnection)->select(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"
        );

        return array_map(
            static fn (object $row) => (string) $row->name,
            $results
        );
    }

    private function copyTable(string $table, string $sourceConnection): void
    {
        $startedAt = microtime(true);

        if (! Schema::connection($this->targetConnection)->hasTable($table)) {
            info("  [SKIP] {$table} — table absente du schéma MySQL");

            return;
        }

        $sourceColumns = Schema::connection($sourceConnection)->getColumnListing($table);
        $targetColumns = Schema::connection($this->targetConnection)->getColumnListing($table);
        $columns = array_values(array_intersect($targetColumns, $sourceColumns));

        if ($columns === []) {
            throw new RuntimeException("Aucune colonne commune pour la table {$table}.");
        }

        $missingOnTarget = array_diff($sourceColumns, $targetColumns);
        if ($missingOnTarget !== []) {
            info(sprintf(
                '  [WARN] %s — colonnes SQLite absentes de MySQL : %s',
                $table,
                implode(', ', $missingOnTarget)
            ));
        }

        $columnMetadata = $this->getColumnMetadata($table);

        DB::connection($this->targetConnection)->table($table)->truncate();

        $totalRows = DB::connection($sourceConnection)->table($table)->count();

        if ($totalRows === 0) {
            info(sprintf('  [OK] %s — 0 lignes (%.2fs)', $table, microtime(true) - $startedAt));

            return;
        }

        $copiedRows = 0;

        if (in_array('id', $sourceColumns, true)) {
            DB::connection($sourceConnection)
                ->table($table)
                ->chunkById(self::CHUNK_SIZE, function ($rows) use ($table, $columns, $columnMetadata, &$copiedRows) {
                    $buffer = [];

                    foreach ($rows as $row) {
                        $buffer[] = $this->normalizeRow(
                            array_intersect_key((array) $row, array_flip($columns)),
                            $columnMetadata
                        );
                    }

                    DB::connection($this->targetConnection)->table($table)->insert($buffer);
                    $copiedRows += count($buffer);
                });
        } else {
            DB::connection($sourceConnection)
                ->table($table)
                ->orderByRaw('1')
                ->chunk(self::CHUNK_SIZE, function ($rows) use ($table, $columns, $columnMetadata, &$copiedRows) {
                    $buffer = [];

                    foreach ($rows as $row) {
                        $buffer[] = $this->normalizeRow(
                            array_intersect_key((array) $row, array_flip($columns)),
                            $columnMetadata
                        );
                    }

                    DB::connection($this->targetConnection)->table($table)->insert($buffer);
                    $copiedRows += count($buffer);
                });
        }

        info(sprintf(
            '  [OK] %s — %d/%d lignes (%.2fs)',
            $table,
            $copiedRows,
            $totalRows,
            microtime(true) - $startedAt
        ));
    }

    /**
     * @param  list<string>  $tables
     */
    private function resetAutoIncrements(array $tables): void
    {
        foreach ($tables as $table) {
            if (! Schema::connection($this->targetConnection)->hasTable($table)) {
                continue;
            }

            $columns = Schema::connection($this->targetConnection)->getColumnListing($table);

            if (! in_array('id', $columns, true)) {
                continue;
            }

            $maxId = (int) (DB::connection($this->targetConnection)->table($table)->max('id') ?? 0);

            DB::connection($this->targetConnection)->statement(
                'ALTER TABLE `'.$table.'` AUTO_INCREMENT = '.($maxId + 1)
            );
        }
    }

    /**
     * @return array<string, object>
     */
    private function getColumnMetadata(string $table): array
    {
        $database = config('database.connections.mysql_source.database');
        $columns = DB::connection($this->targetConnection)->select(
            'SELECT COLUMN_NAME, IS_NULLABLE, COLUMN_DEFAULT
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?',
            [$database, $table]
        );

        $metadata = [];

        foreach ($columns as $column) {
            $metadata[$column->COLUMN_NAME] = $column;
        }

        return $metadata;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<string, object>  $columnMetadata
     * @return array<string, mixed>
     */
    private function normalizeRow(array $row, array $columnMetadata): array
    {
        foreach ($row as $key => $value) {
            $column = $columnMetadata[$key] ?? null;

            if ($column === null) {
                continue;
            }

            $isNullable = $column->IS_NULLABLE === 'YES';
            $default = $column->COLUMN_DEFAULT;

            if ($value === '' && $isNullable) {
                $row[$key] = null;

                continue;
            }

            if (($value === '' || $value === null) && ! $isNullable && $default !== null) {
                $row[$key] = $this->parseMysqlDefault($default);
            }
        }

        return $row;
    }

    private function parseMysqlDefault(mixed $default): mixed
    {
        if ($default === null) {
            return null;
        }

        $default = (string) $default;

        if (preg_match("/^'(.*)'$/s", $default, $matches)) {
            return str_replace("''", "'", $matches[1]);
        }

        if (is_numeric($default)) {
            return str_contains($default, '.') ? (float) $default : (int) $default;
        }

        return $default;
    }
}
