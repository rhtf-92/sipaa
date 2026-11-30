<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('folios', function (Blueprint $table) {
            $table->string('serie', 100)->primary();
            $table->unsignedBigInteger('ultimo');
        });

        $last = [];
        foreach ([
            ['postulantes', 'codigo_postulante', '/^(\d{4})(\d+)$/D', 'postulante'],
            ['constancias', 'codigo', '/^[A-Z]+-(\d{4})-(\d+)$/D', 'constancia'],
            ['actas_evaluacion', 'numero_acta', '/^ACTA-(\d{4})-\d+-(\d+)$/D', 'acta'],
        ] as [$table, $column, $pattern, $kind]) {
            foreach (DB::table($table)->select('id', $column)->lazyById() as $row) {
                if (preg_match($pattern, $row->{$column}, $matches)) {
                    $key = "$kind:$matches[1]";
                    $last[$key] = max($last[$key] ?? 0, (int) $matches[2]);
                }
            }
        }

        foreach (DB::table('estudiantes')->select('id', 'codigo', 'anio_ingreso', 'programa_estudio_id')->lazyById() as $row) {
            $prefix = sprintf('%d%02d', $row->anio_ingreso, $row->programa_estudio_id);
            if (str_starts_with($row->codigo, $prefix) && ctype_digit($suffix = substr($row->codigo, strlen($prefix)))) {
                $key = "estudiante:{$row->anio_ingreso}:{$row->programa_estudio_id}";
                $last[$key] = max($last[$key] ?? 0, (int) $suffix);
            }
        }

        foreach (array_chunk($last, 500, true) as $batch) {
            $rows = [];
            foreach ($batch as $key => $number) {
                $rows[] = ['serie' => $key, 'ultimo' => $number];
            }
            DB::table('folios')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('folios');
    }
};
