<script setup lang="ts">
import type { Summary } from '../../api'
import { dayLabel, money } from '../../format'

/** Bills and paydays over the next few weeks. */
defineProps<{ summary: Summary }>()
</script>

<template>
  <section class="card stack coming">
    <h2>Coming up</h2>
    <p v-if="summary.coming_up.length === 0" class="muted">
      Nothing scheduled.
      <RouterLink :to="{ name: 'money-budget' }">Add income and bills</RouterLink>
    </p>
    <ul v-else class="list">
      <li v-for="item in summary.coming_up" :key="`${item.item_id}-${item.due_on}`">
        <RouterLink :to="{ name: 'money-recurring', params: { id: item.item_id } }" class="line">
          <span class="when muted">{{ dayLabel(item.due_on) }}</span>
          <span class="name">{{ item.name }}</span>
          <span class="amount" :class="{ income: item.direction === 'income' }">
            {{ item.direction === 'income' ? '+' : '' }}{{ item.is_estimate ? '~' : ''
            }}{{ money(item.amount, item.currency) }}
          </span>
        </RouterLink>
      </li>
    </ul>
  </section>
</template>

<style scoped>
.coming {
  gap: 0.5rem;
}

.coming h2 {
  margin: 0;
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.line {
  display: grid;
  grid-template-columns: 6.5rem 1fr auto;
  gap: 0.5rem;
  padding: 0.4rem 0;
  color: var(--text);
  text-decoration: none;
  border-top: 1px solid var(--border);
}

li:first-child .line {
  border-top: 0;
}

.when {
  font-size: 0.85rem;
  white-space: nowrap;
}

.name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.amount {
  font-weight: 600;
  white-space: nowrap;
}

.amount.income {
  color: var(--accent);
}
</style>
