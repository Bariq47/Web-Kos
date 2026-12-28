<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // SQLite (used by phpunit) cannot drop foreign keys; dropping and
        // re-adding the column below is enough there. PostgreSQL is the
        // production driver and needs the explicit dropForeign first.
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('kosts', function (Blueprint $table) {
                $table->dropForeign(['rooms_id']);
            });
        }

        Schema::table('kosts', function (Blueprint $table) {
            $table->dropColumn('rooms_id');
        });

        Schema::table('kosts', function (Blueprint $table) {
            $table->foreignId('rooms_id')->nullable()->constrained('rooms')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('kosts', function (Blueprint $table) {
                $table->dropForeign(['rooms_id']);
            });
        }

        Schema::table('kosts', function (Blueprint $table) {
            $table->dropColumn('rooms_id');
        });

        Schema::table('kosts', function (Blueprint $table) {
            $table->foreignId('rooms_id')->constrained('rooms');
        });
    }
};
