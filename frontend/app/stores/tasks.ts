import type { Paginated, PaginationMeta, Task, TaskListParams, TaskPayload } from '~/types'

export const useTasksStore = defineStore('tasks', () => {
  const items = ref<Task[]>([])
  const meta = ref<PaginationMeta | null>(null)
  const pending = ref(false)
  const error = ref<string | null>(null)

  async function fetchTasks(params: TaskListParams): Promise<void> {
    const api = useApi()
    pending.value = true
    error.value = null

    const query: Record<string, string | number> = {
      page: params.page ?? 1,
      per_page: params.per_page ?? 10,
    }
    if (params.status) query.status = params.status
    if (params.search) query.search = params.search
    if (params.sort) query.sort = params.sort
    if (params.direction) query.direction = params.direction

    try {
      const res = await api<Paginated<Task>>('/tasks', { query })
      items.value = res.data
      meta.value = res.meta
    }
    catch (e) {
      error.value = extractError(e)
      items.value = []
      meta.value = null
    }
    finally {
      pending.value = false
    }
  }

  async function createTask(payload: TaskPayload): Promise<Task> {
    const api = useApi()
    const res = await api<{ data: Task }>('/tasks', { method: 'POST', body: payload })
    return res.data
  }

  async function updateTask(id: number, payload: Partial<TaskPayload>): Promise<Task> {
    const api = useApi()
    const res = await api<{ data: Task }>(`/tasks/${id}`, { method: 'PATCH', body: payload })
    return res.data
  }

  async function deleteTask(id: number): Promise<void> {
    const api = useApi()
    await api(`/tasks/${id}`, { method: 'DELETE' })
  }

  return { items, meta, pending, error, fetchTasks, createTask, updateTask, deleteTask }
})
