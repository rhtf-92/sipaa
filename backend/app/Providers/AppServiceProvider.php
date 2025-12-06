<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Dar Super Admin acceso total a todos los gates (debe ir primero)
        Gate::before(function ($user, $ability) {
            if (!$user) {
                return null;
            }
            if ($user->hasRole('Super Administrador')) {
                return true;
            }
            return null;
        });

        // Registrar Gates implícitos para todos los permisos de Spatie
        $this->registerPermissionGates();
    }

    /**
     * Registrar Gates dinámicos para los permisos de Spatie.
     */
    private function registerPermissionGates(): void
    {
        try {
            // Verificar que la tabla exista antes de consultar
            if (!Schema::hasTable('permissions')) {
                return;
            }

            $permissions = Permission::all();
            foreach ($permissions as $permission) {
                Gate::define($permission->name, function ($user) use ($permission) {
                    if (!$user) {
                        return false;
                    }
                    return $user->hasPermissionTo($permission);
                });
            }
        } catch (\Exception $e) {
            // Silenciar errores durante migraciones
            Log::warning('Error registrando Gates: ' . $e->getMessage());
        }
    }
}
