export interface Permission {
  permission_id: string
  permission_key: string
  permission_name: string
  description: string | null
  /** view, create, update and delete: the API relies on these keys. */
  is_built_in: boolean
  date_created: string
  date_updated: string
}
