<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetaAdmision extends Model
{
    use HasFactory;

    protected $table = 'metas_admision';

    protected $fillable = [
        'proceso_admision_id',
        'programa_estudio_id',
        'sede_id',
        'modalidad_admision_id',
        'turno_id',
        'vacantes',
        'vacantes_ocupadas',
        'activo',
    ];

    protected $casts = [
        'vacantes' => 'integer',
        'vacantes_ocupadas' => 'integer',
        'activo' => 'boolean',
    ];

    public function procesoAdmision()
    {
        return $this->belongsTo(ProcesoAdmision::class);
    }

    public function programaEstudio()
    {
        return $this->belongsTo(ProgramaEstudio::class);
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class);
    }

    public function modalidadAdmision()
    {
        return $this->belongsTo(ModalidadAdmision::class);
    }

    public function turno()
    {
        return $this->belongsTo(Turno::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeConVacantes($query)
    {
        return $query->whereRaw('vacantes > vacantes_ocupadas');
    }

    /**
     * Verificar si hay vacantes disponibles
     */
    public function tieneVacantes(): bool
    {
        return $this->vacantes > $this->vacantes_ocupadas;
    }

    /**
     * Obtener vacantes disponibles
     */
    public function getVacantesDisponiblesAttribute(): int
    {
        return max(0, $this->vacantes - $this->vacantes_ocupadas);
    }
}
