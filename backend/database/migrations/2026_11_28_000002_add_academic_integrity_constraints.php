<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('actas_evaluacion', function (Blueprint $table) {
            $table->unique(['cierre_periodo_id', 'unidad_didactica_id'], 'acta_por_cierre_y_unidad');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE metas_admision ADD CONSTRAINT meta_vacantes_validas
                CHECK (vacantes >= 0 AND vacantes_ocupadas BETWEEN 0 AND vacantes)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE metas_admision DROP CONSTRAINT meta_vacantes_validas');
        }

        Schema::table('actas_evaluacion', function (Blueprint $table) {
            $table->dropUnique('acta_por_cierre_y_unidad');
        });
    }
};
