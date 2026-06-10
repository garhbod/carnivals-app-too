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
        // Ensure the super_admin role exists before creating RLS policies.
        // pg_has_role() throws an error if the role doesn't exist, which would
        // break all queries on RLS-enabled tables. The role is for PostgreSQL-level
        // operational/DBA access only — the application never connects as this role.
        DB::statement("
            DO $$ BEGIN
                IF NOT EXISTS (SELECT FROM pg_roles WHERE rolname = 'super_admin') THEN
                    CREATE ROLE super_admin WITH LOGIN BYPASSRLS;
                END IF;
            END $$;
        ");

        foreach (self::TENANT_SCOPED_TABLES as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");

            DB::statement("
                CREATE POLICY tenant_isolation ON {$table}
                    FOR ALL
                    USING (pg_has_role('super_admin', 'MEMBER') OR team_id = current_setting('app.current_team_id', true)::bigint)
                    WITH CHECK (pg_has_role('super_admin', 'MEMBER') OR team_id = current_setting('app.current_team_id', true)::bigint)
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

        DB::statement('DROP ROLE IF EXISTS super_admin');
    }
};
