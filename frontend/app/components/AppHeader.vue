<script setup lang="ts">
const auth = useAuthStore()
const colorMode = useColorMode()

const isDark = computed({
  get: () => colorMode.value === 'dark',
  set: (value: boolean) => {
    colorMode.preference = value ? 'dark' : 'light'
  },
})

const loggingOut = ref(false)

async function onLogout() {
  loggingOut.value = true
  try {
    await auth.logout()
  }
  finally {
    loggingOut.value = false
  }
}
</script>

<template>
  <header class="sticky top-0 z-10 border-b border-slate-200 bg-white/80 backdrop-blur dark:border-slate-800 dark:bg-slate-900/80">
    <UContainer class="flex h-16 items-center justify-between gap-4">
      <div class="flex items-center gap-2">
        <span class="flex size-8 items-center justify-center rounded-lg bg-primary-500 text-white">
          <UIcon
            name="i-lucide-check-check"
            class="size-5"
          />
        </span>
        <span class="text-lg font-semibold text-slate-900 dark:text-white">Todo</span>
      </div>

      <div class="flex items-center gap-2 sm:gap-3">
        <UButton
          :icon="isDark ? 'i-lucide-moon' : 'i-lucide-sun'"
          color="neutral"
          variant="ghost"
          aria-label="Переключить тему"
          @click="isDark = !isDark"
        />

        <div
          v-if="auth.user"
          class="hidden items-center gap-2 sm:flex"
        >
          <UAvatar
            :alt="auth.user.name"
            size="sm"
          />
          <div class="leading-tight">
            <p class="text-sm font-medium text-slate-900 dark:text-white">
              {{ auth.user.name }}
            </p>
            <UBadge
              :color="auth.user.is_admin ? 'primary' : 'neutral'"
              variant="subtle"
              size="sm"
            >
              {{ auth.user.is_admin ? 'Администратор' : 'Пользователь' }}
            </UBadge>
          </div>
        </div>

        <UButton
          label="Выйти"
          icon="i-lucide-log-out"
          color="neutral"
          variant="outline"
          :loading="loggingOut"
          @click="onLogout"
        />
      </div>
    </UContainer>
  </header>
</template>
