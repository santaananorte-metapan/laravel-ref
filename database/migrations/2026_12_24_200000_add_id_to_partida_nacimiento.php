<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Agrega una clave primaria surrogada `id` e índices de búsqueda a
     * `PARTIDA DE NACIMIENTO` (la tabla original de Access no tiene PK).
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE NACIMIENTO`
            ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            ADD PRIMARY KEY (`id`),
            ADD INDEX `nac_nombre_idx`   (`Nombre`),
            ADD INDEX `nac_ape1_idx`     (`PrimerApellido`),
            ADD INDEX `nac_ape2_idx`     (`SegundoApellido`),
            ADD INDEX `nac_fnac_idx`     (`FechaNacimiento`),
            ADD INDEX `nac_muni_idx`     (`IdMunicipio`),
            ADD INDEX `nac_partida_idx`  (`IdMunicipio`, `IdLibro`, `Tomo`, `IdPartida`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `PARTIDA DE NACIMIENTO`
            DROP INDEX `nac_nombre_idx`,
            DROP INDEX `nac_ape1_idx`,
            DROP INDEX `nac_ape2_idx`,
            DROP INDEX `nac_fnac_idx`,
            DROP INDEX `nac_muni_idx`,
            DROP INDEX `nac_partida_idx`,
            DROP PRIMARY KEY,
            DROP COLUMN `id`');
    }
};
