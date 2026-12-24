import type { ComponentType } from 'react'
import { ActionIcon, Group, Menu } from '@mantine/core'
import { IconDotsVertical } from '@tabler/icons-react'
import classes from './cards.module.css'

export interface StatPill {
  text: string
  tone: 'good' | 'bad'
}

export function StatCard({
  label,
  value,
  icon: Icon,
  pill,
  action,
}: {
  label: string
  value: string
  icon: ComponentType<{ size?: number | string; stroke?: number }>
  pill?: StatPill
  /** Shown in the card's menu; the menu is hidden without it. */
  action?: { label: string; onClick: () => void }
}) {
  return (
    <div className={classes.stat}>
      <Group justify="space-between" align="flex-start" wrap="nowrap">
        <div className={classes.tile}>
          <Icon size={28} stroke={1.6} />
        </div>
        {action && (
          <Menu position="bottom-end" withinPortal>
            <Menu.Target>
              <ActionIcon variant="subtle" color="dark" aria-label={`${label} options`}>
                <IconDotsVertical size={18} />
              </ActionIcon>
            </Menu.Target>
            <Menu.Dropdown>
              <Menu.Item onClick={action.onClick}>{action.label}</Menu.Item>
            </Menu.Dropdown>
          </Menu>
        )}
      </Group>

      <div className={classes.body}>
        <div className={classes.pillSlot}>
          {pill && <span className={`${classes.pill} ${classes[pill.tone]}`}>{pill.text}</span>}
        </div>
        <div className={classes.value}>{value}</div>
        <div className={classes.label}>{label}</div>
      </div>
    </div>
  )
}
