import { Text } from '@mantine/core'
import { IconClover } from '@tabler/icons-react'
import classes from './cards.module.css'

export function BalanceCard({
  name,
  label,
  value,
}: {
  name: string
  label: string
  value: string
}) {
  return (
    <div className={classes.balance}>
      <IconClover size={40} stroke={2} className={classes.mark} />
      <div className={classes.balanceName}>{name}</div>
      <div className={classes.balanceFooter}>
        <Text size="sm">{label}</Text>
        <div className={classes.value}>{value}</div>
      </div>
    </div>
  )
}
