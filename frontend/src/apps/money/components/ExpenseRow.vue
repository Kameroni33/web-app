<script setup lang="ts">
import { computed } from 'vue'
import type { Expense } from '../api'
import { dayLabel, money } from '../format'
import { useMoneyStore } from '../store'

/** One expense in a list; tapping opens it for editing. */
const props = defineProps<{ expense: Expense; showDate?: boolean }>()
const money$ = useMoneyStore()

const categories = computed(() =>
  props.expense.splits.map((s) => money$.categoryName(s.category_id)).join(' + '),
)
const account = computed(() => money$.accountName(props.expense.account_id))
</script>

<template>
  <li class="expense-row">
    <RouterLink :to="{ name: 'money-expense', params: { id: expense.id } }" class="line">
      <span class="main">
        <span class="description" :class="{ missing: !expense.description }">
          {{ expense.description || 'No description' }}
        </span>
        <span class="meta muted">
          <template v-if="showDate !== false">{{ dayLabel(expense.spent_on) }} · </template>
          <span :class="{ missing: !categories }">{{ categories || 'No category' }}</span>
          <template v-if="account"> · {{ account }}</template>
          <span v-if="expense.has_receipt" class="receipt" title="Has a receipt">🧾</span>
        </span>
      </span>
      <span class="amount">
        <span :class="{ missing: expense.amount === null }">
          {{ expense.amount === null ? 'No amount' : money(expense.amount, expense.currency) }}
        </span>
        <span
          v-if="expense.currency !== money$.currency && expense.home_amount !== null"
          class="muted home"
        >
          {{ money(expense.home_amount, money$.currency) }}
        </span>
      </span>
    </RouterLink>
  </li>
</template>

<style scoped>
.line {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 0.75rem;
  padding: 0.6rem 0;
  color: var(--text);
  text-decoration: none;
  border-top: 1px solid var(--border);
}

.expense-row:first-child .line {
  border-top: 0;
}

.main {
  display: flex;
  flex-direction: column;
  min-width: 0;
}

.description {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-weight: 500;
}

.meta {
  font-size: 0.8rem;
}

.receipt {
  margin-left: 0.3rem;
}

.amount {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  font-weight: 600;
  white-space: nowrap;
}

.home {
  font-size: 0.8rem;
  font-weight: 400;
}

.missing {
  color: var(--warning-text);
  font-style: italic;
}
</style>
