<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `owner_id` is the pemilik (kost owner) who manages this kost.
     * Nullable so existing/admin-created kosts may have no owner yet;
     * nullOnDelete so deleting a pemilik account orphans the kost to
     * admin instead of cascade-deleting the kost and its rooms.
     */
    public function up(): void
    {
        Schema::table('kosts', function (Blueprint $table) {
            $table->foreignId('owner_id')
                ->nullable()
                ->after('id')
                ->index()
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('kosts', function (Blueprint $table) {
                $table->dropForeign(['owner_id']);
            });
        }

        Schema::table('kosts', function (Blueprint $table) {
            $table->dropColumn('owner_id');
        });
    }
};
