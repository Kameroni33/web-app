<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { errorMessage } from '@/api/http'
import { createExpense, listExpenses, uploadReceipt, type Expense } from '../api'
import AddButton from '../components/AddButton.vue'
import ExpenseRow from '../components/ExpenseRow.vue'
import MoneyHeader from '../components/MoneyHeader.vue'
import { dayLabel, money, shrinkImage } from '../format'
import { useMoneyStore } from '../store'

/**
 * Expense history, newest first, grouped by day. "Look at later" lists the
 * ones missing details; a receipt photo can be captured straight into it.
 */
const money$ = useMoneyStore()
const route = useRoute()
const router = useRouter()

const expenses = ref<Expense[]>([])
const page = ref(1)
const more = ref(false)
const loaded = ref(false)
const busy = ref(false)
const error = ref('')

const later = computed(() => route.query.later === '1')
const categoryId = computed(() => (route.query.category ? Number(route.query.category) : null))

const days = computed(() => {
  const groups: { date: string; total: number; expenses: Expense[] }[] = []
  for (const expense of expenses.value) {
    let group = groups[groups.length - 1]
    if (!group || group.date !== expense.spent_on) {
      group = { date: expense.spent_on, total: 0, expenses: [] }
      groups.push(group)
    }
    group.expenses.push(expense)
    group.total += expense.home_amount ?? 0
  }
  return groups
})

async function load(reset = true): Promise<void> {
  error.value = ''
  try {
    await money$.init()
    if (reset) page.value = 1
    const result = await listExpenses(money$.id(), {
      incomplete: later.value,
      category_id: categoryId.value ?? undefined,
      page: page.value,
    })
    expenses.value = reset ? result.expenses : [...expenses.value, ...result.expenses]
    more.value = result.more
    loaded.value = true
  } catch (e) {
    error.value = errorMessage(e)
  }
}

function loadMore(): void {
  page.value++
  void load(false)
}

function setFilter(query: Record<string, string | undefined>): void {
  void router.replace({ name: 'money-expenses', query })
}

/** Photo now, details later. */
async function captureReceipt(event: Event): Promise<void> {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  busy.value = true
  error.value = ''
  try {
    const expense = await createExpense(money$.id(), {})
    await uploadReceipt(money$.id(), expense.id, await shrinkImage(file))
    if (later.value) await load()
    else setFilter({ later: '1' })
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    busy.value = false
  }
}

watch(
  () => route.query,
  () => load(),
)
onMounted(() => load())
</script>

<template>
  <main class="narrow stack expenses">
    <MoneyHeader @switched="load()" />

    <div class="row toolbar">
      <div class="tabs" role="group" aria-label="Show">
        <button type="button" :class="{ on: !later }" @click="setFilter({})">All</button>
        <button type="button" :class="{ on: later }" @click="setFilter({ later: '1' })">
          Look at later
        </button>
      </div>
      <label class="receipt-button" :class="{ busy }">
        <input
          type="file"
          accept="image/*"
          capture="environment"
          class="visually-hidden"
          :disabled="busy"
          @change="captureReceipt"
        />
        📷 {{ busy ? 'Saving…' : 'Receipt' }}
      </label>
    </div>

    <p v-if="categoryId" class="row filter-chip">
      <span>{{ money$.categoryName(categoryId) }}</span>
      <button type="button" class="link" @click="setFilter({})">Show all</button>
    </p>

    <p v-if="later" class="muted hint">
      Expenses missing an amount, description or category. They don’t count in your budget until
      they’re filled in.
    </p>

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="!loaded && !error" class="muted">Loading…</p>
    <p v-else-if="loaded && expenses.length === 0" class="muted empty">
      {{ later ? 'Nothing to look at. Nice.' : 'No expenses yet. Tap + to add one.' }}
    </p>

    <section v-for="day in days" :key="day.date" class="day">
      <h2 class="row day-head">
        <span>{{ dayLabel(day.date) }}</span>
        <span v-if="!later" class="muted">{{ money(day.total, money$.currency) }}</span>
      </h2>
      <ul class="card list">
        <ExpenseRow
          v-for="expense in day.expenses"
          :key="expense.id"
          :expense="expense"
          :show-date="false"
        />
      </ul>
    </section>

    <button v-if="more" type="button" class="secondary" @click="loadMore">Show more</button>

    <AddButton />
  </main>
</template>

<style scoped>
.expenses {
  padding-bottom: 6rem;
}

.toolbar {
  flex-wrap: nowrap;
  justify-content: space-between;
}

.tabs {
  display: flex;
  gap: 0.4rem;
}

.tabs button,
.receipt-button {
  padding: 0.35rem 0.85rem;
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--text);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
}

.tabs button.on {
  color: var(--on-accent);
  background: var(--accent);
  border-color: var(--accent);
}

.receipt-button {
  flex: none;
  cursor: pointer;
}

.receipt-button.busy {
  opacity: 0.6;
}

.filter-chip {
  justify-content: space-between;
  padding: 0.4rem 0.8rem;
  background: var(--accent-soft);
  border-radius: 8px;
  font-weight: 600;
}

.hint {
  font-size: 0.9rem;
}

.day {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.day-head {
  justify-content: space-between;
  margin: 0;
  font-size: 0.9rem;
}

.list {
  padding-top: 0.25rem;
  padding-bottom: 0.25rem;
  list-style: none;
}
</style>
