<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Clave primaria surrogada `id` e índices a `PARTIDA DE DIVORCIO`. */
    public function up(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE DIVORCIO`
            ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            ADD PRIMARY KEY (`id`),
            ADD INDEX `div_esposo_idx`    (`NombreEsposo`),
            ADD INDEX `div_apeesposo_idx` (`PrimerApellidoEsposo`),
            ADD INDEX `div_esposa_idx`    (`NombreEsposa`),
            ADD INDEX `div_apeesposa_idx` (`PrimerApellidoEsposa`),
            ADD INDEX `div_fsent_idx`     (`FechaSentencia`),
            ADD INDEX `div_muni_idx`      (`IdMunicipio`),
            ADD INDEX `div_partida_idx`   (`IdMunicipio`, `IdLibro`, `Tomo`, `IdPartida`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE DIVORCIO`
            DROP INDEX `div_esposo_idx`,
            DROP INDEX `div_apeesposo_idx`,
            DROP INDEX `div_esposa_idx`,
            DROP INDEX `div_apeesposa_idx`,
            DROP INDEX `div_fsent_idx`,
            DROP INDEX `div_muni_idx`,
            DROP INDEX `div_partida_idx`,
            DROP PRIMARY KEY,
            DROP COLUMN `id`');
    }
};
