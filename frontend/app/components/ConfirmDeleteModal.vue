<script setup lang="ts">
import type { Task } from '~/types'

const open = defineModel<boolean>('open', { required: true })

const props = defineProps<{ task: Task | null }>()
const emit = defineEmits<{ deleted: [] }>()

const tasksStore = useTasksStore()
const toast = useToast()
const loading = ref(false)

async function confirm() {
  if (!props.task) return
  loading.value = true
  try {
    await tasksStore.deleteTask(props.task.id)
    toast.add({ title: 'Задача удалена', color: 'success' })
    open.value = false
    emit('deleted')
  }
  catch (e) {
    toast.add({ title: extractError(e), color: 'error' })
  }
  finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    title="Удалить задачу?"
    :ui="{ footer: 'justify-end' }"
  >
    <template #body>
      <p class="text-sm text-slate-600 dark:text-slate-300">
        Задача <span class="font-medium">«{{ task?.title }}»</span> будет удалена без возможности восстановления.
      </p>
    </template>

    <template #footer="{ close }">
      <UButton
        label="Отмена"
        color="neutral"
        variant="outline"
        @click="close"
      />
      <UButton
        label="Удалить"
        color="error"
        icon="i-lucide-trash-2"
        :loading="loading"
        @click="confirm"
      />
    </template>
  </UModal>
</template>
