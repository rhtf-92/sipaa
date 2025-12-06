<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramaEstudio extends Model
{
    use HasFactory;

    protected $table = 'programas_estudio';

    protected $fillable = [
        'nombre',
        'codigo',
        'nivel_formativo',
        'resolucion_autorizacion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /**
     * Relación: Un programa tiene muchos planes de estudio
     */
    public function planesEstudio()
    {
        return $this->hasMany(PlanEstudio::class);
    }

    /**
     * Scope para obtener solo programas activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
