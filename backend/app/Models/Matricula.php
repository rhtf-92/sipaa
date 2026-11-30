<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Matricula extends Model
{
    use HasFactory;

    protected $fillable = [
        'estudiante_id',
        'periodo_lectivo_id',
        'periodo_clase_id',
        'turno_id',
        'codigo_matricula',
        'ciclo',
        'seccion',
        'fecha_matricula',
        'tipo',
        'condicion',
        'estado',
        'observaciones',
        'monto_matricula',
        'pago_verificado',
        'numero_comprobante',
        'activo',
    ];

    protected $casts = [
        'fecha_matricula' => 'date',
        'ciclo' => 'integer',
        'monto_matricula' => 'decimal:2',
        'pago_verificado' => 'boolean',
        'activo' => 'boolean',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function periodoLectivo()
    {
        return $this->belongsTo(PeriodoLectivo::class);
    }

    public function periodoClase()
    {
        return $this->belongsTo(PeriodoClase::class);
    }

    public function turno()
    {
        return $this->belongsTo(Turno::class);
    }

    public function detalles()
    {
        return $this->hasMany(DetalleMatricula::class);
    }

    public function constancias()
    {
        return $this->hasMany(Constancia::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeEstado($query, string $estado)
    {
        return $query->where('estado', $estado);
    }

    public function scopeMatriculados($query)
    {
        return $query->where('estado', 'Matriculado');
    }

    /**
     * Genera código de matrícula único
     */
    public static function generarCodigo(int $periodoId, int $estudianteId): string
    {
        $periodo = PeriodoLectivo::find($periodoId);
        $year = $periodo?->fecha_inicio?->year ?? now()->year;
        $base = sprintf('MAT%d%06d', $year, $estudianteId);

        return self::where('codigo_matricula', $base)->where('periodo_lectivo_id', '!=', $periodoId)->exists()
            ? $base.'-'.$periodoId
            : $base;
    }

    /**
     * Verificar si la matrícula está completa
     */
    public function estaCompleta(): bool
    {
        return $this->estado === 'Matriculado' && $this->detalles()->count() > 0;
    }

    /**
     * Total de créditos matriculados
     */
    public function getTotalCreditosAttribute(): int
    {
        return $this->detalles()
            ->join('unidades_didacticas', 'detalle_matriculas.unidad_didactica_id', '=', 'unidades_didacticas.id')
            ->sum('unidades_didacticas.creditos');
    }
}
