<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromedioCapacidad extends Model
{
    use HasFactory;

    protected $table = 'promedios_capacidad';

    protected $fillable = [
        'matricula_id',
        'unidad_didactica_id',
        'capacidad_id',
        'promedio',
        'evaluaciones_rendidas',
        'evaluaciones_totales',
    ];

    protected $casts = [
        'promedio' => 'decimal:2',
        'evaluaciones_rendidas' => 'integer',
        'evaluaciones_totales' => 'integer',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function capacidad()
    {
        return $this->belongsTo(Capacidad::class);
    }

    /**
     * Recalcular promedio basado en notas
     */
    public function recalcular(): void
    {
        $evaluaciones = Evaluacion::where('capacidad_id', $this->capacidad_id)
            ->where('activo', true)
            ->get();

        $this->evaluaciones_totales = $evaluaciones->count();

        $notas = Nota::where('matricula_id', $this->matricula_id)
            ->whereIn('evaluacion_id', $evaluaciones->pluck('id'))
            ->where('estado', 'Registrada')
            ->whereNotNull('nota')
            ->get();

        $this->evaluaciones_rendidas = $notas->count();
        $this->promedio = $notas->count() > 0 ? round($notas->avg('nota'), 2) : null;
        $this->save();
    }
}
