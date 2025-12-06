<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sede extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombre',
        'codigo',
        'direccion',
        'telefono',
        'responsable',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /**
     * Relación: Una sede tiene muchos ambientes
     */
    public function ambientes()
    {
        return $this->hasMany(Ambiente::class);
    }

    /**
     * Scope para obtener solo sedes activas
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
