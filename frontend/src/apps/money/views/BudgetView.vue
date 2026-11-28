<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { errorMessage } from '@/api/http'
import { getSummary, type BudgetPeriod, type RecurringItem, type Summary } from '../api'
import AddButton from '../components/AddButton.vue'
import MoneyHeader from '../components/MoneyHeader.vue'
import {
  PERIODS,
  dayLabel,
  describeSchedule,
  money,
  moneyInput,
  parseMoney,
  perPeriod,
  rangeLabel,
} from '../format'
import { useMoneyStore } from '../store'

/**
 * The plan: how long a period is, income, bills, and how much each
 * category gets per period on top of the bills it pays.
 */
const money$ = useMoneyStore()
const summary = ref<Summary | null>(null)
const error = ref('')
const saved = ref('')
const busy = ref(false)

const period = ref<BudgetPeriod>('monthly')
const anchorOn = ref('')
/** Category id → allocation text. */
const allocations = ref<Record<number, string>>({})

const periodLabel = computed(
  () => PERIODS.find((p) => p.value === money$.budget?.period)?.label.toLowerCase() ?? '',
)
const setAside = computed(() => {
  const map = new Map<number, number>()
  for (const row of summary.value?.categories ?? []) if (row.id) map.set(row.id, row.set_aside)
  return map
})
const uncategorisedBills = computed(
  () => summary.value?.categories.find((r) => r.id === null)?.set_aside ?? 0,
)
const plannedIncome = computed(() => summary.value?.income.planned ?? 0)
const budgeted = computed(
  () =>
    money$.activeCategories.reduce(
      (sum, c) =>
        sum + (setAside.value.get(c.id) ?? 0) + (parseMoney(allocations.value[c.id] ?? '') ?? 0),
      0,
    ) + uncategorisedBills.value,
)
const unallocated = computed(() => plannedIncome.value - budgeted.value)
const periodChanged = computed(
  () => period.value !== money$.budget?.period || anchorOn.value !== money$.budget?.anchor_on,
)

function share(item: RecurringItem): number {
  return perPeriod(item.amount, item.schedule.frequency, money$.budget?.period ?? 'monthly')
}

function syncForm(): void {
  const b = money$.budget
  if (!b) return
  period.value = b.period
  anchorOn.value = b.anchor_on
  allocations.value = Object.fromEntries(
    money$.categories.map((c) => [
      c.id,
      moneyInput(b.allocations.find((a) => a.category_id === c.id)?.amount ?? null),
    ]),
  )
}

async function loadSummary(): Promise<void> {
  summary.value = await getSummary(money$.id())
}

async function load(): Promise<void> {
  error.value = ''
  try {
    await money$.init()
    syncForm()
    await loadSummary()
  } catch (e) {
    error.value = errorMessage(e)
  }
}

