<script setup lang="ts">
import { z } from 'zod'
import type { FormSubmitEvent } from '@nuxt/ui'

definePageMeta({
  middleware: 'guest',
  layout: false,
})

const schema = z.object({
  email: z.string().min(1, 'Введите email').email('Неверный формат email'),
  password: z.string().min(1, 'Введите пароль'),
})
type Schema = z.output<typeof schema>

const state = reactive({
  email: 'user@example.com',
  password: 'password',
})

const auth = useAuthStore()
const toast = useToast()
const loading = ref(false)
const formError = ref<string | null>(null)

async function onSubmit(event: FormSubmitEvent<Schema>) {
  loading.value = true
  formError.value = null
  try {
    await auth.login(event.data.email, event.data.password)
    toast.add({ title: 'С возвращением!', description: 'Вход выполнен.', color: 'success' })
    await navigateTo('/')
  }
  catch (e) {
    formError.value = extractError(e)
  }
  finally {
    loading.value = false
  }
}

function fillDemo(role: 'user' | 'admin') {
  state.email = role === 'admin' ? 'admin@example.com' : 'user@example.com'
  state.password = 'password'
}
</script>

<template>
  <div class="flex min-h-screen items-center justify-center bg-slate-50 p-4 dark:bg-slate-950">
    <div class="w-full max-w-md">
      <div class="mb-6 flex flex-col items-center gap-2 text-center">
        <span class="flex size-12 items-center justify-center rounded-xl bg-primary-500 text-white">
          <UIcon
            name="i-lucide-check-check"
            class="size-7"
          />
        </span>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
          Вход в Todo
        </h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">
          Laravel API + Nuxt SPA
        </p>
      </div>

      <UCard>
        <UForm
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
            label="Email"
            name="email"
          >
            <UInput
              v-model="state.email"
              type="email"
              placeholder="you@example.com"
              icon="i-lucide-mail"
              autocomplete="email"
              class="w-full"
            />
          </UFormField>

          <UFormField
            label="Пароль"
            name="password"
          >
            <UInput
              v-model="state.password"
              type="password"
              placeholder="••••••••"
              icon="i-lucide-lock"
              autocomplete="current-password"
              class="w-full"
            />
          </UFormField>

          <UButton
            type="submit"
            label="Войти"
            block
            size="lg"
            :loading="loading"
          />
        </UForm>

        <template #footer>
          <div class="space-y-2 text-center text-sm text-slate-500 dark:text-slate-400">
            <p>Демо-аккаунты (пароль: <code class="font-mono">password</code>):</p>
            <div class="flex justify-center gap-2">
              <UButton
                label="Пользователь"
                color="neutral"
                variant="soft"
                size="xs"
                @click="fillDemo('user')"
              />
              <UButton
                label="Администратор"
                color="neutral"
                variant="soft"
                size="xs"
                @click="fillDemo('admin')"
              />
            </div>
          </div>
        </template>
      </UCard>
    </div>
  </div>
</template>
