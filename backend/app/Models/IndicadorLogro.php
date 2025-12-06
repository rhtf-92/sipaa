<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IndicadorLogro extends Model
{
    use HasFactory;

    protected $table = 'indicadores_logro';

    protected $fillable = [
        'capacidad_id',
        'nombre',
        'codigo',
        'descripcion',
        'peso',
        'orden',
        'activo',
    ];

    protected $casts = [
        'peso' => 'integer',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function capacidad()
    {
        return $this->belongsTo(Capacidad::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }
}
