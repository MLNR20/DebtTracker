import { api } from '../lib/api'
import type { PaginatedResponse } from '../types/pagination'
import type { Permission } from '../types/permission'

export interface PermissionInput {
  permission_key: string
  permission_name: string
  description: string | null
}

export function fetchPermissions(params: {
  page: number
  perPage: number
  search: string
}): Promise<PaginatedResponse<Permission>> {
  return api
    .get<PaginatedResponse<Permission>>('/permissions', {
      params: {
        page: params.page,
        per_page: params.perPage,
        search: params.search || undefined,
      },
    })
    .then((res) => res.data)
}

/** Every permission, built-ins first (for the role form). */
export function fetchAllPermissions(): Promise<Permission[]> {
  return api.get<Permission[]>('/permissions', { params: { all: 1 } }).then((res) => res.data)
}

export function createPermission(input: PermissionInput): Promise<Permission> {
  return api.post<Permission>('/permissions', input).then((res) => res.data)
}

export function updatePermission(permissionId: string, input: PermissionInput): Promise<Permission> {
  return api.put<Permission>(`/permissions/${permissionId}`, input).then((res) => res.data)
}

export function deletePermission(permissionId: string): Promise<void> {
  return api.delete(`/permissions/${permissionId}`).then(() => undefined)
}
