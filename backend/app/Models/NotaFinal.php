<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NotaFinal extends Model
{
    use HasFactory;

    protected $table = 'notas_finales';

    protected $fillable = [
        'matricula_id',
        'unidad_didactica_id',
        'periodo_clase_id',
        'nota_capacidades',
        'nota_asistencia',
        'nota_final',
        'situacion',
        'creditos_obtenidos',
        'observaciones',
        'cerrado',
        'fecha_cierre',
        'cerrado_por',
    ];

    protected $casts = [
        'nota_capacidades' => 'decimal:2',
        'nota_asistencia' => 'decimal:2',
        'nota_final' => 'decimal:2',
        'creditos_obtenidos' => 'integer',
        'cerrado' => 'boolean',
        'fecha_cierre' => 'datetime',
    ];

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function periodoClase()
    {
        return $this->belongsTo(PeriodoClase::class);
    }

    public function cerradoPor()
    {
        return $this->belongsTo(User::class, 'cerrado_por');
    }

    public function scopeAprobados($query)
    {
        return $query->where('situacion', 'Aprobado');
    }

    public function scopeDesaprobados($query)
    {
        return $query->where('situacion', 'Desaprobado');
    }

    public function scopeCerrados($query)
    {
        return $query->where('cerrado', true);
    }

    /**
     * Calcular nota final basada en capacidades y asistencia
     */
    public function calcularNotaFinal(): void
    {
        // 90% capacidades + 10% asistencia (configurable)
        $pesoCapacidades = 0.90;
        $pesoAsistencia = 0.10;

        if ($this->nota_capacidades !== null) {
            $notaCapacidades = (float) $this->nota_capacidades;
            $notaAsistencia = (float) ($this->nota_asistencia ?? 20);

            $this->nota_final = ($notaCapacidades * $pesoCapacidades) + ($notaAsistencia * $pesoAsistencia);
            $this->nota_final = round($this->nota_final, 2);

            // Determinar situación
            if ($this->nota_final >= 10.5) {
                $this->situacion = 'Aprobado';
                $this->creditos_obtenidos = $this->unidadDidactica?->creditos ?? 0;
            } else {
                $this->situacion = 'Desaprobado';
                $this->creditos_obtenidos = 0;
            }
        }

        $this->save();
    }

    /**
     * Cerrar nota final
     */
    public function cerrar(int $userId): void
    {
        $this->cerrado = true;
        $this->fecha_cierre = now();
        $this->cerrado_por = $userId;
        $this->save();
    }
}
