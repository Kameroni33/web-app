<script setup lang="ts">
import type { Summary } from '../../api'
import { money, rangeLabel } from '../../format'

/** How far under or over budget each recent finished period ended. */
defineProps<{ summary: Summary }>()
</script>

<template>
  <section v-if="summary.history.length" class="card stack history">
    <h2>Past Periods</h2>
    <ul class="list">
      <li v-for="p in summary.history" :key="p.start" class="line">
        <span class="when">{{ rangeLabel(p.start, p.end) }}</span>
        <span class="result" :class="p.difference < 0 ? 'over' : 'under'">
          {{ money(Math.abs(p.difference), summary.currency, true) }}
          <span class="muted">{{ p.difference < 0 ? 'over' : 'under' }}</span>
        </span>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.history {
  gap: 0.5rem;
}

.history h2 {
  margin: 0;
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.line {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.4rem 0;
  border-top: 1px solid var(--border);
}

.line:first-child {
  border-top: 0;
}

.result {
  font-weight: 600;
  white-space: nowrap;
}

.result .muted {
  font-weight: 400;
  font-size: 0.85rem;
}

.over {
  color: var(--danger);
}
</style>
