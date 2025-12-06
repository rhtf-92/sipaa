<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialEstudiante extends Model
{
    use HasFactory;

    protected $table = 'historial_estudiante';

    protected $fillable = [
        'estudiante_id',
        'estado_anterior',
        'estado_nuevo',
        'motivo',
        'observaciones',
        'user_id',
    ];

    public function estudiante()
    {
        return $this->belongsTo(Estudiante::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
