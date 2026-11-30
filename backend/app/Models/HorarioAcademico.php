<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HorarioAcademico extends Model
{
    use HasFactory;

    protected $table = 'horarios_academicos';

    protected $fillable = [
        'periodo_clase_id',
        'unidad_didactica_id',
        'docente_id',
        'ambiente_id',
        'turno_id',
        'programa_estudio_id',
        'ciclo',
        'seccion',
        'dia_semana',
        'hora_inicio',
        'hora_fin',
        'capacidad_maxima',
        'activo',
    ];

    protected $casts = [
        'ciclo' => 'integer',
        'capacidad_maxima' => 'integer',
        'activo' => 'boolean',
    ];

    /**
     * Relación: Pertenece a un periodo de clase
     */
    public function asistencias()
    {
        return $this->hasMany(Asistencia::class);
    }

    public function periodoClase()
    {
        return $this->belongsTo(PeriodoClase::class, 'periodo_clase_id');
    }

    /**
     * Relación: Pertenece a una unidad didáctica
     */
    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    /**
     * Relación: Pertenece a un docente
     */
    public function docente()
    {
        return $this->belongsTo(Docente::class);
    }

    /**
     * Relación: Pertenece a un ambiente
     */
    public function ambiente()
    {
        return $this->belongsTo(Ambiente::class);
    }

    /**
     * Relación: Pertenece a un turno
     */
    public function turno()
    {
        return $this->belongsTo(Turno::class);
    }

    /**
     * Relación: Pertenece a un programa de estudio
     */
    public function programaEstudio()
    {
        return $this->belongsTo(ProgramaEstudio::class);
    }

    /**
     * Scope para horarios activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para filtrar por día de la semana
     */
    public function scopeDia($query, string $dia)
    {
        return $query->where('dia_semana', $dia);
    }

    /**
     * Scope para filtrar por docente
     */
    public function scopeDocente($query, int $docenteId)
    {
        return $query->where('docente_id', $docenteId);
    }

    /**
     * Scope para filtrar por ambiente
     */
    public function scopeAmbiente($query, int $ambienteId)
    {
        return $query->where('ambiente_id', $ambienteId);
    }

    /**
     * Verificar si hay conflicto de horario para el docente
     */
    public static function tieneConflictoDocente(int $docenteId, string $dia, string $horaInicio, string $horaFin, ?int $excludeId = null): bool
    {
        $query = self::where('docente_id', $docenteId)
            ->where('dia_semana', $dia)
            ->where('activo', true)
            ->where(function ($q) use ($horaInicio, $horaFin) {
                $q->whereBetween('hora_inicio', [$horaInicio, $horaFin])
                    ->orWhereBetween('hora_fin', [$horaInicio, $horaFin])
                    ->orWhere(function ($q2) use ($horaInicio, $horaFin) {
                        $q2->where('hora_inicio', '<=', $horaInicio)
                            ->where('hora_fin', '>=', $horaFin);
                    });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * Verificar si hay conflicto de horario para el ambiente
     */
    public static function tieneConflictoAmbiente(int $ambienteId, string $dia, string $horaInicio, string $horaFin, ?int $excludeId = null): bool
    {
        $query = self::where('ambiente_id', $ambienteId)
            ->where('dia_semana', $dia)
            ->where('activo', true)
            ->where(function ($q) use ($horaInicio, $horaFin) {
                $q->whereBetween('hora_inicio', [$horaInicio, $horaFin])
                    ->orWhereBetween('hora_fin', [$horaInicio, $horaFin])
                    ->orWhere(function ($q2) use ($horaInicio, $horaFin) {
                        $q2->where('hora_inicio', '<=', $horaInicio)
                            ->where('hora_fin', '>=', $horaFin);
                    });
            });

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }
}
