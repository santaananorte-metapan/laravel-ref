<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Clave primaria surrogada `id` e índices a `PARTIDA DE DEFUNCION`. */
    public function up(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE DEFUNCION`
            ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            ADD PRIMARY KEY (`id`),
            ADD INDEX `def_nombre_idx`  (`Nombre`),
            ADD INDEX `def_ape1_idx`    (`PrimerApellido`),
            ADD INDEX `def_ape2_idx`    (`SegundoApellido`),
            ADD INDEX `def_ffall_idx`   (`FechaFallecimiento`),
            ADD INDEX `def_muni_idx`    (`IdMunicipio`),
            ADD INDEX `def_partida_idx` (`IdMunicipio`, `IdLibro`, `Tomo`, `IdPartida`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE DEFUNCION`
            DROP INDEX `def_nombre_idx`,
            DROP INDEX `def_ape1_idx`,
            DROP INDEX `def_ape2_idx`,
            DROP INDEX `def_ffall_idx`,
            DROP INDEX `def_muni_idx`,
            DROP INDEX `def_partida_idx`,
            DROP PRIMARY KEY,
            DROP COLUMN `id`');
    }
};
