<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramacionAdmision extends Model
{
    use HasFactory;

    protected $table = 'programacion_admision';

    protected $fillable = [
        'proceso_admision_id',
        'actividad',
        'descripcion',
        'fecha_inicio',
        'fecha_fin',
        'hora_inicio',
        'hora_fin',
        'lugar',
        'responsable',
        'orden',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function procesoAdmision()
    {
        return $this->belongsTo(ProcesoAdmision::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeOrdenado($query)
    {
        return $query->orderBy('orden')->orderBy('fecha_inicio');
    }

    /**
     * Verificar si la actividad está vigente
     */
    public function estaVigente(): bool
    {
        if (!$this->fecha_inicio || !$this->fecha_fin) {
            return false;
        }

        $hoy = now()->toDateString();
        return $hoy >= $this->fecha_inicio->toDateString()
            && $hoy <= $this->fecha_fin->toDateString();
    }
}
