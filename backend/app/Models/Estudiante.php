<?php

namespace App\Models;

use App\Support\Folio;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Estudiante extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'programa_estudio_id',
        'sede_id',
        'turno_id',
        'postulante_id',
        'codigo',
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
        'ciclo_actual',
        'seccion',
        'fecha_ingreso',
        'anio_ingreso',
        'estado',
        'observaciones',
        'activo',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'date',
        'fecha_ingreso' => 'date',
        'ciclo_actual' => 'integer',
        'anio_ingreso' => 'integer',
        'activo' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function programaEstudio()
    {
        return $this->belongsTo(ProgramaEstudio::class);
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class);
    }

    public function turno()
    {
        return $this->belongsTo(Turno::class);
    }

    public function postulante()
    {
        return $this->belongsTo(Postulante::class);
    }

    public function matriculas()
    {
        return $this->hasMany(Matricula::class);
    }

    public function historial()
    {
        return $this->hasMany(HistorialEstudiante::class);
    }

    public function constancias()
    {
        return $this->hasMany(Constancia::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true)->where('estado', 'Activo');
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeCiclo($query, int $ciclo)
    {
        return $query->where('ciclo_actual', $ciclo);
    }

    /**
     * Accessor: Nombre completo
     */
    public function getNombreCompletoAttribute(): string
    {
        return "{$this->apellido_paterno} {$this->apellido_materno}, {$this->nombres}";
    }

    /**
     * Generar código de estudiante único
     */
    public static function generarCodigo(int $anioIngreso, int $programaId): string
    {
        $number = Folio::next("estudiante:$anioIngreso:$programaId");

        return $number < 10000
            ? sprintf('%d%02d%04d', $anioIngreso, $programaId, $number)
            : sprintf('%d-%d-%d', $anioIngreso, $programaId, $number);
    }

    /**
     * Obtener matrícula del periodo actual
     */
    public function matriculaActual()
    {
        return $this->matriculas()
            ->whereHas('periodoLectivo', fn($q) => $q->where('activo', true))
            ->latest()
            ->first();
    }
}
