<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Capacidad extends Model
{
    use HasFactory;

    protected $table = 'capacidades';

    protected $fillable = [
        'unidad_didactica_id',
        'nombre',
        'codigo',
        'descripcion',
        'peso',
        'orden',
        'activo',
    ];

    protected $casts = [
        'peso' => 'integer',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function unidadDidactica()
    {
        return $this->belongsTo(UnidadDidactica::class);
    }

    public function indicadores()
    {
        return $this->hasMany(IndicadorLogro::class);
    }

    public function evaluaciones()
    {
        return $this->hasMany(Evaluacion::class);
    }

    public function promedios()
    {
        return $this->hasMany(PromedioCapacidad::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeOrdenado($query)
    {
        return $query->orderBy('orden');
    }
}
