<?php

namespace App\Http\Controllers\Api\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Resources\Matricula\ConstanciaResource;
use App\Models\Constancia;
use App\Models\Estudiante;
use App\Models\Matricula;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConstanciaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Constancia::with(['estudiante', 'matricula']);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('tipo')) {
            $query->where('tipo', $request->input('tipo'));
        }

        if ($request->filled('estudiante_id')) {
            $query->where('estudiante_id', $request->input('estudiante_id'));
        }

        if ($request->filled('matricula_id')) {
            $query->where('matricula_id', $request->input('matricula_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'ilike', "%{$search}%")
                    ->orWhereHas('estudiante', function ($q) use ($search) {
                        $q->where('codigo', 'ilike', "%{$search}%")
                            ->orWhere('numero_documento', 'ilike', "%{$search}%")
                            ->orWhere('apellido_paterno', 'ilike', "%{$search}%");
                    });
            });
        }

        $query->orderBy($request->input('sort_by', 'fecha_emision'), $request->input('sort_dir', 'desc'));

        return ConstanciaResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener tipos de constancia disponibles
     */
    public function tipos(): JsonResponse
    {
        return response()->json([
            'data' => [
                'Constancia de Matrícula',
                'Constancia de Estudios',
                'Ficha de Matrícula',
                'Constancia de Notas',
                'Constancia de Egreso',
                'Certificado de Estudios',
            ],
        ]);
    }

    /**
     * Generar constancia de matrícula
     */
    public function generarConstanciaMatricula(Request $request): JsonResponse
    {
        $request->validate([
            'matricula_id' => 'required|exists:matriculas,id',
        ]);

        $matricula = Matricula::with(['estudiante.programaEstudio', 'periodoLectivo', 'turno', 'detalles.unidadDidactica'])
            ->findOrFail($request->input('matricula_id'));

        if ($matricula->estado !== 'Matriculado') {
            return response()->json([
                'message' => 'Solo se puede generar constancia para matrículas con estado Matriculado.',
            ], 422);
        }

        // Generar contenido de la constancia
        $contenido = $this->generarContenidoConstanciaMatricula($matricula);

        $constancia = Constancia::create([
            'estudiante_id' => $matricula->estudiante_id,
            'matricula_id' => $matricula->id,
            'tipo' => 'Constancia de Matrícula',
            'codigo' => Constancia::generarCodigo('Constancia de Matrícula'),
            'fecha_emision' => now(),
            'fecha_vencimiento' => now()->addMonths(3),
            'contenido' => $contenido,
            'emitido_por' => auth()->id(),
            'activo' => true,
        ]);

        return response()->json([
            'message' => 'Constancia de matrícula generada exitosamente.',
            'data' => new ConstanciaResource($constancia->load(['estudiante', 'matricula'])),
        ], 201);
    }

    /**
     * Generar ficha de matrícula
     */
    public function generarFichaMatricula(Request $request): JsonResponse
    {
        $request->validate([
            'matricula_id' => 'required|exists:matriculas,id',
        ]);

        $matricula = Matricula::with(['estudiante.programaEstudio', 'periodoLectivo', 'turno', 'detalles.unidadDidactica'])
            ->findOrFail($request->input('matricula_id'));

        // Generar contenido de la ficha
        $contenido = $this->generarContenidoFichaMatricula($matricula);

        $constancia = Constancia::create([
            'estudiante_id' => $matricula->estudiante_id,
            'matricula_id' => $matricula->id,
            'tipo' => 'Ficha de Matrícula',
            'codigo' => Constancia::generarCodigo('Ficha de Matrícula'),
            'fecha_emision' => now(),
            'contenido' => $contenido,
            'emitido_por' => auth()->id(),
            'activo' => true,
        ]);

        return response()->json([
            'message' => 'Ficha de matrícula generada exitosamente.',
            'data' => new ConstanciaResource($constancia->load(['estudiante', 'matricula'])),
        ], 201);
    }

    /**
     * Generar constancia de estudios
     */
    public function generarConstanciaEstudios(Request $request): JsonResponse
    {
        $request->validate([
            'estudiante_id' => 'required|exists:estudiantes,id',
        ]);

        $estudiante = Estudiante::with(['programaEstudio', 'sede', 'matriculas.periodoLectivo'])
            ->findOrFail($request->input('estudiante_id'));

        if ($estudiante->estado !== 'Activo') {
            return response()->json([
                'message' => 'Solo se puede generar constancia de estudios para estudiantes activos.',
            ], 422);
        }

        // Generar contenido
        $contenido = $this->generarContenidoConstanciaEstudios($estudiante);

        $constancia = Constancia::create([
            'estudiante_id' => $estudiante->id,
            'tipo' => 'Constancia de Estudios',
            'codigo' => Constancia::generarCodigo('Constancia de Estudios'),
            'fecha_emision' => now(),
            'fecha_vencimiento' => now()->addMonths(3),
            'contenido' => $contenido,
            'emitido_por' => auth()->id(),
            'activo' => true,
        ]);

        return response()->json([
            'message' => 'Constancia de estudios generada exitosamente.',
            'data' => new ConstanciaResource($constancia->load('estudiante')),
        ], 201);
    }

    public function show(Constancia $constancia): ConstanciaResource
    {
        $constancia->load(['estudiante.programaEstudio', 'matricula.periodoLectivo']);
        return new ConstanciaResource($constancia);
    }

    public function destroy(Constancia $constancia): JsonResponse
    {
        $constancia->update(['activo' => false]);

        return response()->json([
            'message' => 'Constancia anulada exitosamente.',
        ]);
    }

    // Métodos privados para generar contenido

    private function generarContenidoConstanciaMatricula(Matricula $matricula): string
    {
        $estudiante = $matricula->estudiante;
        $programa = $estudiante->programaEstudio;
        $periodo = $matricula->periodoLectivo;

        return json_encode([
            'titulo' => 'CONSTANCIA DE MATRÍCULA',
            'estudiante' => [
                'codigo' => $estudiante->codigo,
                'nombre' => $estudiante->nombre_completo,
                'documento' => $estudiante->numero_documento,
            ],
            'programa' => $programa->nombre,
            'periodo' => $periodo->nombre,
            'ciclo' => $matricula->ciclo,
            'seccion' => $matricula->seccion,
            'fecha_matricula' => $matricula->fecha_matricula?->format('d/m/Y'),
            'codigo_matricula' => $matricula->codigo_matricula,
            'unidades' => $matricula->detalles->map(fn($d) => [
                'nombre' => $d->unidadDidactica->nombre,
                'codigo' => $d->unidadDidactica->codigo,
                'creditos' => $d->unidadDidactica->creditos,
            ])->toArray(),
        ]);
    }

    private function generarContenidoFichaMatricula(Matricula $matricula): string
    {
        $estudiante = $matricula->estudiante;

        return json_encode([
            'titulo' => 'FICHA DE MATRÍCULA',
            'estudiante' => [
                'codigo' => $estudiante->codigo,
                'nombre' => $estudiante->nombre_completo,
                'documento' => "{$estudiante->tipo_documento}: {$estudiante->numero_documento}",
                'email' => $estudiante->email,
                'telefono' => $estudiante->telefono,
                'direccion' => $estudiante->direccion,
            ],
            'matricula' => [
                'codigo' => $matricula->codigo_matricula,
                'periodo' => $matricula->periodoLectivo->nombre,
                'programa' => $estudiante->programaEstudio->nombre,
                'ciclo' => $matricula->ciclo,
                'seccion' => $matricula->seccion,
                'turno' => $matricula->turno->nombre,
                'tipo' => $matricula->tipo,
                'condicion' => $matricula->condicion,
            ],
            'unidades' => $matricula->detalles->map(fn($d) => [
                'codigo' => $d->unidadDidactica->codigo,
                'nombre' => $d->unidadDidactica->nombre,
                'creditos' => $d->unidadDidactica->creditos,
                'horas' => $d->unidadDidactica->total_horas,
            ])->toArray(),
        ]);
    }

    private function generarContenidoConstanciaEstudios(Estudiante $estudiante): string
    {
        return json_encode([
            'titulo' => 'CONSTANCIA DE ESTUDIOS',
            'estudiante' => [
                'codigo' => $estudiante->codigo,
                'nombre' => $estudiante->nombre_completo,
                'documento' => "{$estudiante->tipo_documento}: {$estudiante->numero_documento}",
            ],
            'programa' => $estudiante->programaEstudio->nombre,
            'sede' => $estudiante->sede->nombre,
            'ciclo_actual' => $estudiante->ciclo_actual,
            'anio_ingreso' => $estudiante->anio_ingreso,
            'estado' => $estudiante->estado,
        ]);
    }
}
