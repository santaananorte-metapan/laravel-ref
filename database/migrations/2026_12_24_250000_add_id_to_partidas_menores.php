<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tablas de partidas menores que reciben clave primaria surrogada `id`. */
    private array $tablas = [
        'PARTIDA DE JUICIO',
        'PARTIDA DE REPOSICION',
        'PARTIDA DE UNION NO MATRIMONIAL',
        'PARTIDA DE MODIFICACION',
        'PARTIDA DE ADOPCION',
    ];

    public function up(): void
    {
        foreach ($this->tablas as $t) {
            if (Schema::hasColumn($t, 'id')) continue;
            $idx = substr(md5($t), 0, 8);
            DB::statement("ALTER TABLE `$t`
                ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
                ADD PRIMARY KEY (`id`),
                ADD INDEX `pm_muni_{$idx}` (`IdMunicipio`),
                ADD INDEX `pm_part_{$idx}` (`IdMunicipio`, `IdLibro`, `Tomo`, `IdPartida`)");
        }
    }

    public function down(): void
    {
        foreach ($this->tablas as $t) {
            if (!Schema::hasColumn($t, 'id')) continue;
            $idx = substr(md5($t), 0, 8);
            DB::statement("ALTER TABLE `$t`
                DROP INDEX `pm_muni_{$idx}`,
                DROP INDEX `pm_part_{$idx}`,
                DROP PRIMARY KEY,
                DROP COLUMN `id`");
        }
    }
};
