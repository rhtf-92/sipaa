<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AcademicAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user instanceof User && !$user->hasAnyRole(['Super Administrador', 'Director General', 'Gestor Pedagógico', 'Secretario Académico'])) {
            if ($user->hasRole('Docente')) {
                $request->attributes->set('academic_access', 'docente');
            } elseif ($user->hasRole('Estudiante')) {
                $request->attributes->set('academic_access', 'estudiante');
            }
        }

        return $next($request);
    }
}
