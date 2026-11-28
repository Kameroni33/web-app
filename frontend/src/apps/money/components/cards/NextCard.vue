<script setup lang="ts">
import { computed } from 'vue'
import type { Summary } from '../../api'
import { dayLabel, daysUntil, money } from '../../format'

/** The next bill and the next payday. */
const props = defineProps<{ summary: Summary }>()

const bill = computed(() => props.summary.coming_up.find((c) => c.direction === 'expense'))
const payday = computed(() => props.summary.coming_up.find((c) => c.direction === 'income'))

function when(ymd: string): string {
  const days = daysUntil(ymd)
  return days > 1 && days < 7 ? `${dayLabel(ymd)} · in ${days} days` : dayLabel(ymd)
}
</script>

<template>
  <section class="card next">
    <div class="item">
      <span class="label muted">Next bill</span>
      <template v-if="bill">
        <RouterLink :to="{ name: 'money-recurring', params: { id: bill.item_id } }" class="name">
          {{ bill.name }}
        </RouterLink>
        <strong class="amount">
          {{ bill.is_estimate ? '~' : '' }}{{ money(bill.amount, bill.currency) }}
        </strong>
        <span class="muted when">{{ when(bill.due_on) }}</span>
      </template>
      <span v-else class="muted">None in the next 45 days</span>
    </div>
    <div class="item">
      <span class="label muted">Next payday</span>
      <template v-if="payday">
        <RouterLink :to="{ name: 'money-recurring', params: { id: payday.item_id } }" class="name">
          {{ payday.name }}
        </RouterLink>
        <strong class="amount">{{ money(payday.amount, payday.currency) }}</strong>
        <span class="muted when">{{ when(payday.due_on) }}</span>
      </template>
      <RouterLink v-else :to="{ name: 'money-recurring-new', params: { direction: 'income' } }">
        Add income
      </RouterLink>
    </div>
  </section>
</template>

<style scoped>
.next {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.item {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.label {
  font-size: 0.8rem;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.name {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: var(--text);
  font-weight: 500;
  text-decoration: none;
}

.amount {
  font-size: 1.3rem;
}

.when {
  font-size: 0.85rem;
}
</style>
