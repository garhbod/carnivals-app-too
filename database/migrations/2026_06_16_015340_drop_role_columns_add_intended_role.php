<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('team_invitations', function (Blueprint $table) {
            $table->string('intended_role')->nullable()->after('role');
        });

        DB::table('team_invitations')
            ->whereNotNull('role')
            ->update(['intended_role' => DB::raw('role')]);

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropColumn('role');
        });

        Schema::table('team_members', function (Blueprint $table) {
            $table->dropColumn('role');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('team_members', function (Blueprint $table) {
            $table->string('role');
        });

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->string('role')->after('code');
        });

        DB::table('team_invitations')
            ->whereNotNull('intended_role')
            ->update(['role' => DB::raw('intended_role')]);

        Schema::table('team_invitations', function (Blueprint $table) {
            $table->dropColumn('intended_role');
        });
    }
};
