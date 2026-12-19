import { Checkbox, Table, Text } from '@mantine/core'
import { Fragment } from 'react'
import type { Page } from '../types/page'
import type { Permission } from '../types/permission'

/** page_id -> permission_ids. A page is assigned to the role when it has an entry. */
export type Grants = Record<string, string[]>

interface RolePermissionMatrixProps {
  pages: Page[]
  permissions: Permission[]
  value: Grants
  onChange: (value: Grants) => void
  /** Admin roles have everything, so the matrix is shown fully ticked and locked. */
  fullAccess?: boolean
}

export function RolePermissionMatrix({
  pages,
  permissions,
  value,
  onChange,
  fullAccess = false,
}: RolePermissionMatrixProps) {
  const viewId = permissions.find((p) => p.permission_key === 'view')?.permission_id
  const builtInIds = permissions.filter((p) => p.is_built_in).map((p) => p.permission_id)

  const groups = new Map<string, Page[]>()
  for (const page of pages) {
    const key = page.page_group ?? 'Other'
    groups.set(key, [...(groups.get(key) ?? []), page])
  }

  const withoutPage = (pageId: string) => {
    const next = { ...value }
    delete next[pageId]
    return next
  }

  const togglePage = (pageId: string, checked: boolean) => {
    onChange(checked ? { ...value, [pageId]: builtInIds } : withoutPage(pageId))
  }

  // Nothing is usable without view: ticking any permission adds it, and
  // unticking it removes the page from the role.
  const togglePermission = (pageId: string, permissionId: string, checked: boolean) => {
    const current = value[pageId] ?? []

    if (!checked && permissionId === viewId) {
      onChange(withoutPage(pageId))
      return
    }

    const next = checked
      ? [...new Set([...current, permissionId, ...(viewId ? [viewId] : [])])]
      : current.filter((id) => id !== permissionId)

    onChange({ ...value, [pageId]: next })
  }

  return (
    <Table.ScrollContainer minWidth={480}>
      <Table verticalSpacing={6}>
        <Table.Thead>
          <Table.Tr>
            <Table.Th>Page</Table.Th>
            {permissions.map((permission) => (
              <Table.Th key={permission.permission_id} ta="center">
                {permission.permission_name}
              </Table.Th>
            ))}
          </Table.Tr>
        </Table.Thead>
        <Table.Tbody>
          {[...groups.entries()].map(([group, groupPages]) => (
            <Fragment key={group}>
              <Table.Tr>
                <Table.Td colSpan={permissions.length + 1}>
                  <Text size="xs" fw={700} c="dimmed" tt="uppercase">
                    {group}
                  </Text>
                </Table.Td>
              </Table.Tr>
              {groupPages.map((page) => (
                <Table.Tr key={page.page_id}>
                  <Table.Td>
                    <Checkbox
                      label={page.page_name}
                      checked={fullAccess || page.page_id in value}
                      disabled={fullAccess}
                      onChange={(e) => togglePage(page.page_id, e.currentTarget.checked)}
                    />
                  </Table.Td>
                  {permissions.map((permission) => (
                    <Table.Td key={permission.permission_id}>
                      <Checkbox
                        aria-label={`${permission.permission_name} ${page.page_name}`}
                        checked={
                          fullAccess ||
                          Boolean(value[page.page_id]?.includes(permission.permission_id))
                        }
                        disabled={fullAccess}
                        onChange={(e) =>
                          togglePermission(
                            page.page_id,
                            permission.permission_id,
                            e.currentTarget.checked,
                          )
                        }
                        styles={{ body: { justifyContent: 'center' } }}
                      />
                    </Table.Td>
                  ))}
                </Table.Tr>
              ))}
            </Fragment>
          ))}
        </Table.Tbody>
      </Table>
    </Table.ScrollContainer>
  )
}
