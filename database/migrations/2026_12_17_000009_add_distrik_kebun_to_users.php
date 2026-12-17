<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Distrik & kebun eksplisit pada user, dipakai API sebagai fallback
 * saat dropdown check-in/kunjungan kosong. Isi awal dari kebun_user.
 * Idempoten: aman dijalankan ulang setelah gagal sebagian.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'user_id_distrik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('user_id_distrik')->nullable()->after('user_id_jabatan');
            });
        }
        if (! Schema::hasColumn('users', 'user_id_kebun')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedInteger('user_id_kebun')->nullable()->after('user_id_distrik');
            });
        } else {
            // kebun.kebun_id bertipe int unsigned — samakan supaya FK valid.
            DB::statement('ALTER TABLE users MODIFY user_id_kebun INT UNSIGNED NULL');
        }

        $this->addForeignIfMissing('user_id_distrik', 'distrik', 'distrik_id');
        $this->addForeignIfMissing('user_id_kebun', 'kebun', 'kebun_id');

        foreach (DB::table('kebun_user')->orderBy('id')->get()->groupBy('user_id') as $userId => $rows) {
            $kebunId = $rows->first()->kebun_id;
            $distrikId = DB::table('kebun')->where('kebun_id', $kebunId)->value('kebun_id_distrik');
            DB::table('users')->where('id', $userId)->whereNull('user_id_kebun')->update([
                'user_id_kebun' => $kebunId,
                'user_id_distrik' => $distrikId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['user_id_distrik']);
            $table->dropForeign(['user_id_kebun']);
            $table->dropColumn(['user_id_distrik', 'user_id_kebun']);
        });
    }

    private function addForeignIfMissing(string $column, string $table, string $refColumn): void
    {
        $exists = DB::selectOne(
            'SELECT COUNT(*) as c FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME = ?',
            ['users', $column, $table]
        );
        if ((int) ($exists->c ?? 0) > 0) {
            return;
        }

        Schema::table('users', function (Blueprint $t) use ($column, $table, $refColumn) {
            $t->foreign($column)->references($refColumn)->on($table)->nullOnDelete();
        });
    }
};
