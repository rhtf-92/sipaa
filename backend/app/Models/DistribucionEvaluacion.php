<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DistribucionEvaluacion extends Model
{
    use HasFactory;

    protected $table = 'distribucion_evaluacion';

    protected $fillable = [
        'proceso_admision_id',
        'postulante_id',
        'ambiente_id',
        'numero_asiento',
        'fecha_evaluacion',
        'hora_inicio',
        'hora_fin',
        'asistio',
    ];

    protected $casts = [
        'fecha_evaluacion' => 'date',
        'numero_asiento' => 'integer',
        'asistio' => 'boolean',
    ];

    public function procesoAdmision()
    {
        return $this->belongsTo(ProcesoAdmision::class);
    }

    public function postulante()
    {
        return $this->belongsTo(Postulante::class);
    }

    public function ambiente()
    {
        return $this->belongsTo(Ambiente::class);
    }

    public function scopeAsistentes($query)
    {
        return $query->where('asistio', true);
    }

    public function scopeAusentes($query)
    {
        return $query->where('asistio', false);
    }

    public function scopePendientes($query)
    {
        return $query->whereNull('asistio');
    }
}
