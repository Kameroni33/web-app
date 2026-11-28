<script setup lang="ts">
import { computed } from 'vue'
import type { Summary } from '../../api'
import { money } from '../../format'
import StackedBar from '../StackedBar.vue'

/** Each category's spending and bills against what it has this period. */
const props = defineProps<{ summary: Summary }>()

const rows = computed(() =>
  props.summary.categories.filter((r) => r.available !== 0 || r.spent !== 0 || r.upcoming !== 0),
)
const c = computed(() => props.summary.currency)
</script>

<template>
  <section class="card stack categories">
    <h2>Categories</h2>
    <p v-if="rows.length === 0" class="muted">
      Nothing budgeted yet.
      <RouterLink :to="{ name: 'money-budget' }">Set up your budget</RouterLink>
    </p>
    <ul v-else class="rows">
      <li v-for="row in rows" :key="row.id ?? 'none'">
        <RouterLink
          :to="
            row.id
              ? { name: 'money-expenses', query: { category: row.id } }
              : { name: 'money-budget' }
          "
          class="line"
        >
          <span class="name">{{ row.name }}</span>
          <span class="left" :class="{ negative: row.remaining < 0 }">
            {{ money(Math.abs(row.remaining), c, true) }}
            <span class="muted">{{ row.remaining < 0 ? 'over' : 'left' }}</span>
          </span>
        </RouterLink>
        <StackedBar
          :total="Math.max(row.available, 0)"
          :segments="[
            { value: row.spent, tone: 'spent' },
            { value: row.upcoming, tone: 'upcoming' },
          ]"
          :label="`${row.name}: ${money(row.spent, c)} spent of ${money(row.available, c)}`"
        />
        <p class="detail muted">
          {{ money(row.spent, c, true) }} of {{ money(row.available, c, true) }}
          <template v-if="row.upcoming"> · {{ money(row.upcoming, c, true) }} due</template>
          <template v-if="row.carried">
            · {{ row.carried > 0 ? '+' : '' }}{{ money(row.carried, c, true) }} carried
          </template>
        </p>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.categories {
  gap: 0.75rem;
}

.categories h2 {
  margin: 0;
}

.rows {
  display: flex;
  flex-direction: column;
  gap: 0.85rem;
  margin: 0;
  padding: 0;
  list-style: none;
}

.line {
  display: flex;
  justify-content: space-between;
  gap: 0.5rem;
  margin-bottom: 0.25rem;
  color: var(--text);
  text-decoration: none;
}

.name {
  font-weight: 500;
}

.left {
  font-weight: 600;
  white-space: nowrap;
}

.left .muted {
  font-weight: 400;
  font-size: 0.85rem;
}

.negative {
  color: var(--danger);
}

.detail {
  margin-top: 0.2rem;
  font-size: 0.8rem;
}
</style>
