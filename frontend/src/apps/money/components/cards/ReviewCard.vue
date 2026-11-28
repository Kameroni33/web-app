<script setup lang="ts">
import type { Summary } from '../../api'

/** Expenses still missing an amount, description or category. */
defineProps<{ summary: Summary }>()
</script>

<template>
  <RouterLink
    v-if="summary.incomplete_count > 0"
    :to="{ name: 'money-expenses', query: { later: 1 } }"
    class="card review"
  >
    <span class="count">{{ summary.incomplete_count }}</span>
    <span>
      <strong>Look at later</strong>
      <span class="muted">
        {{ summary.incomplete_count === 1 ? 'An expense needs' : 'Expenses need' }} details
      </span>
    </span>
    <span aria-hidden="true" class="chevron">›</span>
  </RouterLink>
</template>

<style scoped>
.review {
  display: flex;
  align-items: center;
  gap: 0.85rem;
  color: var(--text);
  text-decoration: none;
  background: var(--warning-bg);
  border-color: transparent;
}

.review > span:nth-child(2) {
  display: flex;
  flex: 1;
  flex-direction: column;
}

.review .muted {
  color: var(--warning-text);
  font-size: 0.85rem;
}

.count {
  display: grid;
  place-items: center;
  min-width: 2.2rem;
  height: 2.2rem;
  font-weight: 700;
  color: var(--warning-bg);
  background: var(--warning-text);
  border-radius: 999px;
}

.chevron {
  font-size: 1.4rem;
  color: var(--warning-text);
}
</style>
