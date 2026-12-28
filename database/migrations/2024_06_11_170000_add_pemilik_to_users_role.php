<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add the `pemilik` role value.
     *
     * Fresh installs already get all three values from the original
     * create_users migration. This migration exists for databases that
     * were created before `pemilik` existed: on PostgreSQL Laravel's
     * enum is a varchar + check constraint (`users_role_check`), so the
     * constraint has to be replaced. On sqlite this is a no-op (the
     * check constraint there comes from the edited original migration).
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['admin', 'penyewa', 'pemilik']::character varying[]))");
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role::text = ANY (ARRAY['admin', 'penyewa']::character varying[]))");
    }
};
