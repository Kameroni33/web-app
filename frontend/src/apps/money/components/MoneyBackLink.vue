<script setup lang="ts">
import { computed } from 'vue'
import { useRouter, type RouteLocationRaw } from 'vue-router'
import { useAppNavigation } from '@/composables/useAppNavigation'
import { previousPath } from '@/router/navigation'

/**
 * "‹ Insights", "‹ Budget"…: back to whichever Money page this one was
 * opened from, so back links and the back gesture always agree. Opened
 * directly, it goes to `to` instead.
 */
const props = defineProps<{ to: RouteLocationRaw; label: string }>()
const router = useRouter()
const nav = useAppNavigation()

const LABELS: Record<string, string> = {
  money: 'Insights',
  'money-expenses': 'Expenses',
  'money-budget': 'Budget',
  'money-settings': 'Settings',
}

const previous = computed(() => {
  const path = previousPath()
  return path ? router.resolve(path) : null
})
const label = computed(
  () => LABELS[String(previous.value?.name)] ?? (previous.value ? 'Back' : props.label),
)
const href = computed(() => previous.value?.href ?? router.resolve(props.to).href)
</script>

<template>
  <a :href="href" class="back-link" @click.prevent="nav.backOr(props.to)">‹ {{ label }}</a>
</template>
