import { useState } from 'react'
import {
  Badge,
  Button,
  Group,
  Modal,
  NumberInput,
  Progress,
  Select,
  Stack,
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
import { createGoal, deleteGoal, fetchGoals, updateGoal } from '../api/goals'
import type { Goal, GoalStatus } from '../types/goal'

const statusOptions: { value: GoalStatus; label: string }[] = [
  { value: 'active', label: 'Active' },
  { value: 'completed', label: 'Completed' },
  { value: 'cancelled', label: 'Cancelled' },
]

const statusColors: Record<GoalStatus, string> = {
  active: 'blue',
  completed: 'green',
  cancelled: 'gray',
}

const goalSchema = z.object({
  name: z.string().min(1, 'Name is required').max(255),
  description: z.string().max(255),
  target_amount: z
    .number({ message: 'Target amount is required' })
    .min(0.01, 'Target amount must be more than 0'),
  current_amount: z
    .number({ message: 'Saved amount is required' })
    .min(0, 'Saved amount must be 0 or more'),
  target_date: z.string(),
  status: z.enum(['active', 'completed', 'cancelled']),
})

type GoalFormValues = z.infer<typeof goalSchema>

/** Parse `YYYY-MM-DD` as local time so the day does not shift with the time zone. */
const formatDate = (date: string | null) =>
  date ? new Date(`${date}T00:00:00`).toLocaleDateString() : '—'

const progressPercent = (goal: Goal) =>
  Math.floor((Number(goal.current_amount) / Number(goal.target_amount)) * 100)

function StatusBadge({ status }: { status: GoalStatus }) {
  // max-content keeps the label from being cut off in a narrow table cell.
  return (
    <Badge color={statusColors[status]} miw="max-content">
      {status}
    </Badge>
  )
}

function GoalProgress({ goal }: { goal: Goal }) {
  const percent = progressPercent(goal)

  return (
    <Stack gap={4} miw={170}>
      <Progress
        value={Math.min(percent, 100)}
        color={percent >= 100 ? 'green' : 'blue'}
        aria-label={`${goal.name} progress`}
      />
      <Text size="xs" c="dimmed" style={{ whiteSpace: 'nowrap' }}>
        ₱{goal.current_amount} of ₱{goal.target_amount} ({percent}%)
      </Text>
    </Stack>
  )
}

const columns: CrudTableColumn<Goal>[] = [
  { key: 'name', label: 'Name' },
  { key: 'progress', label: 'Progress', render: (row) => <GoalProgress goal={row} /> },
  { key: 'target_date', label: 'Target date', render: (row) => formatDate(row.target_date) },
  { key: 'status', label: 'Status', render: (row) => <StatusBadge status={row.status} /> },
]

export function GoalsPage() {
  const [formOpened, { open: openForm, close: closeForm }] = useDisclosure(false)
  const [deleteTarget, setDeleteTarget] = useState<Goal | null>(null)
  const [viewTarget, setViewTarget] = useState<Goal | null>(null)
  const [editing, setEditing] = useState<Goal | null>(null)
  const [reloadKey, setReloadKey] = useState(0)
  const [submitting, setSubmitting] = useState(false)

  const form = useForm<GoalFormValues>({
    initialValues: {
      name: '',
      description: '',
      target_amount: 0,
      current_amount: 0,
      target_date: '',
      status: 'active',
    },
    validate: zod4Resolver(goalSchema),
  })

  const reload = () => setReloadKey((key) => key + 1)

  const handleCreate = () => {
    setEditing(null)
    form.reset()
    openForm()
  }

  const handleEdit = (goal: Goal) => {
    setEditing(goal)
    form.setValues({
      name: goal.name,
      description: goal.description ?? '',
      target_amount: Number(goal.target_amount),
      current_amount: Number(goal.current_amount),
      target_date: goal.target_date ?? '',
      status: goal.status,
    })
    openForm()
  }

  const handleSubmit = async (values: GoalFormValues) => {
    setSubmitting(true)
    const payload = {
      ...values,
      description: values.description || null,
      target_date: values.target_date || null,
    }
    try {
      if (editing) {
        await updateGoal(editing.goal_id, payload)
        notifications.show({ message: 'Goal updated', color: 'green' })
      } else {
        await createGoal(payload)
        notifications.show({ message: 'Goal created', color: 'green' })
      }
      closeForm()
      reload()
    } catch (err) {
      if (isAxiosError(err) && err.response?.status === 422) {
        const apiErrors = err.response.data?.errors as Record<string, string[]> | undefined
        if (apiErrors) {
          form.setErrors(
            Object.fromEntries(
              Object.entries(apiErrors).map(([field, msgs]) => [field, msgs[0]]),
            ),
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
      await deleteGoal(deleteTarget.goal_id)
      notifications.show({ message: 'Goal deleted', color: 'green' })
      setDeleteTarget(null)
      reload()
    } catch {
      notifications.show({ message: 'Failed to delete goal', color: 'red' })
    }
  }

  return (
    <>
      <Stack gap="lg" p="xl">
        <CrudTable
          title="Goals"
          columns={columns}
          getRowId={(row) => row.goal_id}
          fetchPage={fetchGoals}
          onCreate={handleCreate}
          onView={setViewTarget}
          onEdit={handleEdit}
          onDelete={setDeleteTarget}
          searchPlaceholder="Search goals…"
          reloadKey={reloadKey}
        />
      </Stack>

      <Modal
        opened={formOpened}
        onClose={closeForm}
        title={
          <Title order={4} component="span" c="dark.9" fw={700}>
            {editing ? 'Edit goal' : 'New goal'}
          </Title>
        }
      >
        <form onSubmit={form.onSubmit(handleSubmit)}>
          <Stack gap="sm">
            <TextInput
              label="Name"
              placeholder="Emergency fund"
              withAsterisk
              {...form.getInputProps('name')}
            />
            <TextInput
              label="Description"
              placeholder="Three months of expenses"
              {...form.getInputProps('description')}
            />
            <NumberInput
              label="Target amount"
              placeholder="0.00"
              withAsterisk
              min={0}
              decimalScale={2}
              {...form.getInputProps('target_amount')}
            />
            <NumberInput
              label="Saved amount"
              placeholder="0.00"
              withAsterisk
              min={0}
              decimalScale={2}
              {...form.getInputProps('current_amount')}
            />
            <TextInput type="date" label="Target date" {...form.getInputProps('target_date')} />
            <Select
              label="Status"
              data={statusOptions}
              allowDeselect={false}
              {...form.getInputProps('status')}
            />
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
          <Title order={4} component="span" c="dark.9" fw={700}>
            Goal details
          </Title>
        }
      >
        {viewTarget && (
          <>
            <Text size="sm" c="dimmed">
              Name
            </Text>
            <Text mb="md">{viewTarget.name}</Text>
            <Text size="sm" c="dimmed">
              Description
            </Text>
            <Text mb="md">{viewTarget.description ?? '—'}</Text>
            <Text size="sm" c="dimmed" mb={4}>
              Progress
            </Text>
            <GoalProgress goal={viewTarget} />
            <Text size="sm" c="dimmed" mt="md">
              Target date
            </Text>
            <Text mb="md">{formatDate(viewTarget.target_date)}</Text>
            <Text size="sm" c="dimmed">
              Status
            </Text>
            <Group mb="md">
              <StatusBadge status={viewTarget.status} />
            </Group>
            <Text size="sm" c="dimmed">
              Created
            </Text>
            <Text mb="md">{new Date(viewTarget.date_created).toLocaleString()}</Text>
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
        title="Delete goal"
      >
        <Text>
          Are you sure you want to delete <strong>{deleteTarget?.name}</strong>?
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
