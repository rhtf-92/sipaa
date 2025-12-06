<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ModalidadAdmision extends Model
{
    use HasFactory;

    protected $table = 'modalidades_admision';

    protected $fillable = [
        'nombre',
        'codigo',
        'descripcion',
        'requiere_examen',
        'es_exonerado',
        'puntaje_minimo',
        'orden',
        'activo',
    ];

    protected $casts = [
        'requiere_examen' => 'boolean',
        'es_exonerado' => 'boolean',
        'puntaje_minimo' => 'decimal:2',
        'orden' => 'integer',
        'activo' => 'boolean',
    ];

    public function metasAdmision()
    {
        return $this->hasMany(MetaAdmision::class);
    }

    public function postulantes()
    {
        return $this->hasMany(Postulante::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    public function scopeExonerado($query)
    {
        return $query->where('es_exonerado', true);
    }
}
