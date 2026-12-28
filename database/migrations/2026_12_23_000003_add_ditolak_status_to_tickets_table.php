<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    /**
     * @var list<string>
     */
    private const OLD_STATUSES = [
        'menunggu_penugasan',
        'dalam_pengerjaan',
        'menunggu_verifikasi',
        'selesai',
    ];

    /**
     * @var list<string>
     */
    private const NEW_STATUSES = [
        'menunggu_penugasan',
        'dalam_pengerjaan',
        'menunggu_verifikasi',
        'selesai',
        'ditolak',
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM `tickets` WHERE Field = 'status'");
            $type = strtolower((string) ($column->Type ?? ''));

            if (str_starts_with($type, 'enum(')) {
                $enumList = implode("', '", self::NEW_STATUSES);
                DB::statement("ALTER TABLE `tickets` MODIFY COLUMN `status` ENUM('{$enumList}') NOT NULL DEFAULT 'menunggu_penugasan'");
            }

            return;
        }

        if ($driver === 'sqlite') {
            $tableSql = (string) (DB::table('sqlite_master')
                ->where('type', 'table')
                ->where('name', 'tickets')
                ->value('sql') ?? '');

            if ($this->sqliteHasStatusCheckConstraint($tableSql) && ! str_contains($tableSql, "'ditolak'")) {
                $this->rebuildSqliteTicketsWithStatuses($tableSql, self::NEW_STATUSES);
            }
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        DB::table('tickets')
            ->where('status', 'ditolak')
            ->update(['status' => 'menunggu_penugasan']);

        DB::table('ticket_status_logs')
            ->where('from_status', 'ditolak')
            ->update(['from_status' => 'menunggu_penugasan']);

        DB::table('ticket_status_logs')
            ->where('to_status', 'ditolak')
            ->update(['to_status' => 'menunggu_penugasan']);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $column = DB::selectOne("SHOW COLUMNS FROM `tickets` WHERE Field = 'status'");
            $type = strtolower((string) ($column->Type ?? ''));

            if (str_starts_with($type, 'enum(')) {
                $enumList = implode("', '", self::OLD_STATUSES);
                DB::statement("ALTER TABLE `tickets` MODIFY COLUMN `status` ENUM('{$enumList}') NOT NULL DEFAULT 'menunggu_penugasan'");
            }

            return;
        }

        if ($driver === 'sqlite') {
            $tableSql = (string) (DB::table('sqlite_master')
                ->where('type', 'table')
                ->where('name', 'tickets')
                ->value('sql') ?? '');

            if ($this->sqliteHasStatusCheckConstraint($tableSql) && str_contains($tableSql, "'ditolak'")) {
                $this->rebuildSqliteTicketsWithStatuses($tableSql, self::OLD_STATUSES);
            }
        }
    }

    private function sqliteHasStatusCheckConstraint(string $tableSql): bool
    {
        return $tableSql !== ''
            && preg_match('/check\s*\(/i', $tableSql) === 1
            && str_contains($tableSql, 'menunggu_penugasan');
    }

    /**
     * @param  list<string>  $statuses
     */
    private function rebuildSqliteTicketsWithStatuses(string $tableSql, array $statuses): void
    {
        $quotedStatuses = implode(', ', array_map(fn (string $status): string => "'{$status}'", $statuses));

        $updatedTableSql = preg_replace_callback(
            '/check\s*\(\s*["`]?status["`]?\s+in\s*\([^)]+\)\s*\)/i',
            fn (): string => "check (\"status\" in ({$quotedStatuses}))",
            $tableSql,
            1
        );

        if (! is_string($updatedTableSql) || $updatedTableSql === $tableSql) {
            return;
        }

        $indexes = DB::table('sqlite_master')
            ->where('type', 'index')
            ->where('tbl_name', 'tickets')
            ->whereNotNull('sql')
            ->pluck('sql')
            ->all();

        $columns = Schema::getColumnListing('tickets');
        $quotedColumns = implode(', ', array_map(fn (string $col): string => "\"{$col}\"", $columns));

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement('DROP TABLE IF EXISTS "_tickets_old"');
            DB::statement('ALTER TABLE "tickets" RENAME TO "_tickets_old"');
            DB::statement($updatedTableSql);
            DB::statement("INSERT INTO \"tickets\" ({$quotedColumns}) SELECT {$quotedColumns} FROM \"_tickets_old\"");
            DB::statement('DROP TABLE "_tickets_old"');

            foreach ($indexes as $indexSql) {
                if (is_string($indexSql) && $indexSql !== '') {
                    DB::statement($indexSql);
                }
            }
        } finally {
            DB::statement('PRAGMA foreign_keys = ON');
        }
    }
};
