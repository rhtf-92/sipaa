<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UnidadDidactica extends Model
{
    use HasFactory;

    protected $table = 'unidades_didacticas';

    protected $fillable = [
        'plan_estudio_id',
        'nombre',
        'codigo',
        'creditos',
        'horas_teoria',
        'horas_practica',
        'ciclo',
        'tipo',
        'activo',
    ];

    protected $casts = [
        'creditos' => 'integer',
        'horas_teoria' => 'integer',
        'horas_practica' => 'integer',
        'ciclo' => 'integer',
        'activo' => 'boolean',
    ];

    /**
     * Relación: Pertenece a un plan de estudio
     */
    public function capacidades()
    {
        return $this->hasMany(Capacidad::class);
    }

    public function planEstudio()
    {
        return $this->belongsTo(PlanEstudio::class);
    }

    /**
     * Relación: Tiene muchos horarios académicos
     */
    public function horariosAcademicos()
    {
        return $this->hasMany(HorarioAcademico::class);
    }

    /**
     * Accessor: Total de horas
     */
    public function getTotalHorasAttribute(): int
    {
        return $this->horas_teoria + $this->horas_practica;
    }

    /**
     * Scope para unidades activas
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para filtrar por ciclo
     */
    public function scopeCiclo($query, int $ciclo)
    {
        return $query->where('ciclo', $ciclo);
    }
}
