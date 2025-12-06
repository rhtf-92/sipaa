<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActaEvaluacion extends Model
{
    use HasFactory;

    protected $table = 'actas_evaluacion';

    protected $fillable = [
        'cierre_periodo_id',
        'unidad_didactica_id',
        'docente_id',
        'numero_acta',
        'fecha_generacion',
        'total_matriculados',
        'aprobados',
        'desaprobados',
        'promedio',
        'contenido_json',
        'archivo_pdf',
        'estado',
    ];

    protected $casts = [
        'fecha_generacion' => 'date',
        'total_matriculados' => 'integer',
        'aprobados' => 'integer',
        'desaprobados' => 'integer',
        'promedio' => 'decimal:2',
        'contenido_json' => 'array',
    ];

    public function cierrePeriodo()
    {
        return $this->belongsTo(CierrePeriodo::class, 'cierre_periodo_id');
    }

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    /**
     * Generar número de acta único
     */
    public static function generarNumeroActa(int $cierrePeriodoId, int $unidadDidacticaId): string
    {
        $count = self::whereYear('created_at', now()->year)->count() + 1;
        return sprintf('ACTA-%d-%04d-%04d', now()->year, $cierrePeriodoId, $count);
    }

    /**
     * Generar contenido del acta
     */
    public function generarContenido(): void
    {
        $cierre = $this->cierrePeriodo;

        if (!$cierre) {
            return;
        }

        $notasFinales = NotaFinal::with(['matricula.estudiante'])
            ->where('unidad_didactica_id', $this->unidad_didactica_id)
            ->where('periodo_clase_id', $cierre->periodo_clase_id)
            ->where('cerrado', true)
            ->whereHas('matricula', function ($q) use ($cierre) {
                $q->where('ciclo', $cierre->ciclo)
                    ->where('seccion', $cierre->seccion);
            })
            ->orderBy('matricula_id')
            ->get();

        $contenido = [
            'acta' => $this->numero_acta,
            'unidad_didactica' => $this->unidadDidactica?->nombre ?? '',
            'docente' => $this->docente?->user?->name ?? 'Sin docente',
            'periodo' => $cierre->periodoClase?->nombre ?? '',
            'ciclo' => $cierre->ciclo,
            'seccion' => $cierre->seccion,
            'fecha_generacion' => $this->fecha_generacion?->format('d/m/Y'),
            'estudiantes' => $notasFinales->map(fn($nf) => [
                'codigo' => $nf->matricula?->estudiante?->codigo ?? '',
                'nombre' => $nf->matricula?->estudiante?->nombre_completo ?? '',
                'nota_capacidades' => $nf->nota_capacidades,
                'nota_asistencia' => $nf->nota_asistencia,
                'nota_final' => $nf->nota_final,
                'situacion' => $nf->situacion,
            ])->toArray(),
        ];

        $this->contenido_json = $contenido;
        $this->total_matriculados = $notasFinales->count();
        $this->aprobados = $notasFinales->where('situacion', 'Aprobado')->count();
        $this->desaprobados = $notasFinales->where('situacion', 'Desaprobado')->count();

        $promedio = $notasFinales->whereNotNull('nota_final')->avg('nota_final');
        $this->promedio = $promedio !== null ? round($promedio, 2) : null;
        $this->save();
    }
}
