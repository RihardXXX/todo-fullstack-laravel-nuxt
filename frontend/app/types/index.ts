export type TaskStatus = 'pending' | 'in_progress' | 'completed'

export type UserRole = 'admin' | 'user'

export interface User {
  id: number
  name: string
  email: string
  role: UserRole
  is_admin: boolean
}

export interface Task {
  id: number
  user_id: number
  title: string
  description: string | null
  due_date: string | null
  status: TaskStatus
  created_at: string
  updated_at: string
  user?: User
}

export interface LoginResponse {
  user: User
  token: string
}

export interface PaginationMeta {
  current_page: number
  from: number | null
  last_page: number
  per_page: number
  to: number | null
  total: number
}

export interface Paginated<T> {
  data: T[]
  meta: PaginationMeta
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
}

export interface TaskPayload {
  title: string
  description?: string | null
  due_date?: string | null
  status?: TaskStatus
}

export type TaskSort = 'due_date' | 'created_at' | 'status' | 'title'
export type SortDirection = 'asc' | 'desc'

export interface TaskListParams {
  status?: TaskStatus | ''
  search?: string
  sort?: TaskSort
  direction?: SortDirection
  page?: number
  per_page?: number
}

export interface ApiError {
  message: string
  errors?: Record<string, string[]>
}
