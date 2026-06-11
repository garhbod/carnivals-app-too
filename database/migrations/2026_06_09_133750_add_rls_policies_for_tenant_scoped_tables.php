<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * List of tenant-scoped tables that should have RLS enabled.
     *
     * Add new business tables here as they are created. Each must have a
     * `team_id` column referencing `teams(id)`.
     */
    private const TENANT_SCOPED_TABLES = [
        // 'widgets',
        // 'posts',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TENANT_SCOPED_TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");

            DB::statement("
                CREATE POLICY tenant_isolation ON {$table}
                    FOR ALL
                    USING (team_id = current_setting('app.current_team_id', true)::bigint)
                    WITH CHECK (team_id = current_setting('app.current_team_id', true)::bigint)
            ");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::TENANT_SCOPED_TABLES as $table) {
            DB::statement("DROP POLICY IF EXISTS tenant_isolation ON {$table}");

            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY");
        }
    }
};
