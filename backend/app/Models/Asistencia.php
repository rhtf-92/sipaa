<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Asistencia extends Model
{
    use HasFactory;

    protected $fillable = [
        'horario_academico_id',
        'estudiante_id',
        'matricula_id',
        'fecha',
        'estado',
        'observaciones',
        'registrado_por',
    ];

    protected $casts = [
        'fecha' => 'date',
    ];

    public function horarioAcademico()
    {
        return $this->belongsTo(HorarioAcademico::class);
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

    public function scopePresentes($query)
    {
        return $query->where('estado', 'Presente');
    }

    public function scopeAusentes($query)
    {
        return $query->where('estado', 'Ausente');
    }

    public function scopeTardanzas($query)
    {
        return $query->where('estado', 'Tardanza');
    }

    public function scopeJustificadas($query)
    {
        return $query->where('estado', 'Justificado');
    }

    public function scopeFecha($query, $fecha)
    {
        return $query->whereDate('fecha', $fecha);
    }
}
