<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PlanEstudio extends Model
{
    use HasFactory;

    protected $table = 'planes_estudio';

    protected $fillable = [
        'programa_estudio_id',
        'nombre',
        'codigo',
        'creditos_totales',
        'horas_totales',
        'fecha_aprobacion',
        'resolucion',
        'activo',
    ];

    protected $casts = [
        'fecha_aprobacion' => 'date',
        'activo' => 'boolean',
        'creditos_totales' => 'integer',
        'horas_totales' => 'integer',
    ];

    /**
     * Relación: Un plan pertenece a un programa de estudio
     */
    public function programaEstudio()
    {
        return $this->belongsTo(ProgramaEstudio::class);
    }

    /**
     * Scope para obtener solo planes activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
