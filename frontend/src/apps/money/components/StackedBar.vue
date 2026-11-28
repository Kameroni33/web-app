<script setup lang="ts">
import { computed } from 'vue'

/**
 * A horizontal bar split into segments, each a share of `total`. Anything
 * past the total shows as an overflow marker in the danger colour.
 */
const props = defineProps<{
  total: number
  segments: { value: number; tone: 'spent' | 'upcoming' }[]
  label: string
}>()

const parts = computed(() => {
  const sum = props.segments.reduce((s, x) => s + Math.max(0, x.value), 0)
  const scale = Math.max(props.total, sum, 1)
  return props.segments
    .filter((s) => s.value > 0)
    .map((s) => ({ ...s, width: `${(s.value / scale) * 100}%` }))
})
const over = computed(
  () => props.segments.reduce((s, x) => s + Math.max(0, x.value), 0) > props.total,
)
</script>

<template>
  <div class="bar" :class="{ over }" role="img" :aria-label="label">
    <span v-for="(part, i) in parts" :key="i" :class="part.tone" :style="{ width: part.width }" />
  </div>
</template>

<style scoped>
.bar {
  display: flex;
  height: 0.6rem;
  overflow: hidden;
  background: var(--accent-soft);
  border-radius: 999px;
}

.bar span {
  height: 100%;
}

.spent {
  background: var(--accent);
}

.upcoming {
  background: repeating-linear-gradient(
    -45deg,
    var(--accent),
    var(--accent) 3px,
    transparent 3px,
    transparent 6px
  );
  opacity: 0.6;
}

.over .spent,
.over .upcoming {
  background: var(--danger);
}
</style>
