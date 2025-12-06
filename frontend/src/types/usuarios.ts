/**
 * Tipos TypeScript para Gestión de Usuarios, Roles y Permisos
 */

// Permission
export interface Permission {
    id: number;
    name: string;
    guard_name: string;
    module: string;
    created_at: string;
    updated_at: string;
}

// Role
export interface Role {
    id: number;
    name: string;
    guard_name: string;
    description?: string;
    permissions: Permission[];
    users_count: number;
    created_at: string;
    updated_at: string;
}

// User
export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    roles: Role[];
    permissions: string[];
    created_at: string;
    updated_at: string;
}

// Permisos agrupados por módulo
export interface PermissionsByModule {
    [module: string]: Permission[];
}

// Request/Response types
export interface CreateUserRequest {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role?: string;
}

export interface UpdateUserRequest {
    name?: string;
    email?: string;
    password?: string;
    password_confirmation?: string;
}

export interface AssignRoleRequest {
    role: string;
}

export interface CreateRoleRequest {
    name: string;
    description?: string;
    permissions?: string[];
}

export interface UpdateRoleRequest {
    name?: string;
    description?: string;
}

export interface SyncPermissionsRequest {
    permissions: string[];
}

// API Response types
export interface UserListResponse {
    data: User[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
    links: {
        first: string;
        last: string;
        prev: string | null;
        next: string | null;
    };
}

export interface UserStatistics {
    total: number;
    by_role: Record<string, number>;
    recent: User[];
}

export interface RoleListResponse {
    data: Role[];
    meta: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
    };
}

export interface PermissionListResponse {
    data: Permission[];
}
