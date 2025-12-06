<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComisionAdmision extends Model
{
    use HasFactory;

    protected $table = 'comisiones_admision';

    protected $fillable = [
        'proceso_admision_id',
        'user_id',
        'cargo',
        'responsabilidades',
        'activo',
    ];

    protected $casts = [
        'activo' => 'boolean',
    ];

    public function procesoAdmision()
    {
        return $this->belongsTo(ProcesoAdmision::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActivo($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Accessor: Nombre del miembro de comisión
     */
    public function getNombreCompletoAttribute(): string
    {
        return $this->user?->name ?? 'Sin nombre';
    }
}
