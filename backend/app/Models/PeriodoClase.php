<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PeriodoClase extends Model
{
    use HasFactory;

    protected $table = 'periodos_clases';

    protected $fillable = [
        'periodo_lectivo_id',
        'nombre',
        'codigo',
        'fecha_inicio',
        'fecha_fin',
        'numero_orden',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio' => 'date',
        'fecha_fin' => 'date',
        'activo' => 'boolean',
        'numero_orden' => 'integer',
    ];

    /**
     * Relación: Pertenece a un periodo lectivo
     */
    public function periodoLectivo()
    {
        return $this->belongsTo(PeriodoLectivo::class);
    }

    /**
     * Relación: Tiene muchos horarios académicos
     */
    public function horariosAcademicos()
    {
        return $this->hasMany(HorarioAcademico::class, 'periodo_clase_id');
    }

    /**
     * Scope para periodos activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para periodos vigentes
     */
    public function scopeVigente($query)
    {
        $now = now();
        return $query->where('fecha_inicio', '<=', $now)
            ->where('fecha_fin', '>=', $now);
    }
}
