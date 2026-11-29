import { api } from '../lib/api'
import type { Goal, GoalStatus } from '../types/goal'
import type { PaginatedResponse } from '../types/pagination'

export interface GoalInput {
  name: string
  description?: string | null
  target_amount: number
  current_amount: number
  target_date?: string | null
  status: GoalStatus
}

export function fetchGoals(params: {
  page: number
  perPage: number
  search: string
}): Promise<PaginatedResponse<Goal>> {
  return api
    .get<PaginatedResponse<Goal>>('/goals', {
      params: {
        page: params.page,
        per_page: params.perPage,
        search: params.search || undefined,
      },
    })
    .then((res) => res.data)
}

export function createGoal(input: GoalInput): Promise<Goal> {
  return api.post<Goal>('/goals', input).then((res) => res.data)
}

export function updateGoal(goalId: string, input: GoalInput): Promise<Goal> {
  return api.put<Goal>(`/goals/${goalId}`, input).then((res) => res.data)
}

export function deleteGoal(goalId: string): Promise<void> {
  return api.delete(`/goals/${goalId}`).then(() => undefined)
}
