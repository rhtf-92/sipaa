<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;

class RoleAdministration
{
    public const ADMIN = 'Super Administrador';

    public static function authorize(User $actor, User|Role $target): void
    {
        if ($actor->hasRole(self::ADMIN)) {
            return;
        }

        abort_if($target instanceof User ? $target->hasRole(self::ADMIN) : $target->name === self::ADMIN, 403);
        $permissions = $target instanceof User ? $target->getAllPermissions() : $target->permissions;
        self::authorizePermissions($actor, $permissions->pluck('name')->all());
    }

    public static function authorizePermissions(User $actor, array $permissions): void
    {
        foreach ($permissions as $permission) {
            abort_unless($actor->can($permission), 403);
        }
    }

    public static function lockAdministratorRole(): void
    {
        Role::where('name', self::ADMIN)->where('guard_name', 'web')->lockForUpdate()->first();
    }

    public static function protectLastAdministrator(User $target): void
    {
        abort_if(
            $target->hasRole(self::ADMIN) && User::role(self::ADMIN)->count() <= 1,
            422,
            'Debe existir al menos un Super Administrador.',
        );
    }

    public static function record(string $action, User|Role $target): void
    {
        $actor = auth()->id();
        $subject = $target->getKey();
        DB::afterCommit(static fn () => Log::notice('sipaa.roles.'.$action, ['actor_id' => $actor, 'subject_id' => $subject]));
    }
}
