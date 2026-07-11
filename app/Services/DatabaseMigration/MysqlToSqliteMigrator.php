<?php

namespace App\Services\DatabaseMigration;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Throwable;

class MysqlToSqliteMigrator
{
    private const CHUNK_SIZE = 500;

    private string $sourceConnection = 'mysql_source';

    public function migrate(): void
    {
        $targetConnection = (string) config('database.default');

        $this->assertTargetIsSqlite($targetConnection);
        $this->assertSourceIsReachable();

        info('Recréation du schéma SQLite (migrate:fresh)...');
        DB::disconnect($targetConnection);
        Artisan::call('migrate:fresh', ['--force' => true]);

        $migrateOutput = trim(Artisan::output());
        if ($migrateOutput !== '') {
            info($migrateOutput);
        }

        $tables = $this->getSourceTables();
        info(sprintf('Migration de %d tables MySQL vers SQLite...', count($tables)));

        DB::connection($targetConnection)->statement('PRAGMA busy_timeout = 30000');
        DB::connection($targetConnection)->statement('PRAGMA foreign_keys = OFF');

        try {
            foreach ($tables as $table) {
                $this->copyTable($table, $targetConnection);
            }

            $this->resetAutoIncrements($tables, $targetConnection);
        } finally {
            DB::connection($targetConnection)->statement('PRAGMA foreign_keys = ON');
        }

        info('Migration MySQL → SQLite terminée.');
    }

    private function assertTargetIsSqlite(string $targetConnection): void
    {
        $driver = config("database.connections.{$targetConnection}.driver");

        if ($driver !== 'sqlite') {
            throw new RuntimeException(
                "La connexion par défaut ({$targetConnection}) doit être SQLite, driver actuel : {$driver}."
            );
        }
    }

    private function assertSourceIsReachable(): void
    {
        $database = config('database.connections.mysql_source.database');

        if (empty($database)) {
            throw new RuntimeException('MYSQL_SOURCE_DATABASE non configuré.');
        }

        try {
            DB::connection($this->sourceConnection)->select('SELECT 1');
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Connexion MySQL source impossible : '.$exception->getMessage(),
                0,
                $exception
            );
        }
    }

    /**
     * @return list<string>
     */
    private function getSourceTables(): array
    {
        $database = config('database.connections.mysql_source.database');
        $results = DB::connection($this->sourceConnection)->select('SHOW TABLES');
        $tableKey = 'Tables_in_'.$database;

        return array_map(
            static fn (object $row) => (string) $row->{$tableKey},
            $results
        );
    }

    private function copyTable(string $table, string $targetConnection): void
    {
        $startedAt = microtime(true);

        if (! Schema::connection($targetConnection)->hasTable($table)) {
            info("  [SKIP] {$table} — table absente du schéma SQLite");

            return;
        }

        $sourceColumns = Schema::connection($this->sourceConnection)->getColumnListing($table);
        $targetColumns = Schema::connection($targetConnection)->getColumnListing($table);
        $columns = array_values(array_intersect($targetColumns, $sourceColumns));

        if ($columns === []) {
            throw new RuntimeException("Aucune colonne commune pour la table {$table}.");
        }

        $missingOnTarget = array_diff($sourceColumns, $targetColumns);
        if ($missingOnTarget !== []) {
            info(sprintf(
                '  [WARN] %s — colonnes MySQL absentes de SQLite : %s',
                $table,
                implode(', ', $missingOnTarget)
            ));
        }

        $columnMetadata = $this->getColumnMetadata($table, $targetConnection);

        $totalRows = DB::connection($this->sourceConnection)->table($table)->count();

        if ($totalRows === 0) {
            info(sprintf('  [OK] %s — 0 lignes (%.2fs)', $table, microtime(true) - $startedAt));

            return;
        }

        $copiedRows = 0;
        $buffer = [];

        $sourceQuery = DB::connection($this->sourceConnection)->table($table);

        if (in_array('id', $sourceColumns, true)) {
            $sourceQuery->orderBy('id');
        } else {
            $sourceQuery->orderByRaw('1');
        }

        foreach ($sourceQuery->lazy(self::CHUNK_SIZE) as $row) {
            $rowArray = (array) $row;
            $buffer[] = $this->normalizeRow(
                array_intersect_key($rowArray, array_flip($columns)),
                $columnMetadata
            );

            if (count($buffer) >= self::CHUNK_SIZE) {
                DB::connection($targetConnection)->table($table)->insert($buffer);
                $copiedRows += count($buffer);
                $buffer = [];
            }
        }

        if ($buffer !== []) {
            DB::connection($targetConnection)->table($table)->insert($buffer);
            $copiedRows += count($buffer);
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
    private function resetAutoIncrements(array $tables, string $targetConnection): void
    {
        if (! Schema::connection($targetConnection)->hasTable('sqlite_sequence')) {
            return;
        }

        $grammar = DB::connection($targetConnection)->getQueryGrammar();

        foreach ($tables as $table) {
            if (! Schema::connection($targetConnection)->hasTable($table)) {
                continue;
            }

            $columns = Schema::connection($targetConnection)->getColumnListing($table);

            if (! in_array('id', $columns, true)) {
                continue;
            }

            $wrappedTable = $grammar->wrapTable($table);

            DB::connection($targetConnection)->statement(
                "INSERT OR REPLACE INTO sqlite_sequence (name, seq) SELECT '{$table}', COALESCE(MAX(id), 0) FROM {$wrappedTable}"
            );
        }
    }

    /**
     * @return array<string, object>
     */
    private function getColumnMetadata(string $table, string $targetConnection): array
    {
        $grammar = DB::connection($targetConnection)->getQueryGrammar();
        $wrappedTable = $grammar->wrapTable($table);
        $columns = DB::connection($targetConnection)->select("PRAGMA table_info({$wrappedTable})");

        $metadata = [];

        foreach ($columns as $column) {
            $metadata[$column->name] = $column;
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
            if ($value !== '') {
                continue;
            }

            $column = $columnMetadata[$key] ?? null;

            if ($column === null) {
                continue;
            }

            if ((int) $column->notnull === 0) {
                $row[$key] = null;

                continue;
            }

            if ($column->dflt_value !== null) {
                $row[$key] = trim((string) $column->dflt_value, " '\"");
            }
        }

        return $row;
    }
}
