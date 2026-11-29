<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import { VueDraggable } from 'vue-draggable-plus'
import { errorMessage } from '@/api/http'
import {
  getSummary,
  type BillSort,
  type BudgetPeriod,
  type RecurringItem,
  type Summary,
} from '../api'
import AddButton from '../components/AddButton.vue'
import MoneyHeader from '../components/MoneyHeader.vue'
import {
  PERIODS,
  dayLabel,
  describeSchedule,
  money,
  moneyInput,
  ordinal,
  parseDate,
  parseMoney,
  perPeriod,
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
/** Weekly and every 2 weeks: a date periods line up with (a payday). */
const anchorOn = ref('')
/** Monthly: the day of the month each period starts on. */
const anchorDay = ref(1)
/** Category id → allocation text. */
const allocations = ref<Record<number, string>>({})

const SORTS: { value: BillSort; label: string }[] = [
  { value: 'custom', label: 'Custom' },
  { value: 'name', label: 'A–Z' },
  { value: 'date', label: 'Date' },
  { value: 'category', label: 'Category' },
]

/** The anchor date to save: monthly periods only use its day. */
const anchorToSave = computed(() =>
  period.value === 'monthly'
    ? `2026-01-${String(anchorDay.value).padStart(2, '0')}`
    : period.value === 'semimonthly'
      ? (money$.budget?.anchor_on ?? anchorOn.value)
      : anchorOn.value,
)
const periodChanged = computed(() => {
  const b = money$.budget
  if (!b) return false
  if (period.value !== b.period) return true
  if (period.value === 'monthly') return anchorDay.value !== parseDate(b.anchor_on).getDate()
  return period.value !== 'semimonthly' && anchorOn.value !== b.anchor_on
})

/** The bill list in the chosen order; dragging only in the hand-picked order. */
const billOrder = ref<RecurringItem[]>([])
watch(
  () => money$.bills,
  (bills) => (billOrder.value = [...bills]),
  { immediate: true },
)
const sortedBills = computed(() => {
  const list = [...money$.bills]
  const position = (id: number | null) => money$.categories.findIndex((c) => c.id === id)
  const byName = (a: RecurringItem, b: RecurringItem) => a.name.localeCompare(b.name)
  switch (money$.billsSort) {
    case 'name':
      return list.sort(byName)
    case 'date':
      return list.sort(
        (a, b) => (a.next_on ?? '9999').localeCompare(b.next_on ?? '9999') || byName(a, b),
      )
    case 'category':
      return list.sort(
        (a, b) =>
          (a.category_id === null ? 1e9 : position(a.category_id)) -
            (b.category_id === null ? 1e9 : position(b.category_id)) || byName(a, b),
      )
    default:
      return list
  }
})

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

function share(item: RecurringItem): number {
  return perPeriod(item.amount, item.schedule.frequency, money$.budget?.period ?? 'monthly')
}

function syncForm(): void {
  const b = money$.budget
  if (!b) return
  period.value = b.period
  anchorOn.value = b.anchor_on
  anchorDay.value = parseDate(b.anchor_on).getDate()
  allocations.value = Object.fromEntries(
    money$.categories.map((c) => [
      c.id,
      moneyInput(b.allocations.find((a) => a.category_id === c.id)?.amount ?? null),
    ]),
  )
}

async function run(action: () => Promise<unknown>): Promise<void> {
  error.value = ''
  try {
    await action()
  } catch (e) {
    error.value = errorMessage(e)
  }
}

async function loadSummary(): Promise<void> {
  summary.value = await getSummary(money$.id())
}

const load = () =>
  run(async () => {
    await money$.init()
    syncForm()
    await loadSummary()
  })

async function save(what: 'period' | 'allocations'): Promise<void> {
  busy.value = true
  saved.value = ''
  await run(async () => {
    if (what === 'period') {
      await money$.saveBudget({ period: period.value, anchor_on: anchorToSave.value })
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
  })
  busy.value = false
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
        <h2>Budget Period</h2>
        <div class="two">
          <div class="field">
            <label for="budget-period">Every</label>
            <select id="budget-period" v-model="period">
              <option v-for="p in PERIODS" :key="p.value" :value="p.value">{{ p.label }}</option>
            </select>
          </div>
          <div v-if="period === 'monthly'" class="field">
            <label for="budget-day">Starts on</label>
            <select id="budget-day" v-model="anchorDay">
              <option v-for="d in 31" :key="d" :value="d">the {{ ordinal(d) }}</option>
            </select>
          </div>
          <div v-else-if="period !== 'semimonthly'" class="field">
            <label for="budget-anchor">Payday</label>
            <input id="budget-anchor" v-model="anchorOn" type="date" required />
          </div>
        </div>
        <button v-if="periodChanged" type="button" :disabled="busy" @click="save('period')">
          Save
        </button>
        <p v-else-if="saved === 'period'" class="muted small" role="status">Saved</p>
      </section>

      <section class="card stack">
        <div class="row head">
          <h2>Income</h2>
          <RouterLink :to="{ name: 'money-recurring-new', params: { direction: 'income' } }">
            + Income
          </RouterLink>
        </div>
        <ul v-if="money$.income.length" class="items">
          <li v-for="item in money$.income" :key="item.id">
            <RouterLink :to="{ name: 'money-recurring', params: { id: item.id } }" class="line">
              <span class="main">
                <span class="name">{{ item.name }}</span>
                <span class="muted small">{{ describeSchedule(item.schedule) }}</span>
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
          <h2>Bills &amp; Subscriptions</h2>
          <RouterLink :to="{ name: 'money-recurring-new', params: { direction: 'expense' } }">
            + Bill
          </RouterLink>
        </div>

        <div v-if="money$.bills.length > 1" class="sorts" role="group" aria-label="Sort bills">
          <button
            v-for="s in SORTS"
            :key="s.value"
            type="button"
            :class="{ on: money$.billsSort === s.value }"
            @click="run(() => money$.setBillsSort(s.value))"
          >
            {{ s.label }}
          </button>
        </div>

        <VueDraggable
          v-if="money$.billsSort === 'custom'"
          v-model="billOrder"
          tag="ul"
          class="items"
          handle=".handle"
          :animation="150"
          @end="run(() => money$.reorderBills(billOrder))"
        >
          <li v-for="item in billOrder" :key="item.id" class="draggable">
            <span class="handle" aria-hidden="true">
              <svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor">
                <circle cx="2" cy="2" r="1.5" />
                <circle cx="8" cy="2" r="1.5" />
                <circle cx="2" cy="8" r="1.5" />
                <circle cx="8" cy="8" r="1.5" />
                <circle cx="2" cy="14" r="1.5" />
                <circle cx="8" cy="14" r="1.5" />
              </svg>
            </span>
            <RouterLink :to="{ name: 'money-recurring', params: { id: item.id } }" class="line">
              <span class="main">
                <span class="name">{{ item.name }}</span>
                <span class="muted small">
                  {{ money$.categoryName(item.category_id) }}
                  <template v-if="item.next_on"> · {{ dayLabel(item.next_on) }}</template>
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
        </VueDraggable>

        <ul v-else class="items">
          <li v-for="item in sortedBills" :key="item.id">
            <RouterLink :to="{ name: 'money-recurring', params: { id: item.id } }" class="line">
              <span class="main">
                <span class="name">{{ item.name }}</span>
                <span class="muted small">
                  {{ money$.categoryName(item.category_id) }}
                  <template v-if="item.next_on"> · {{ dayLabel(item.next_on) }}</template>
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
        <div class="row head">
          <h2>Per Period</h2>
          <RouterLink :to="{ name: 'money-settings' }" class="small">Edit categories</RouterLink>
        </div>
        <div class="alloc-head muted small">
          <span>Category</span><span>Bills</span><span>Extra</span>
        </div>
        <div v-for="c in money$.activeCategories" :key="c.id" class="alloc-row">
          <label :for="`alloc-${c.id}`">
            {{ c.name }}
            <span v-if="c.rollover" class="muted small" title="Carries over">↻</span>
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
            <dt>Income</dt>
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
        <button type="button" :disabled="busy" @click="save('allocations')">Save</button>
        <p v-if="saved === 'allocations'" class="muted small" role="status">Saved</p>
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
  align-items: start;
  gap: 0.75rem;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  min-width: 0;
}

.sorts {
  display: flex;
  gap: 0.35rem;
}

.sorts button {
  padding: 0.25rem 0.7rem;
  font-weight: 500;
  font-size: 0.85rem;
  color: var(--text);
  background: var(--bg);
  border: 1px solid var(--border);
  border-radius: 999px;
}

.sorts button.on {
  color: var(--on-accent);
  background: var(--accent);
  border-color: var(--accent);
}

.items {
  margin: 0;
  padding: 0;
  list-style: none;
}

.items li {
  border-top: 1px solid var(--border);
}

.items li:first-child {
  border-top: 0;
}

.draggable {
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

.handle {
  display: grid;
  place-items: center;
  padding: 0.5rem 0.2rem;
  color: var(--muted);
  cursor: grab;
  touch-action: none;
}

.line {
  display: flex;
  flex: 1;
  justify-content: space-between;
  gap: 0.75rem;
  min-width: 0;
  padding: 0.55rem 0;
  color: var(--text);
  text-decoration: none;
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
