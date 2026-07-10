<script setup lang="ts">
import type { TaskStatus } from '~/types'

const search = defineModel<string>('search', { required: true })
const status = defineModel<TaskStatus | ''>('status', { required: true })
const sort = defineModel<string>('sort', { required: true })

// reka-ui forbids an empty-string select value (it's reserved for clearing),
// so "all statuses" uses the sentinel `all` and maps back to '' externally.
const ALL = 'all'
const statusItems = [
  { value: ALL, label: 'Все статусы' },
  ...STATUS_OPTIONS,
]
const statusProxy = computed<string>({
  get: () => status.value || ALL,
  set: (value) => {
    status.value = value === ALL ? '' : (value as TaskStatus)
  },
})
</script>

<template>
  <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
    <UInput
      v-model="search"
      icon="i-lucide-search"
      placeholder="Поиск по названию или описанию…"
      aria-label="Поиск задач"
      class="flex-1"
      :ui="{ trailing: 'pe-1' }"
    >
      <template
        v-if="search"
        #trailing
      >
        <UButton
          icon="i-lucide-x"
          color="neutral"
          variant="link"
          size="sm"
          aria-label="Очистить поиск"
          @click="search = ''"
        />
      </template>
    </UInput>

    <USelect
      v-model="statusProxy"
      :items="statusItems"
      value-key="value"
      placeholder="Статус"
      icon="i-lucide-filter"
      aria-label="Фильтр по статусу"
      class="w-full sm:w-44"
    />

    <USelect
      v-model="sort"
      :items="SORT_OPTIONS"
      value-key="value"
      icon="i-lucide-arrow-up-down"
      aria-label="Сортировка"
      class="w-full sm:w-52"
    />
  </div>
</template>
