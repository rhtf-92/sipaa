<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetalleMatricula extends Model
{
    use HasFactory;

    protected $table = 'detalle_matriculas';

    protected $fillable = [
        'matricula_id',
        'unidad_didactica_id',
        'horario_academico_id',
        'numero_vez',
        'estado',
        'observaciones',
    ];

    protected $casts = [
        'numero_vez' => 'integer',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function horarioAcademico()
    {
        return $this->belongsTo(HorarioAcademico::class);
    }

    public function scopeMatriculados($query)
    {
        return $query->where('estado', 'Matriculado');
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', 'Aprobado');
    }

    public function scopeDesaprobados($query)
    {
        return $query->where('estado', 'Desaprobado');
    }
}
