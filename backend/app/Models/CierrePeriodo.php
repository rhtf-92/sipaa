<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CierrePeriodo extends Model
{
    use HasFactory;

    protected $table = 'cierres_periodo';

    protected $fillable = [
        'periodo_clase_id',
        'programa_estudio_id',
        'ciclo',
        'seccion',
        'fecha_cierre',
        'total_estudiantes',
        'aprobados',
        'desaprobados',
        'retirados',
        'promedio_general',
        'observaciones',
        'estado',
        'cerrado_por',
    ];

    protected $casts = [
        'fecha_cierre' => 'date',
        'ciclo' => 'integer',
        'total_estudiantes' => 'integer',
        'aprobados' => 'integer',
        'desaprobados' => 'integer',
        'retirados' => 'integer',
        'promedio_general' => 'decimal:2',
    ];

    public function periodoClase()
    {
        return $this->belongsTo(PeriodoClase::class);
    }

    public function programaEstudio()
    {
        return $this->belongsTo(ProgramaEstudio::class);
    }

    public function cerradoPor()
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function actas()
    {
        return $this->hasMany(ActaEvaluacion::class, 'cierre_periodo_id');
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeCerrados($query)
    {
        return $query->where('estado', 'Cerrado');
    }

    /**
     * Calcular estadísticas del cierre
     */
    public function calcularEstadisticas(): void
    {
        $notasFinales = NotaFinal::whereHas('matricula', function ($q) {
            $q->where('ciclo', $this->ciclo)
                ->where('seccion', $this->seccion)
                ->whereHas('estudiante', fn($e) => $e->where('programa_estudio_id', $this->programa_estudio_id));
        })
            ->where('periodo_clase_id', $this->periodo_clase_id)
            ->where('cerrado', true)
            ->get();

        $this->total_estudiantes = $notasFinales->count();
        $this->aprobados = $notasFinales->where('situacion', 'Aprobado')->count();
        $this->desaprobados = $notasFinales->where('situacion', 'Desaprobado')->count();
        $this->retirados = $notasFinales->where('situacion', 'Retirado')->count();
        $this->promedio_general = $notasFinales->whereNotNull('nota_final')->avg('nota_final');
        $this->promedio_general = $this->promedio_general !== null ? round($this->promedio_general, 2) : null;
        $this->save();
    }

    /**
     * Accessor: Porcentaje de aprobación
     */
    public function getPorcentajeAprobacionAttribute(): float
    {
        if (!$this->total_estudiantes || (int) $this->total_estudiantes === 0) {
            return 0.0;
        }
        return round(((int) $this->aprobados / (int) $this->total_estudiantes) * 100, 2);
    }
}
