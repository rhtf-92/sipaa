<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Nota extends Model
{
    use HasFactory;

    protected $fillable = [
        'evaluacion_id',
        'estudiante_id',
        'matricula_id',
        'nota',
        'observaciones',
        'estado',
        'registrado_por',
        'fecha_registro',
    ];

    protected $casts = [
        'nota' => 'decimal:2',
        'fecha_registro' => 'datetime',
    ];

    public function evaluacion()
    {
        return $this->belongsTo(Evaluacion::class);
    }

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function registrador()
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function scopePendientes($query)
    {
        return $query->where('estado', 'Pendiente');
    }

    public function scopeRegistradas($query)
    {
        return $query->where('estado', 'Registrada');
    }

    /**
     * Verificar si la nota está aprobada
     */
    public function estaAprobada(): bool
    {
        if (!$this->nota)
            return false;
        $notaAprobatoria = $this->evaluacion?->nota_maxima * 0.55; // 11 de 20
        return $this->nota >= $notaAprobatoria;
    }

    /**
     * Accessor: Porcentaje de la nota
     */
    public function getPorcentajeAttribute(): ?float
    {
        if (!$this->nota || !$this->evaluacion)
            return null;
        return round(($this->nota / $this->evaluacion->nota_maxima) * 100, 2);
    }
}
