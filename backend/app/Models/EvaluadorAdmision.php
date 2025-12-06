<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EvaluadorAdmision extends Model
{
    use HasFactory;

    protected $table = 'evaluadores_admision';

    protected $fillable = [
        'proceso_admision_id',
        'docente_id',
        'tipo_evaluacion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function procesoAdmision()
    {
        return $this->belongsTo(ProcesoAdmision::class);
    }

    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeTipo($query, string $tipo)
    {
        return $query->where('tipo_evaluacion', $tipo);
    }
}
