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
        DB::table('charts')
            ->whereNotIn('user_id', DB::table('users')->select('id'))
            ->delete();

        $userIdColumnType = Schema::getColumnType('users', 'id');

        Schema::table('charts', function (Blueprint $table) use ($userIdColumnType) {
            if (str_contains(strtolower($userIdColumnType), 'bigint')) {
                $table->unsignedBigInteger('user_id')->change();
            } else {
                $table->unsignedInteger('user_id')->change();
            }

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('charts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->integer('user_id')->change();
        });
    }
};
