import type { TaskStatus } from '~/types'

export interface StatusOption {
  value: TaskStatus
  label: string
}

export const STATUS_OPTIONS: StatusOption[] = [
  { value: 'pending', label: 'К выполнению' },
  { value: 'in_progress', label: 'В работе' },
  { value: 'completed', label: 'Выполнено' },
]

const STATUS_LABELS: Record<TaskStatus, string> = {
  pending: 'К выполнению',
  in_progress: 'В работе',
  completed: 'Выполнено',
}

const STATUS_COLORS: Record<TaskStatus, 'neutral' | 'warning' | 'success'> = {
  pending: 'neutral',
  in_progress: 'warning',
  completed: 'success',
}

export function statusLabel(status: TaskStatus): string {
  return STATUS_LABELS[status] ?? status
}

export function statusColor(status: TaskStatus): 'neutral' | 'warning' | 'success' {
  return STATUS_COLORS[status] ?? 'neutral'
}

/** Combined sort options (`column:direction`) for a single select control. */
export interface SortOption {
  value: string
  label: string
}

export const SORT_OPTIONS: SortOption[] = [
  { value: 'created_at:desc', label: 'Сначала новые' },
  { value: 'created_at:asc', label: 'Сначала старые' },
  { value: 'due_date:asc', label: 'Дедлайн: ближайшие' },
  { value: 'due_date:desc', label: 'Дедлайн: дальние' },
  { value: 'title:asc', label: 'Название: А–Я' },
  { value: 'status:asc', label: 'По статусу' },
]

/** Human-friendly date (or an em dash when there is no deadline). */
export function formatDate(date: string | null): string {
  if (!date) return '—'
  return new Date(date).toLocaleDateString('ru-RU', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  })
}

/** True when a deadline is in the past (and the task is not yet done). */
export function isOverdue(dueDate: string | null, status: TaskStatus): boolean {
  if (!dueDate || status === 'completed') return false
  const today = new Date()
  today.setHours(0, 0, 0, 0)
  return new Date(dueDate) < today
}
