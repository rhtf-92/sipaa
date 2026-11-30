<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

abstract class Controller
{
    use AuthorizesRequests;

    protected function sortQuery(Builder $query, Request $request, string $default, string $direction = 'asc', string $directionParam = 'sort_dir'): void
    {
        $model = $query->getModel();
        $request->validate([
            'sort_by' => ['sometimes', 'string', Rule::in([...$model->getFillable(), $default, $model->getKeyName(), 'created_at', 'updated_at'])],
        ]);
        $sort = $request->input('sort_by', $default);
        $query->orderBy($model->qualifyColumn($sort), $request->input($directionParam, $direction));
        if ($sort !== $model->getKeyName()) {
            $query->orderBy($model->getQualifiedKeyName());
        }
    }
}
