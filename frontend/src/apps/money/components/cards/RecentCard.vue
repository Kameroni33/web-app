<script setup lang="ts">
import type { Summary } from '../../api'
import ExpenseRow from '../ExpenseRow.vue'

/** The last few expenses logged. */
defineProps<{ summary: Summary }>()
</script>

<template>
  <section class="card stack recent">
    <div class="row head">
      <h2>Recent</h2>
      <RouterLink :to="{ name: 'money-expenses' }">All expenses</RouterLink>
    </div>
    <p v-if="summary.recent.length === 0" class="muted">No expenses yet.</p>
    <ul v-else class="list">
      <ExpenseRow v-for="expense in summary.recent" :key="expense.id" :expense="expense" />
    </ul>
  </section>
</template>

<style scoped>
.recent {
  gap: 0.25rem;
}

.head {
  justify-content: space-between;
}

.head h2 {
  margin: 0;
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}
</style>
