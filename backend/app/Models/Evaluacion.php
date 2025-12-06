<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Evaluacion extends Model
{
    use HasFactory;

    protected $table = 'evaluaciones';

    protected $fillable = [
        'periodo_clase_id',
        'unidad_didactica_id',
        'capacidad_id',
        'docente_id',
        'nombre',
        'codigo',
        'tipo',
        'fecha_programada',
        'fecha_cierre',
        'nota_maxima',
        'peso',
        'descripcion',
        'estado',
        'activo',
    ];

    protected $casts = [
        'fecha_programada' => 'date',
        'fecha_cierre' => 'date',
        'nota_maxima' => 'decimal:2',
        'peso' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function periodoClase()
    {
        return $this->belongsTo(PeriodoClase::class);
    }

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function capacidad()
    {
        return $this->belongsTo(Capacidad::class);
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    public function notas()
    {
        return $this->hasMany(Nota::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeProgramadas($query)
    {
        return $query->where('estado', 'Programada');
    }

    public function scopeCerradas($query)
    {
        return $query->where('estado', 'Cerrada');
    }

    /**
     * Verificar si la evaluación puede recibir notas
     */
    public function puedeRegistrarNotas(): bool
    {
        return in_array($this->estado, ['Programada', 'EnCurso']);
    }

    /**
     * Calcular promedio de notas
     */
    public function getPromedioAttribute(): ?float
    {
        $promedio = $this->notas()
            ->where('estado', 'Registrada')
            ->whereNotNull('nota')
            ->avg('nota');
        return $promedio ? round($promedio, 2) : null;
    }

    /**
     * Cantidad de notas registradas
     */
    public function getNotasRegistradasAttribute(): int
    {
        return $this->notas()->where('estado', 'Registrada')->count();
    }
}
