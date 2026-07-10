<script setup lang="ts">
import type { SortDirection, Task, TaskListParams, TaskSort, TaskStatus } from '~/types'

definePageMeta({ middleware: 'auth' })

const route = useRoute()
const router = useRouter()
const tasksStore = useTasksStore()
const auth = useAuthStore()

const PER_PAGE = 10

const DEFAULT_SORT = 'created_at:desc'
const VALID_STATUSES: readonly TaskStatus[] = ['pending', 'in_progress', 'completed']
const VALID_SORTS = SORT_OPTIONS.map(o => o.value)

function qstr(value: unknown): string {
  return typeof value === 'string' ? value : ''
}

// URL params are untrusted (hand-edited/stale links) — validate them.
function parseStatus(value: unknown): TaskStatus | '' {
  const s = qstr(value)
  return (VALID_STATUSES as readonly string[]).includes(s) ? (s as TaskStatus) : ''
}
function parseSortValue(value: unknown): string {
  const s = qstr(value)
  return VALID_SORTS.includes(s) ? s : DEFAULT_SORT
}
function parsePage(value: unknown): number {
  const n = Number(value)
  return Number.isInteger(n) && n > 0 ? n : 1
}

// Filter state seeded from the URL so links/reloads are shareable.
const search = ref(qstr(route.query.search))
const status = ref<TaskStatus | ''>(parseStatus(route.query.status))
const sort = ref(parseSortValue(route.query.sort))
const page = ref(parsePage(route.query.page))

const debouncedSearch = refDebounced(search, 400)

// Any filter change (but not paging) returns to the first page.
watch([debouncedSearch, status, sort], () => {
  page.value = 1
})

function parseSort(value: string): { sort: TaskSort, direction: SortDirection } {
  const [column, direction] = value.split(':')
  return {
    sort: (column ?? 'created_at') as TaskSort,
    direction: (direction ?? 'desc') as SortDirection,
  }
}

const params = computed<TaskListParams>(() => {
  const parsed = parseSort(sort.value)
  return {
    search: debouncedSearch.value || undefined,
    status: status.value || undefined,
    sort: parsed.sort,
    direction: parsed.direction,
    page: page.value,
    per_page: PER_PAGE,
  }
})

function buildQuery(p: TaskListParams): Record<string, string> {
  const query: Record<string, string> = {}
  if (p.search) query.search = p.search
  if (p.status) query.status = p.status
  if (sort.value !== DEFAULT_SORT) query.sort = sort.value
  if ((p.page ?? 1) > 1) query.page = String(p.page)
  return query
}

// Guards against reacting to our own router.replace below.
let syncingUrl = false

// Sync URL + (re)load whenever effective params change.
watch(params, (p) => {
  syncingUrl = true
  Promise.resolve(router.replace({ query: buildQuery(p) })).finally(() => {
    syncingUrl = false
  })
  tasksStore.fetchTasks(p)
}, { immediate: true })

// Keep filters in sync with external URL changes (browser back/forward).
watch(() => route.query, (q) => {
  if (syncingUrl) return
  search.value = qstr(q.search)
  status.value = parseStatus(q.status)
  sort.value = parseSortValue(q.sort)
  page.value = parsePage(q.page)
})

const hasActiveFilters = computed(() => Boolean(debouncedSearch.value || status.value))
const showOwner = computed(() => auth.isAdmin)

function canModify(task: Task): boolean {
  return auth.isAdmin || task.user_id === auth.user?.id
}

// Modal state
const formOpen = ref(false)
const editingTask = ref<Task | null>(null)
const deleteOpen = ref(false)
const deletingTask = ref<Task | null>(null)

function openCreate() {
  editingTask.value = null
  formOpen.value = true
}
function openEdit(task: Task) {
  editingTask.value = task
  formOpen.value = true
}
function openDelete(task: Task) {
  deletingTask.value = task
  deleteOpen.value = true
}

function reload() {
  tasksStore.fetchTasks(params.value)
}

function resetFilters() {
  search.value = ''
  status.value = ''
  sort.value = 'created_at:desc'
  page.value = 1
}
</script>

<template>
  <div class="space-y-6">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
          {{ auth.isAdmin ? 'Все задачи' : 'Мои задачи' }}
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">
          <template v-if="tasksStore.meta">
            Всего: {{ tasksStore.meta.total }}
          </template>
          <template v-else>
            Управление задачами
          </template>
        </p>
      </div>
      <UButton
        label="Новая задача"
        icon="i-lucide-plus"
        size="lg"
        @click="openCreate"
      />
    </div>

    <TaskFilters
      v-model:search="search"
      v-model:status="status"
      v-model:sort="sort"
    />

    <!-- Error -->
    <UAlert
      v-if="tasksStore.error"
      color="error"
      variant="subtle"
      icon="i-lucide-circle-alert"
      :title="tasksStore.error"
      :actions="[{ label: 'Повторить', color: 'error', variant: 'outline', onClick: reload }]"
    />

    <!-- Loading skeletons (first load) -->
    <div
      v-else-if="tasksStore.pending && !tasksStore.items.length"
      class="space-y-3"
    >
      <USkeleton
        v-for="n in 5"
        :key="n"
        class="h-28 w-full rounded-lg"
      />
    </div>

    <!-- Empty state -->
    <div
      v-else-if="!tasksStore.items.length"
      class="flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed border-slate-300 py-16 text-center dark:border-slate-700"
    >
      <span class="flex size-14 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800">
        <UIcon
          name="i-lucide-clipboard-list"
          class="size-7 text-slate-400"
        />
      </span>
      <div>
        <p class="font-medium text-slate-900 dark:text-white">
          {{ hasActiveFilters ? 'Ничего не найдено' : 'Пока нет задач' }}
        </p>
        <p class="text-sm text-slate-500 dark:text-slate-400">
          {{ hasActiveFilters ? 'Попробуйте изменить фильтры или поиск.' : 'Создайте первую задачу, чтобы начать.' }}
        </p>
      </div>
      <UButton
        v-if="hasActiveFilters"
        label="Сбросить фильтры"
        color="neutral"
        variant="outline"
        icon="i-lucide-x"
        @click="resetFilters"
      />
      <UButton
        v-else
        label="Новая задача"
        icon="i-lucide-plus"
        @click="openCreate"
      />
    </div>

    <!-- Task list -->
    <div
      v-else
      class="space-y-3"
      :class="{ 'opacity-60': tasksStore.pending }"
    >
      <TaskCard
        v-for="task in tasksStore.items"
        :key="task.id"
        :task="task"
        :can-modify="canModify(task)"
        :show-owner="showOwner"
        @edit="openEdit"
        @delete="openDelete"
      />
    </div>

    <!-- Pagination -->
    <div
      v-if="tasksStore.meta && tasksStore.meta.last_page > 1"
      class="flex justify-center pt-2"
    >
      <UPagination
        v-model:page="page"
        :total="tasksStore.meta.total"
        :items-per-page="PER_PAGE"
      />
    </div>

    <TaskFormModal
      v-model:open="formOpen"
      :task="editingTask"
      @saved="reload"
    />
    <ConfirmDeleteModal
      v-model:open="deleteOpen"
      :task="deletingTask"
      @deleted="reload"
    />
  </div>
</template>
