<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Agrega clave primaria surrogada `id` e índices de búsqueda a
     * `partida de matrimonio` (la tabla original de Access no tiene PK).
     */
    public function up(): void
    {
        DB::statement('ALTER TABLE `partida de matrimonio`
            ADD COLUMN `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT FIRST,
            ADD PRIMARY KEY (`id`),
            ADD INDEX `mat_novio_idx`    (`NombreNovio`),
            ADD INDEX `mat_apenovio_idx` (`PrimerApellidoNovio`),
            ADD INDEX `mat_novia_idx`    (`NombreNovia`),
            ADD INDEX `mat_apenovia_idx` (`PrimerApellidoNovia`),
            ADD INDEX `mat_fmat_idx`     (`FechaMatrimonio`),
            ADD INDEX `mat_muni_idx`     (`IdMunicipio`),
            ADD INDEX `mat_partida_idx`  (`IdMunicipio`, `IdLibro`, `Tomo`, `IdPartida`)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE `partida de matrimonio`
            DROP INDEX `mat_novio_idx`,
            DROP INDEX `mat_apenovio_idx`,
            DROP INDEX `mat_novia_idx`,
            DROP INDEX `mat_apenovia_idx`,
            DROP INDEX `mat_fmat_idx`,
            DROP INDEX `mat_muni_idx`,
            DROP INDEX `mat_partida_idx`,
            DROP PRIMARY KEY,
            DROP COLUMN `id`');
    }
};
