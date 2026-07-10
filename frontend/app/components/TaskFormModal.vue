<script setup lang="ts">
import { z } from 'zod'
import type { FormError, FormSubmitEvent } from '@nuxt/ui'
import type { Task, TaskStatus } from '~/types'

const open = defineModel<boolean>('open', { required: true })

const props = defineProps<{ task?: Task | null }>()
const emit = defineEmits<{ saved: [] }>()

const isEdit = computed(() => Boolean(props.task))

const schema = z.object({
  title: z.string().min(3, 'Минимум 3 символа').max(255, 'Максимум 255 символов'),
  description: z.string().max(5000, 'Максимум 5000 символов').optional(),
  due_date: z.string().optional(),
  status: z.enum(['pending', 'in_progress', 'completed']),
})
type Schema = z.output<typeof schema>

const state = reactive<{
  title: string
  description: string
  due_date: string
  status: TaskStatus
}>({
  title: '',
  description: '',
  due_date: '',
  status: 'pending',
})

// Reset the form each time the modal opens, seeding from the task on edit.
watch(open, (isOpen) => {
  if (!isOpen) return
  state.title = props.task?.title ?? ''
  state.description = props.task?.description ?? ''
  state.due_date = props.task?.due_date ?? ''
  state.status = props.task?.status ?? 'pending'
  formError.value = null
})

const tasksStore = useTasksStore()
const toast = useToast()
const loading = ref(false)
const formError = ref<string | null>(null)
const form = useTemplateRef('form')

async function onSubmit(event: FormSubmitEvent<Schema>) {
  loading.value = true
  formError.value = null

  const description = event.data.description?.trim()
  const payload = {
    title: event.data.title.trim(),
    description: description || null,
    due_date: event.data.due_date || null,
    status: event.data.status,
  }

  try {
    if (props.task) {
      await tasksStore.updateTask(props.task.id, payload)
      toast.add({ title: 'Задача обновлена', color: 'success' })
    }
    else {
      await tasksStore.createTask(payload)
      toast.add({ title: 'Задача создана', color: 'success' })
    }
    open.value = false
    emit('saved')
  }
  catch (e) {
    // Prefer field-level errors from the API (422); fall back to a banner.
    const fieldErrors = extractValidationErrors(e)
    const errors: FormError[] = Object.entries(fieldErrors)
      .filter(([, messages]) => messages.length > 0)
      .map(([name, messages]) => ({ name, message: messages[0] as string }))

    if (errors.length > 0) {
      form.value?.setErrors(errors)
    }
    else {
      formError.value = extractError(e)
    }
  }
  finally {
    loading.value = false
  }
}
</script>

<template>
  <UModal
    v-model:open="open"
    :title="isEdit ? 'Редактировать задачу' : 'Новая задача'"
    :description="isEdit ? 'Измените поля и сохраните.' : 'Заполните поля и создайте задачу.'"
  >
    <template #body>
      <UForm
        ref="form"
        :schema="schema"
        :state="state"
        class="space-y-4"
        @submit="onSubmit"
      >
        <UAlert
          v-if="formError"
          color="error"
          variant="subtle"
          icon="i-lucide-circle-alert"
          :title="formError"
        />

        <UFormField
          label="Название"
          name="title"
          required
        >
          <UInput
            v-model="state.title"
            placeholder="Что нужно сделать?"
            class="w-full"
          />
        </UFormField>

        <UFormField
          label="Описание"
          name="description"
        >
          <UTextarea
            v-model="state.description"
            :rows="3"
            placeholder="Детали задачи (необязательно)"
            class="w-full"
          />
        </UFormField>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <UFormField
            label="Дедлайн"
            name="due_date"
          >
            <UInput
              v-model="state.due_date"
              type="date"
              class="w-full"
            />
          </UFormField>

          <UFormField
            label="Статус"
            name="status"
          >
            <USelect
              v-model="state.status"
              :items="STATUS_OPTIONS"
              value-key="value"
              class="w-full"
            />
          </UFormField>
        </div>

        <div class="flex justify-end gap-2 pt-2">
          <UButton
            label="Отмена"
            color="neutral"
            variant="outline"
            @click="open = false"
          />
          <UButton
            type="submit"
            :label="isEdit ? 'Сохранить' : 'Создать'"
            :loading="loading"
          />
        </div>
      </UForm>
    </template>
  </UModal>
</template>
