<?php

namespace App\Http\Controllers\Api\Matricula;

use App\Http\Controllers\Controller;
use App\Http\Requests\Matricula\EstudianteRequest;
use App\Http\Resources\Matricula\EstudianteResource;
use App\Models\Estudiante;
use App\Models\HistorialEstudiante;
use App\Models\Postulante;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class EstudianteController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Estudiante::with(['programaEstudio', 'sede', 'turno']);

        if ($request->has('activo')) {
            $query->where('activo', $request->boolean('activo'));
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->input('estado'));
        }

        if ($request->filled('programa_estudio_id')) {
            $query->where('programa_estudio_id', $request->input('programa_estudio_id'));
        }

        if ($request->filled('sede_id')) {
            $query->where('sede_id', $request->input('sede_id'));
        }

        if ($request->filled('ciclo_actual')) {
            $query->where('ciclo_actual', $request->input('ciclo_actual'));
        }

        if ($request->filled('anio_ingreso')) {
            $query->where('anio_ingreso', $request->input('anio_ingreso'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('codigo', 'ilike', "%{$search}%")
                    ->orWhere('numero_documento', 'ilike', "%{$search}%")
                    ->orWhere('apellido_paterno', 'ilike', "%{$search}%")
                    ->orWhere('apellido_materno', 'ilike', "%{$search}%")
                    ->orWhere('nombres', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        $query->withCount('matriculas');
        $query->orderBy($request->input('sort_by', 'apellido_paterno'), $request->input('sort_dir', 'asc'));

        return EstudianteResource::collection($query->paginate($request->input('per_page', 15)));
    }

    /**
     * Obtener estados disponibles
     */
    public function estados(): JsonResponse
    {
        return response()->json([
            'data' => ['Activo', 'Egresado', 'Retirado', 'Licencia', 'Trasladado'],
        ]);
    }

    /**
     * Estadísticas de estudiantes
     */
    public function estadisticas(Request $request): JsonResponse
    {
        $stats = [
            'total' => Estudiante::where('activo', true)->count(),
            'por_estado' => Estudiante::where('activo', true)
                ->selectRaw('estado, COUNT(*) as total')
                ->groupBy('estado')
                ->pluck('total', 'estado'),
            'por_programa' => Estudiante::where('activo', true)
                ->join('programas_estudio', 'estudiantes.programa_estudio_id', '=', 'programas_estudio.id')
                ->selectRaw('programas_estudio.nombre, COUNT(*) as total')
                ->groupBy('programas_estudio.nombre')
                ->pluck('total', 'nombre'),
            'por_ciclo' => Estudiante::where('activo', true)->where('estado', 'Activo')
                ->selectRaw('ciclo_actual, COUNT(*) as total')
                ->groupBy('ciclo_actual')
                ->orderBy('ciclo_actual')
                ->pluck('total', 'ciclo_actual'),
        ];

        return response()->json(['data' => $stats]);
    }

    /**
     * Convertir postulante ingresante a estudiante
     */
    public function desdePostulante(Request $request): JsonResponse
    {
        $request->validate([
            'postulante_id' => 'required|exists:postulantes,id',
        ]);

        $postulante = Postulante::with(['programaEstudio', 'sede', 'turno'])
            ->findOrFail($request->input('postulante_id'));

        if ($postulante->estado !== 'Ingresante') {
            return response()->json([
                'message' => 'Solo se pueden convertir postulantes con estado Ingresante.',
            ], 422);
        }

        // Verificar si ya existe como estudiante
        $existe = Estudiante::where('postulante_id', $postulante->id)->exists();
        if ($existe) {
            return response()->json([
                'message' => 'Este postulante ya fue registrado como estudiante.',
            ], 422);
        }

        return DB::transaction(function () use ($postulante) {
            // Crear usuario
            $user = User::create([
                'name' => $postulante->nombre_completo,
                'email' => $postulante->email,
                'password' => bcrypt($postulante->numero_documento),
            ]);
            $user->assignRole('Estudiante');

            // Crear estudiante
            $estudiante = Estudiante::create([
                'user_id' => $user->id,
                'programa_estudio_id' => $postulante->programa_estudio_id,
                'sede_id' => $postulante->sede_id,
                'turno_id' => $postulante->turno_id,
                'postulante_id' => $postulante->id,
                'codigo' => Estudiante::generarCodigo(now()->year, $postulante->programa_estudio_id),
                'numero_documento' => $postulante->numero_documento,
                'tipo_documento' => $postulante->tipo_documento,
                'apellido_paterno' => $postulante->apellido_paterno,
                'apellido_materno' => $postulante->apellido_materno,
                'nombres' => $postulante->nombres,
                'fecha_nacimiento' => $postulante->fecha_nacimiento,
                'sexo' => $postulante->sexo,
                'email' => $postulante->email,
                'telefono' => $postulante->telefono,
                'direccion' => $postulante->direccion,
                'distrito' => $postulante->distrito,
                'provincia' => $postulante->provincia,
                'departamento' => $postulante->departamento,
                'ciclo_actual' => 1,
                'seccion' => 'A',
                'fecha_ingreso' => now(),
                'anio_ingreso' => now()->year,
                'estado' => 'Activo',
                'activo' => true,
            ]);

            return response()->json([
                'message' => 'Estudiante creado exitosamente desde postulante.',
                'data' => new EstudianteResource($estudiante->load(['programaEstudio', 'sede', 'turno'])),
            ], 201);
        });
    }

    public function store(EstudianteRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request) {
            $data = $request->validated();

            // Generar código
            $data['codigo'] = Estudiante::generarCodigo(
                $data['anio_ingreso'],
                $data['programa_estudio_id']
            );

            // Crear usuario si no viene de postulante
            if (!isset($data['postulante_id'])) {
                $user = User::create([
                    'name' => "{$data['apellido_paterno']} {$data['apellido_materno']}, {$data['nombres']}",
                    'email' => $data['email'],
                    'password' => bcrypt($data['numero_documento']),
                ]);
                $user->assignRole('Estudiante');
                $data['user_id'] = $user->id;
            }

            $estudiante = Estudiante::create($data);

            return response()->json([
                'message' => 'Estudiante registrado exitosamente.',
                'data' => new EstudianteResource($estudiante->load(['programaEstudio', 'sede', 'turno'])),
            ], 201);
        });
    }

    public function show(Estudiante $estudiante): EstudianteResource
    {
        $estudiante->load(['programaEstudio', 'sede', 'turno', 'matriculas.periodoLectivo']);
        $estudiante->loadCount('matriculas');
        return new EstudianteResource($estudiante);
    }

    /**
     * Buscar estudiante por código o documento
     */
    public function buscar(Request $request): JsonResponse
    {
        $request->validate([
            'codigo' => 'required_without:documento|string',
            'documento' => 'required_without:codigo|string',
        ]);

        $query = Estudiante::with(['programaEstudio', 'sede', 'turno']);

        if ($request->filled('codigo')) {
            $query->where('codigo', $request->input('codigo'));
        }

        if ($request->filled('documento')) {
            $query->where('numero_documento', $request->input('documento'));
        }

        $estudiante = $query->first();

        if (!$estudiante) {
            return response()->json([
                'message' => 'Estudiante no encontrado.',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'data' => new EstudianteResource($estudiante),
        ]);
    }

    public function update(EstudianteRequest $request, Estudiante $estudiante): JsonResponse
    {
        $estudiante->update($request->validated());

        return response()->json([
            'message' => 'Estudiante actualizado exitosamente.',
            'data' => new EstudianteResource($estudiante->load(['programaEstudio', 'sede', 'turno'])),
        ]);
    }

    /**
     * Cambiar estado del estudiante
     */
    public function cambiarEstado(Request $request, Estudiante $estudiante): JsonResponse
    {
        $request->validate([
            'estado' => 'required|in:Activo,Egresado,Retirado,Licencia,Trasladado',
            'motivo' => 'nullable|string|max:255',
            'observaciones' => 'nullable|string',
        ]);

        $estadoAnterior = $estudiante->estado;
        $estadoNuevo = $request->input('estado');

        $estudiante->update(['estado' => $estadoNuevo]);

        // Registrar en historial
        HistorialEstudiante::create([
            'estudiante_id' => $estudiante->id,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => $estadoNuevo,
            'motivo' => $request->input('motivo'),
            'observaciones' => $request->input('observaciones'),
            'user_id' => auth()->id(),
        ]);

        return response()->json([
            'message' => "Estado del estudiante cambiado de {$estadoAnterior} a {$estadoNuevo}.",
            'data' => new EstudianteResource($estudiante),
        ]);
    }

    public function destroy(Estudiante $estudiante): JsonResponse
    {
        if ($estudiante->matriculas()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el estudiante porque tiene matrículas registradas.',
            ], 422);
        }

        $estudiante->delete();

        return response()->json([
            'message' => 'Estudiante eliminado exitosamente.',
        ]);
    }
}
