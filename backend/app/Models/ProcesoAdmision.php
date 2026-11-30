<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProcesoAdmision extends Model
{
    use HasFactory;

    protected $table = 'procesos_admision';

    protected $fillable = [
        'periodo_lectivo_id',
        'nombre',
        'codigo',
        'fecha_inicio_inscripcion',
        'fecha_fin_inscripcion',
        'fecha_examen',
        'fecha_publicacion_resultados',
        'estado',
        'activo',
    ];

    protected $casts = [
        'fecha_inicio_inscripcion' => 'date',
        'fecha_fin_inscripcion' => 'date',
        'fecha_examen' => 'date',
        'fecha_publicacion_resultados' => 'date',
        'activo' => 'boolean',
    ];

    public function periodoLectivo()
    {
        return $this->belongsTo(PeriodoLectivo::class);
    }

    public function metasAdmision()
    {
        return $this->hasMany(MetaAdmision::class);
    }

    public function comisiones()
    {
        return $this->hasMany(ComisionAdmision::class);
    }

    public function evaluadores()
    {
        return $this->hasMany(EvaluadorAdmision::class);
    }

    public function programacion()
    {
        return $this->hasMany(ProgramacionAdmision::class);
    }

    public function postulantes()
    {
        return $this->hasMany(Postulante::class);
    }

    public function distribuciones()
    {
        return $this->hasMany(DistribucionEvaluacion::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeEnInscripciones($query)
    {
        $today = now('America/Lima')->toDateString();

        return $query->where('activo', true)->where('estado', 'Inscripciones')
            ->where('fecha_inicio_inscripcion', '<=', $today)->where('fecha_fin_inscripcion', '>=', $today);
    }

    /**
     * Verificar si está en periodo de inscripciones
     */
    public function estaEnInscripciones(): bool
    {
        if (!$this->fecha_inicio_inscripcion || !$this->fecha_fin_inscripcion) {
            return false;
        }

        $hoy = now('America/Lima')->toDateString();
        return $this->activo && $this->estado === 'Inscripciones'
            && $hoy >= $this->fecha_inicio_inscripcion->toDateString()
            && $hoy <= $this->fecha_fin_inscripcion->toDateString();
    }

    /**
     * Obtener total de vacantes
     */
    public function getTotalVacantesAttribute(): int
    {
        return $this->metasAdmision()->sum('vacantes');
    }

    /**
     * Obtener vacantes disponibles
     */
    public function getVacantesDisponiblesAttribute(): int
    {
        return $this->metasAdmision()->sum('vacantes') - $this->metasAdmision()->sum('vacantes_ocupadas');
    }
}
