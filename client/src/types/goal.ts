export type GoalStatus = 'active' | 'completed' | 'cancelled'

export interface Goal {
  goal_id: string
  user_id: string
  name: string
  description: string | null
  target_amount: string
  current_amount: string
  /** Calendar date, `YYYY-MM-DD`. */
  target_date: string | null
  status: GoalStatus
  date_created: string
  date_updated: string
}