async function save(what: 'period' | 'allocations'): Promise<void> {
  busy.value = true
  error.value = ''
  saved.value = ''
  try {
    if (what === 'period') {
      await money$.saveBudget({ period: period.value, anchor_on: anchorOn.value })
    } else {
      await money$.saveBudget({
        allocations: Object.entries(allocations.value)
          .map(([id, text]) => ({ category_id: Number(id), amount: parseMoney(text) ?? 0 }))
          .filter((a) => a.amount > 0),
      })
    }
    syncForm()
    await loadSummary()
    saved.value = what
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <main class="narrow stack budget">
    <MoneyHeader @switched="load" />

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="!money$.ready && !error" class="muted">Loading…</p>

    <template v-if="money$.ready && money$.budget">
      <section class="card stack">
        <h2>Budget period</h2>
        <div class="row two">
          <div class="field">
            <label for="budget-period">Every</label>
            <select id="budget-period" v-model="period">
              <option v-for="p in PERIODS" :key="p.value" :value="p.value">{{ p.label }}</option>
            </select>
          </div>
          <div v-if="period !== 'semimonthly'" class="field">
            <label for="budget-anchor">{{
              period === 'monthly' ? 'Starting on day' : 'Lined up with'
            }}</label>
            <input id="budget-anchor" v-model="anchorOn" type="date" required />
          </div>
        </div>
        <p class="muted small">
          <template v-if="period === 'semimonthly'"
            >Periods run 1st–14th and 15th–end of month.</template
          >
          <template v-else-if="period === 'monthly'"
            >Each period starts on that date's day of the month.</template
          >
          <template v-else>Pick one of your paydays so periods line up with your pay.</template>
          <template v-if="summary && !periodChanged">
            Current period: {{ rangeLabel(summary.period.start, summary.period.end) }}.
          </template>
        </p>
        <button v-if="periodChanged" type="button" :disabled="busy" @click="save('period')">
          Save period
        </button>
        <p v-else-if="saved === 'period'" class="muted small" role="status">Saved.</p>
      </section>

      <section class="card stack">
        <div class="row head">
          <h2>Income</h2>
          <RouterLink :to="{ name: 'money-recurring-new', params: { direction: 'income' } }"
            >+ Income</RouterLink
          >
        </div>
        <p v-if="money$.income.length === 0" class="muted">
          Add your pay so the budget knows what it has to work with.
        </p>
        <ul v-else class="items">
          <li v-for="item in money$.income" :key="item.id">
            <RouterLink :to="{ name: 'money-recurring', params: { id: item.id } }" class="line">
              <span class="main">
                <span class="name">{{ item.name }}</span>
                <span class="muted small">
                  {{ describeSchedule(item.schedule) }}
                  <template v-if="item.next_on"> · next {{ dayLabel(item.next_on) }}</template>
                </span>
              </span>
              <span class="amounts">
                <strong>{{ money(item.amount, item.currency) }}</strong>
                <span class="muted small">{{ money(share(item), item.currency) }} / period</span>
              </span>
            </RouterLink>
          </li>
        </ul>
      </section>

      <section class="card stack">
        <div class="row head">
          <h2>Bills</h2>
          <RouterLink :to="{ name: 'money-recurring-new', params: { direction: 'expense' } }"
            >+ Bill</RouterLink
          >
        </div>
        <p v-if="money$.bills.length === 0" class="muted">
          Rent, phone, subscriptions, insurance: anything that repeats.
        </p>
        <ul v-else class="items">
          <li v-for="item in money$.bills" :key="item.id">
            <RouterLink :to="{ name: 'money-recurring', params: { id: item.id } }" class="line">
              <span class="main">
                <span class="name">{{ item.name }}</span>
                <span class="muted small">
                  {{ money$.categoryName(item.category_id) }} ·
                  {{ describeSchedule(item.schedule) }}
                  <template v-if="item.next_on"> · next {{ dayLabel(item.next_on) }}</template>
                </span>
              </span>
              <span class="amounts">
                <strong
                  >{{ item.is_estimate ? '~' : '' }}{{ money(item.amount, item.currency) }}</strong
                >
                <span class="muted small">{{ money(share(item), item.currency) }} / period</span>
              </span>
            </RouterLink>
          </li>
        </ul>
      </section>

      <section class="card stack">
        <h2>
          Each period <span class="muted small">({{ periodLabel }})</span>
        </h2>
        <p class="muted small">
          Bills set money aside every period, so a monthly bill never lands all at once. Add extra
          for everyday spending.
        </p>
        <div class="alloc-head muted small">
          <span>Category</span><span>Bills</span><span>Extra</span>
        </div>
        <div v-for="c in money$.activeCategories" :key="c.id" class="alloc-row">
          <label :for="`alloc-${c.id}`">
            {{ c.name }}
            <span v-if="c.rollover" class="muted small" title="Unspent money carries over">↻</span>
          </label>
          <span class="muted">{{
            setAside.get(c.id) ? money(setAside.get(c.id)!, money$.currency, true) : '—'
          }}</span>
          <input
            :id="`alloc-${c.id}`"
            v-model="allocations[c.id]"
            type="text"
            inputmode="decimal"
            placeholder="0"
          />
        </div>
        <div v-if="uncategorisedBills" class="alloc-row">
          <span>No category</span>
          <span class="muted">{{ money(uncategorisedBills, money$.currency, true) }}</span>
          <span />
        </div>

        <dl class="totals">
          <div>
            <dt>Planned income</dt>
            <dd>{{ money(plannedIncome, money$.currency) }}</dd>
          </div>
          <div>
            <dt>Budgeted</dt>
            <dd>{{ money(budgeted, money$.currency) }}</dd>
          </div>
          <div :class="{ negative: unallocated < 0 }">
            <dt>{{ unallocated < 0 ? 'Over by' : 'Unallocated' }}</dt>
            <dd>{{ money(Math.abs(unallocated), money$.currency) }}</dd>
          </div>
        </dl>
        <button type="button" :disabled="busy" @click="save('allocations')">Save amounts</button>
        <p v-if="saved === 'allocations'" class="muted small" role="status">Saved.</p>
        <RouterLink :to="{ name: 'money-settings' }" class="small"
          >Add or change categories</RouterLink
        >
      </section>
    </template>

    <AddButton />
  </main>
</template>

<style scoped>
.budget {
  padding-bottom: 6rem;
}

h2 {
  margin: 0;
}

.head {
  justify-content: space-between;
}

.small {
  font-size: 0.85rem;
}

.two {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  min-width: 0;
}

.field input {
  min-width: 0;
}

.items {
  margin: 0;
  padding: 0;
  list-style: none;
}

.line {
  display: flex;
  justify-content: space-between;
  gap: 0.75rem;
  padding: 0.55rem 0;
  color: var(--text);
  text-decoration: none;
  border-top: 1px solid var(--border);
}

li:first-child .line {
  border-top: 0;
}

.main,
.amounts {
  display: flex;
  flex-direction: column;
}

.main {
  flex: 1;
  min-width: 0;
}

.amounts {
  flex: none;
  align-items: flex-end;
  white-space: nowrap;
}

.name {
  font-weight: 500;
}

.alloc-head,
.alloc-row {
  display: grid;
  grid-template-columns: 1fr 5rem 6rem;
  align-items: center;
  gap: 0.5rem;
}

.alloc-head span:not(:first-child),
.alloc-row > span {
  text-align: right;
}

.alloc-row label {
  font-weight: 500;
}

.alloc-row input {
  padding: 0.45rem 0.6rem;
  text-align: right;
}

.totals {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
  margin: 0;
  padding-top: 0.75rem;
  border-top: 1px solid var(--border);
}

.totals div {
  display: flex;
  justify-content: space-between;
}

.totals dd {
  margin: 0;
  font-weight: 600;
}

.negative {
  color: var(--danger);
}
</style>
