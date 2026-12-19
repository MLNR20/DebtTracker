import { useState } from 'react'
import { Badge, Button, Group, Modal, Stack, Text, TextInput, Title } from '@mantine/core'
import { useDisclosure } from '@mantine/hooks'
import { useForm } from '@mantine/form'
import { zod4Resolver } from 'mantine-form-zod-resolver'
import { notifications } from '@mantine/notifications'
import { isAxiosError } from 'axios'
import { z } from 'zod'
import { CrudTable, type CrudTableColumn } from '../components/CrudTable'
import {
  createPermission,
  deletePermission,
  fetchPermissions,
  updatePermission,
} from '../api/permissions'
import type { Permission } from '../types/permission'

const permissionSchema = z.object({
  permission_key: z
    .string()
    .min(1, 'Key is required')
    .max(255)
    .regex(/^[A-Za-z0-9_-]+$/, 'Letters, numbers, dashes and underscores only'),
  permission_name: z.string().min(1, 'Name is required').max(255),
  description: z.string().max(255),
})

type PermissionFormValues = z.infer<typeof permissionSchema>

const emptyValues: PermissionFormValues = {
  permission_key: '',
  permission_name: '',
  description: '',
}

const columns: CrudTableColumn<Permission>[] = [
  {
    key: 'permission_name',
    label: 'Name',
    render: (row) => (
      <Group gap={8} wrap="nowrap">
        <Text size="sm">{row.permission_name}</Text>
        {row.is_built_in && (
          <Badge variant="light" color="gray" style={{ flexShrink: 0 }}>
            Built-in
          </Badge>
        )}
      </Group>
    ),
  },
  { key: 'permission_key', label: 'Key' },
  { key: 'description', label: 'Description', render: (row) => row.description ?? '—' },
]

export function PermissionsPage() {
  const [formOpened, { open: openForm, close: closeForm }] = useDisclosure(false)
  const [deleteTarget, setDeleteTarget] = useState<Permission | null>(null)
  const [viewTarget, setViewTarget] = useState<Permission | null>(null)
  const [editing, setEditing] = useState<Permission | null>(null)
  const [reloadKey, setReloadKey] = useState(0)
  const [submitting, setSubmitting] = useState(false)

  const form = useForm<PermissionFormValues>({
    initialValues: emptyValues,
    validate: zod4Resolver(permissionSchema),
  })

  const reload = () => setReloadKey((key) => key + 1)

  const handleCreate = () => {
    setEditing(null)
    form.setValues(emptyValues)
    form.resetDirty()
    form.clearErrors()
    openForm()
  }

  const handleEdit = (permission: Permission) => {
    setEditing(permission)
    form.setValues({
      permission_key: permission.permission_key,
      permission_name: permission.permission_name,
      description: permission.description ?? '',
    })
    form.clearErrors()
    openForm()
  }

  const handleSubmit = async (values: PermissionFormValues) => {
    setSubmitting(true)
    const payload = { ...values, description: values.description.trim() || null }
    try {
      if (editing) {
        await updatePermission(editing.permission_id, payload)
        notifications.show({ message: 'Permission updated', color: 'green' })
      } else {
        await createPermission(payload)
        notifications.show({ message: 'Permission created', color: 'green' })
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
      await deletePermission(deleteTarget.permission_id)
      notifications.show({ message: 'Permission deleted', color: 'green' })
      setDeleteTarget(null)
      reload()
    } catch (err) {
      const message =
        isAxiosError(err) && err.response?.status === 422
          ? (err.response.data?.message as string | undefined)
          : undefined
      notifications.show({ message: message ?? 'Failed to delete permission', color: 'red' })
    }
  }

  return (
    <>
      <Stack gap="lg" p="xl">
        <CrudTable
          title="Permissions"
          columns={columns}
          getRowId={(row) => row.permission_id}
          fetchPage={fetchPermissions}
          onCreate={handleCreate}
          onView={setViewTarget}
          onEdit={handleEdit}
          onDelete={setDeleteTarget}
          searchPlaceholder="Search permissions…"
          reloadKey={reloadKey}
        />
      </Stack>

      <Modal
        opened={formOpened}
        onClose={closeForm}
        title={
          <Title order={4} c="dark.9" fw={700}>
            {editing ? 'Edit permission' : 'New permission'}
          </Title>
        }
      >
        <form onSubmit={form.onSubmit(handleSubmit)}>
          <Stack gap="sm">
            <TextInput
              label="Name"
              placeholder="Export"
              withAsterisk
              {...form.getInputProps('permission_name')}
            />
            <TextInput
              label="Key"
              description={
                editing?.is_built_in
                  ? 'The key of a built-in permission cannot be changed.'
                  : 'Unique identifier used for access checks'
              }
              placeholder="export"
              withAsterisk
              disabled={editing?.is_built_in}
              {...form.getInputProps('permission_key')}
            />
            <TextInput label="Description" {...form.getInputProps('description')} />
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
            Permission details
          </Title>
        }
      >
        {viewTarget && (
          <>
            {(
              [
                ['Name', viewTarget.permission_name],
                ['Key', viewTarget.permission_key],
                ['Description', viewTarget.description ?? '—'],
                ['Created', new Date(viewTarget.date_created).toLocaleString()],
              ] as const
            ).map(([label, value]) => (
              <div key={label}>
                <Text size="sm" c="dimmed">
                  {label}
                </Text>
                <Text mb="md">{value}</Text>
              </div>
            ))}
          </>
        )}
        <Group justify="flex-end">
          <Button variant="default" onClick={() => setViewTarget(null)}>
            Close
          </Button>
        </Group>
      </Modal>

      <Modal
        opened={Boolean(deleteTarget)}
        onClose={() => setDeleteTarget(null)}
        title="Delete permission"
      >
        <Text>
          Are you sure you want to delete <strong>{deleteTarget?.permission_name}</strong>? Roles
          will lose it.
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
