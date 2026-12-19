import { useEffect, useState } from 'react'
import {
  Badge,
  Button,
  Group,
  Input,
  Modal,
  Stack,
  Switch,
  Text,
  TextInput,
  Title,
} from '@mantine/core'
import { useDisclosure } from '@mantine/hooks'
import { useForm } from '@mantine/form'
import { zod4Resolver } from 'mantine-form-zod-resolver'
import { notifications } from '@mantine/notifications'
import { isAxiosError } from 'axios'
import { z } from 'zod'
import { CrudTable, type CrudTableColumn } from '../components/CrudTable'
import { createRole, deleteRole, fetchRoles, updateRole } from '../api/roles'
import { fetchAllPages } from '../api/pages'
import { fetchAllPermissions } from '../api/permissions'
import { RolePermissionMatrix, type Grants } from '../components/RolePermissionMatrix'
import type { Page } from '../types/page'
import type { Permission } from '../types/permission'
import type { Role } from '../types/role'

const roleSchema = z.object({
  role_name: z.string().min(1, 'Role name is required').max(255),
  is_admin: z.boolean(),
  grants: z.record(z.string(), z.array(z.string())),
})

type RoleFormValues = z.infer<typeof roleSchema>

const emptyValues: RoleFormValues = { role_name: '', is_admin: false, grants: {} }

function grantsOf(role: Role): Grants {
  const grants: Grants = Object.fromEntries((role.pages ?? []).map((page) => [page.page_id, []]))
  for (const { page_id, permission_id } of role.page_permissions ?? []) {
    grants[page_id]?.push(permission_id)
  }
  return grants
}

const columns: CrudTableColumn<Role>[] = [
  { key: 'role_name', label: 'Role name' },
  {
    key: 'access',
    label: 'Access',
    render: (row) =>
      row.is_admin ? (
        <Badge color="violet">Full access</Badge>
      ) : (
        <Text size="sm">
          {row.pages?.length ?? 0} page{row.pages?.length === 1 ? '' : 's'}
        </Text>
      ),
  },
  {
    key: 'date_created',
    label: 'Created',
    render: (row) => new Date(row.date_created).toLocaleString(),
  },
]

