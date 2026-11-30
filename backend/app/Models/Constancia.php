<?php

namespace App\Models;

use App\Support\Folio;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Constancia extends Model
{
    use HasFactory;

    protected $fillable = [
        'estudiante_id',
        'matricula_id',
        'tipo',
        'codigo',
        'fecha_emision',
        'fecha_vencimiento',
        'contenido',
        'archivo_pdf',
        'emitido_por',
        'activo',
    ];

    protected $casts = [
        'fecha_emision' => 'date',
        'fecha_vencimiento' => 'date',
        'activo' => 'boolean',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function matricula()
    {
        return $this->belongsTo(Matricula::class);
    }

    public function emisor()
    {
        return $this->belongsTo(User::class, 'emitido_por');
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeTipo($query, string $tipo)
    {
        return $query->where('tipo', $tipo);
    }

    /**
     * Generar código de constancia único
     */
    public static function generarCodigo(string $tipo): string
    {
        $prefix = match ($tipo) {
            'Constancia de Matrícula' => 'CM',
            'Constancia de Estudios' => 'CE',
            'Ficha de Matrícula' => 'FM',
            default => 'DOC',
        };
        $year = Folio::year();

        return sprintf('%s-%d-%06d', $prefix, $year, Folio::next("constancia:$year"));
    }

    /**
     * Verificar si está vigente
     */
    public function estaVigente(): bool
    {
        if (!$this->fecha_vencimiento) {
            return true;
        }
        return now()->lte($this->fecha_vencimiento);
    }
}
