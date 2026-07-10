<script setup lang="ts">
import type { TaskStatus } from '~/types'

defineProps<{ status: TaskStatus }>()
</script>

<template>
  <UBadge
    :color="statusColor(status)"
    variant="subtle"
    class="shrink-0"
  >
    {{ statusLabel(status) }}
  </UBadge>
</template>
