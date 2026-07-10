<script setup lang="ts">
import type { Task } from '~/types'

const props = defineProps<{
  task: Task
  canModify: boolean
  showOwner?: boolean
}>()

defineEmits<{
  edit: [task: Task]
  delete: [task: Task]
}>()

const overdue = computed(() => isOverdue(props.task.due_date, props.task.status))
</script>

<template>
  <UCard :ui="{ body: 'sm:p-5' }">
    <div class="flex items-start justify-between gap-3">
      <div class="min-w-0 flex-1">
        <h3 class="truncate font-semibold text-slate-900 dark:text-white">
          {{ task.title }}
        </h3>
        <p
          v-if="task.description"
          class="mt-1 line-clamp-2 text-sm text-slate-500 dark:text-slate-400"
        >
          {{ task.description }}
        </p>
      </div>
      <StatusBadge :status="task.status" />
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
      <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
        <span
          class="flex items-center gap-1"
          :class="overdue ? 'font-medium text-red-500' : 'text-slate-500 dark:text-slate-400'"
        >
          <UIcon
            name="i-lucide-calendar"
            class="size-4"
          />
          {{ formatDate(task.due_date) }}
          <UBadge
            v-if="overdue"
            color="error"
            variant="subtle"
            size="sm"
          >
            Просрочено
          </UBadge>
        </span>

        <span
          v-if="showOwner && task.user"
          class="flex items-center gap-1 text-slate-500 dark:text-slate-400"
        >
          <UIcon
            name="i-lucide-user"
            class="size-4"
          />
          {{ task.user.name }}
        </span>
      </div>

      <div
        v-if="canModify"
        class="flex items-center gap-1"
      >
        <UButton
          icon="i-lucide-pencil"
          color="neutral"
          variant="ghost"
          size="sm"
          aria-label="Редактировать"
          @click="$emit('edit', task)"
        />
        <UButton
          icon="i-lucide-trash-2"
          color="error"
          variant="ghost"
          size="sm"
          aria-label="Удалить"
          @click="$emit('delete', task)"
        />
      </div>
    </div>
  </UCard>
</template>
