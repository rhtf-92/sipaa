<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ResultadoAdmision extends Model
{
    use HasFactory;

    protected $table = 'resultados_admision';

    protected $fillable = [
        'postulante_id',
        'criterio',
        'puntaje_maximo',
        'puntaje_obtenido',
        'observaciones',
    ];

    protected $casts = [
        'puntaje_maximo' => 'decimal:2',
        'puntaje_obtenido' => 'decimal:2',
    ];

    public function postulante()
    {
        return $this->belongsTo(Postulante::class);
    }

    /**
     * Accessor: Porcentaje obtenido
     */
    public function getPorcentajeAttribute(): float
    {
        if ($this->puntaje_maximo == 0)
            return 0;
        return round(($this->puntaje_obtenido / $this->puntaje_maximo) * 100, 2);
    }

    /**
     * Verificar si aprobó el criterio
     */
    public function aprobo(float $porcentajeMinimo = 50): bool
    {
        return $this->porcentaje >= $porcentajeMinimo;
    }
}
