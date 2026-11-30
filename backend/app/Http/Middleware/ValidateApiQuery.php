<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ValidateApiQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethodSafe()) {
            $request->validate([
                'page' => ['sometimes', 'integer', 'min:1'],
                'per_page' => ['sometimes', 'integer', 'between:1,100'],
                'sort_dir' => ['sometimes', 'in:asc,desc'],
                'sort_order' => ['sometimes', 'in:asc,desc'],
                'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            ]);
        }

        return $next($request);
    }
}
