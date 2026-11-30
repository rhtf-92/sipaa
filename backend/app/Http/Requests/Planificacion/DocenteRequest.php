<?php

namespace App\Http\Requests\Planificacion;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class DocenteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $docenteId = $this->route('docente')?->getKey();

        return [
            'user_id' => ['required', 'integer', 'exists:users,id', 'unique:docentes,user_id,' . $docenteId,
                function ($attribute, $value, $fail) {
                    if (!User::role('Docente')->whereKey($value)->exists()) {
                        $fail('La cuenta debe tener el rol Docente.');
                    }
                },
            ],
            'codigo' => 'required|string|max:50|unique:docentes,codigo,' . $docenteId,
            'especialidad' => 'nullable|string|max:255',
            'grado_academico' => 'nullable|string|in:Bachiller,Licenciado,Magister,Doctor',
            'condicion' => 'required|string|in:Nombrado,Contratado',
            'activo' => 'boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.required' => 'Debe seleccionar un usuario.',
            'user_id.exists' => 'El usuario seleccionado no existe.',
            'user_id.unique' => 'Este usuario ya está registrado como docente.',
            'codigo.required' => 'El código del docente es obligatorio.',
            'codigo.unique' => 'Este código ya está siendo utilizado.',
            'grado_academico.in' => 'El grado académico debe ser: Bachiller, Licenciado, Magister o Doctor.',
            'condicion.required' => 'La condición del docente es obligatoria.',
            'condicion.in' => 'La condición debe ser Nombrado o Contratado.',
        ];
    }
}