export function RolesPage() {
  const [formOpened, { open: openForm, close: closeForm }] = useDisclosure(false)
  const [deleteTarget, setDeleteTarget] = useState<Role | null>(null)
  const [viewTarget, setViewTarget] = useState<Role | null>(null)
  const [editing, setEditing] = useState<Role | null>(null)
  const [reloadKey, setReloadKey] = useState(0)
  const [submitting, setSubmitting] = useState(false)
  const [allPages, setAllPages] = useState<Page[]>([])
  const [permissions, setPermissions] = useState<Permission[]>([])

  const form = useForm<RoleFormValues>({
    initialValues: emptyValues,
    validate: zod4Resolver(roleSchema),
  })

  useEffect(() => {
    Promise.all([fetchAllPages(), fetchAllPermissions()])
      .then(([pages, allPermissions]) => {
        setAllPages(pages)
        setPermissions(allPermissions)
      })
      .catch(() =>
        notifications.show({ message: 'Failed to load pages and permissions', color: 'red' }),
      )
  }, [])

  const reload = () => setReloadKey((key) => key + 1)

  const handleCreate = () => {
    setEditing(null)
    form.setValues(emptyValues)
    form.resetDirty()
    form.clearErrors()
    openForm()
  }

  const handleEdit = (role: Role) => {
    setEditing(role)
    form.setValues({
      role_name: role.role_name,
      is_admin: role.is_admin,
      grants: grantsOf(role),
    })
    form.clearErrors()
    openForm()
  }

  const handleSubmit = async (values: RoleFormValues) => {
    setSubmitting(true)
    const { grants, ...fields } = values
    const payload = {
      ...fields,
      page_ids: Object.keys(grants),
      page_permissions: Object.entries(grants).map(([page_id, permission_ids]) => ({
        page_id,
        permission_ids,
      })),
    }
    try {
      if (editing) {
        await updateRole(editing.role_id, payload)
        notifications.show({ message: 'Role updated', color: 'green' })
      } else {
        await createRole(payload)
        notifications.show({ message: 'Role created', color: 'green' })
      }
      closeForm()
      reload()
    } catch (err) {
      if (isAxiosError(err) && err.response?.status === 422) {
        const apiErrors = err.response.data?.errors as Record<string, string[]> | undefined
        if (apiErrors) {
          form.setErrors(
            Object.fromEntries(Object.entries(apiErrors).map(([field, msgs]) => [field, msgs[0]])),
          )
        }
      } else {
        notifications.show({ message: 'Something went wrong', color: 'red' })
      }
    } finally {
      setSubmitting(false)
    }
  }

  const handleDeleteConfirm = async () => {
    if (!deleteTarget) return
    try {
      await deleteRole(deleteTarget.role_id)
      notifications.show({ message: 'Role deleted', color: 'green' })
      setDeleteTarget(null)
      reload()
    } catch (err) {
      const message =
        isAxiosError(err) && (err.response?.status === 409 || err.response?.status === 422)
          ? (err.response.data?.message as string | undefined)
          : undefined
      notifications.show({ message: message ?? 'Failed to delete role', color: 'red' })
    }
  }

  return (
    <>
      <Stack gap="lg" p="xl">
        <CrudTable
          title="Roles"
          columns={columns}
          getRowId={(row) => row.role_id}
          fetchPage={fetchRoles}
          onCreate={handleCreate}
          onView={setViewTarget}
          onEdit={handleEdit}
          onDelete={setDeleteTarget}
          searchPlaceholder="Search roles…"
          reloadKey={reloadKey}
        />
      </Stack>

      <Modal
        opened={formOpened}
        onClose={closeForm}
        size="xl"
        title={
          <Title order={4} c="dark.9" fw={700}>
            {editing ? 'Edit role' : 'New role'}
          </Title>
        }
      >
        <form onSubmit={form.onSubmit(handleSubmit)}>
          <Stack gap="md">
            <TextInput
              label="Role name"
              placeholder="Admin"
              withAsterisk
              {...form.getInputProps('role_name')}
            />

            <Switch
              label="Full access (admin)"
              description="Admin roles can open every page and cannot be locked out"
              {...form.getInputProps('is_admin', { type: 'checkbox' })}
            />

            <Input.Wrapper
              label="Page access and permissions"
              description={
                form.values.is_admin
                  ? 'Admin roles have every permission on every page.'
                  : 'Choose the pages this role can open and what it can do on each.'
              }
              error={form.errors.page_permissions}
            >
              <RolePermissionMatrix
                pages={allPages}
                permissions={permissions}
                value={form.values.grants}
                onChange={(grants) => form.setFieldValue('grants', grants)}
                fullAccess={form.values.is_admin}
              />
            </Input.Wrapper>
          </Stack>
          <Group justify="flex-end" mt="md">
            <Button variant="default" onClick={closeForm} type="button">
              Cancel
            </Button>
            <Button type="submit" loading={submitting}>
              Save
            </Button>
          </Group>
        </form>
      </Modal>

      <Modal
        opened={Boolean(viewTarget)}
        onClose={() => setViewTarget(null)}
        title={
          <Title order={4} c="dark.9" fw={700}>
            Role details
          </Title>
        }
      >
        <Text size="sm" c="dimmed">
          Role name
        </Text>
        <Text mb="md">{viewTarget?.role_name}</Text>
        <Text size="sm" c="dimmed">
          Page access
        </Text>
        {viewTarget?.is_admin ? (
          <Badge color="violet" mb="md">
            Full access
          </Badge>
        ) : (viewTarget?.pages?.length ?? 0) > 0 ? (
          <Group gap={6} mb="md">
            {viewTarget?.pages?.map((page) => {
              const granted = grantsOf(viewTarget)[page.page_id] ?? []
              const names = permissions
                .filter((permission) => granted.includes(permission.permission_id))
                .map((permission) => permission.permission_name)

              return (
                <Badge key={page.page_id} variant="light">
                  {page.page_name}: {names.join(', ') || 'no permissions'}
                </Badge>
              )
            })}
          </Group>
        ) : (
          <Text mb="md" c="dimmed">
            No pages assigned
          </Text>
        )}
        <Text size="sm" c="dimmed">
          Created
        </Text>
        <Text mb="md">
          {viewTarget && new Date(viewTarget.date_created).toLocaleString()}
        </Text>
        <Group justify="flex-end">
          <Button variant="default" onClick={() => setViewTarget(null)}>
            Close
          </Button>
        </Group>
      </Modal>

      <Modal
        opened={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        title="Delete role"
      >
        <Text>
          Are you sure you want to delete{' '}
          <strong>{deleteTarget?.role_name}</strong>?
        </Text>
        <Group justify="flex-end" mt="md">
          <Button variant="default" onClick={() => setDeleteTarget(null)}>
            Cancel
          </Button>
          <Button color="red" onClick={handleDeleteConfirm}>
            Delete
          </Button>
        </Group>
      </Modal>
    </>
  )
}
