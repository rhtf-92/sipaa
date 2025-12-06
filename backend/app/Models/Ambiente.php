<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ambiente extends Model
{
    use HasFactory;

    protected $fillable = [
        'sede_id',
        'nombre',
        'codigo',
        'tipo',
        'aforo',
        'ubicacion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
        'aforo' => 'integer',
    ];

    /**
     * Relación: Un ambiente pertenece a una sede
     */
    public function sede()
    {
        return $this->belongsTo(Sede::class);
    }

    /**
     * Scope para obtener solo ambientes activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para filtrar por tipo
     */
    public function scopeTipo($query, $tipo)
    {
        return $query->where('tipo', $tipo);
    }
}
