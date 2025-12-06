<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Postulante extends Model
{
    use HasFactory;

    protected $fillable = [
        'proceso_admision_id',
        'programa_estudio_id',
        'sede_id',
        'modalidad_admision_id',
        'turno_id',
        'numero_documento',
        'tipo_documento',
        'apellido_paterno',
        'apellido_materno',
        'nombres',
        'fecha_nacimiento',
        'sexo',
        'email',
        'telefono',
        'direccion',
        'distrito',
        'provincia',
        'departamento',
        'colegio_procedencia',
        'anio_egreso',
        'codigo_postulante',
        'canal_registro',
        'estado',
        'puntaje_examen',
        'orden_merito',
        'observaciones',
        'activo',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'puntaje_examen' => 'decimal:2',
        'orden_merito' => 'integer',
        'anio_egreso' => 'integer',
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

    public function distribucionEvaluacion()
    {
        return $this->hasOne(DistribucionEvaluacion::class);
    }

    public function resultados()
    {
        return $this->hasMany(ResultadoAdmision::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeIngresantes($query)
    {
        return $query->where('estado', 'Ingresante');
    }

    public function scopeAprobados($query)
    {
        return $query->where('estado', 'Aprobado');
    }

    /**
     * Accessor: Nombre completo
     */
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellido_paterno} {$this->apellido_materno}, {$this->nombres}";
    }

    /**
     * Accessor: Nombre corto
     */
    public function getNombreCortoAttribute(): string
    {
        return "{$this->apellido_paterno} {$this->nombres}";
    }

    /**
     * Generar código de postulante único
     */
    public static function generarCodigo(int $procesoId): string
    {
        $count = self::where('proceso_admision_id', $procesoId)->count() + 1;
        $proceso = ProcesoAdmision::find($procesoId);
        $year = $proceso?->fecha_inicio_inscripcion?->year ?? now()->year;
        return sprintf('%d%05d', $year, $count);
    }

    /**
     * Calcular puntaje total de resultados
     */
    public function calcularPuntajeTotal(): float
    {
        return $this->resultados()->sum('puntaje_obtenido');
    }
}
