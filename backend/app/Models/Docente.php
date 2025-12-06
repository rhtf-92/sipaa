<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Docente extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'codigo',
        'especialidad',
        'grado_academico',
        'condicion',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    /**
     * Relación: Pertenece a un usuario
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relación: Tiene muchos horarios académicos
     */
    public function horariosAcademicos()
    {
        return $this->hasMany(HorarioAcademico::class);
    }

    /**
     * Accessor: Nombre completo del docente
     */
    public function getNombreCompletoAttribute(): string
    {
        return $this->user?->name ?? 'Sin nombre';
    }

    /**
     * Accessor: Email del docente
     */
    public function getEmailAttribute(): string
    {
        return $this->user?->email ?? '';
    }

    /**
     * Scope para docentes activos
     */
    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Scope para filtrar por condición
     */
    public function scopeCondicion($query, string $condicion)
    {
        return $query->where('condicion', $condicion);
    }
}
