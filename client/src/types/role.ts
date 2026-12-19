import type { Page } from './page'

export interface Role {
  role_id: string
  role_name: string
  is_admin: boolean
  pages?: Page[]
  page_permissions?: { page_id: string; permission_id: string }[]
  date_created: string
  date_updated: string
}
