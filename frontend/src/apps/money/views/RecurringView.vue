<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue'
import BackLink from '@/components/BackLink.vue'
import { useAppNavigation } from '@/composables/useAppNavigation'
import { errorMessage } from '@/api/http'
import {
  CURRENCIES,
  changeDate,
  type Currency,
  type Frequency,
  type RecurringInput,
  type RecurringItem,
  type ScheduleRule,
} from '../api'
import {
  FREQUENCIES,
  dayLabel,
  describeSchedule,
  money,
  moneyInput,
  ordinal,
  parseMoney,
  perPeriod,
  ruleLabels,
  today,
} from '../format'
import { useMoneyStore } from '../store'

/** Add or edit income or a bill, and adjust single dates of it. */
const props = defineProps<{ id?: string; direction?: 'income' | 'expense' }>()
const money$ = useMoneyStore()
const nav = useAppNavigation()
const back = { name: 'money-budget' }

const existing = computed<RecurringItem | null>(
  () => (props.id ? money$.recurring.find((r) => r.id === Number(props.id)) : null) ?? null,
)
const isIncome = computed(() => (existing.value?.direction ?? props.direction) === 'income')

const loaded = ref(false)
const busy = ref(false)
const error = ref('')
const confirmingDelete = ref(false)

const name = ref('')
const amountText = ref('')
const currency = ref<Currency>('CAD')
const categoryId = ref<number | null>(null)
const accountId = ref<number | null>(null)
const isEstimate = ref(false)
const frequency = ref<Frequency>('monthly')
const firstOn = ref(today())
const datesKnown = ref(true)
const rule = ref<ScheduleRule>('day')
const days = ref<[number, number]>([1, 15])
const endsOn = ref('')

const isMonthly = computed(() =>
  ['monthly', 'quarterly', 'semiannual', 'yearly'].includes(frequency.value),
)
const labels = computed(() => (firstOn.value ? ruleLabels(firstOn.value) : null))
const schedule = computed(() => ({
  frequency: frequency.value,
  first_on: frequency.value === 'semimonthly' || !datesKnown.value ? null : firstOn.value || null,
  rule: isMonthly.value ? rule.value : ('day' as ScheduleRule),
  days: frequency.value === 'semimonthly' ? [...days.value].sort((a, b) => a - b) : [],
}))
const preview = computed(() => {
  const amount = parseMoney(amountText.value)
  if (amount === null || !money$.budget) return null
  return perPeriod(amount, frequency.value, money$.budget.period)
})

watch(existing, (item) => item && fill(item))

function fill(item: RecurringItem): void {
  name.value = item.name
  amountText.value = moneyInput(item.amount)
  currency.value = item.currency
  categoryId.value = item.category_id
  accountId.value = item.account_id
  isEstimate.value = item.is_estimate
  frequency.value = item.schedule.frequency
  datesKnown.value = item.schedule.frequency === 'semimonthly' || item.schedule.first_on !== null
  firstOn.value = item.schedule.first_on ?? today()
  rule.value = item.schedule.rule
  if (item.schedule.days.length === 2) days.value = [item.schedule.days[0]!, item.schedule.days[1]!]
  endsOn.value = item.ends_on ?? ''
}

async function save(): Promise<void> {
  busy.value = true
  error.value = ''
  try {
    const input: RecurringInput = {
      direction: isIncome.value ? 'income' : 'expense',
      name: name.value.trim(),
      amount: parseMoney(amountText.value) ?? 0,
      currency: currency.value,
      category_id: isIncome.value ? null : categoryId.value,
      account_id: accountId.value,
      is_estimate: isEstimate.value,
      schedule: schedule.value,
      ends_on: endsOn.value || null,
    }
    await money$.saveRecurring(existing.value?.id ?? null, input)
    await nav.back(back)
  } catch (e) {
    error.value = errorMessage(e)
  } finally {
    busy.value = false
  }
}

async function remove(): Promise<void> {
  if (!existing.value) return
  busy.value = true
  try {
    await money$.deleteRecurring(existing.value.id)
    await nav.back(back)
  } catch (e) {
    error.value = errorMessage(e)
    busy.value = false
  }
}

/** Real amounts typed against single dates, keyed by date. */
const dateAmounts = ref<Record<string, string>>({})

async function adjust(
  date: string,
  input: { amount?: number | null; skipped?: boolean },
): Promise<void> {
  if (!existing.value) return
  error.value = ''
  try {
    money$.putRecurring(await changeDate(money$.id(), existing.value.id, date, input))
    delete dateAmounts.value[date]
  } catch (e) {
    error.value = errorMessage(e)
  }
}

onMounted(async () => {
  try {
    await money$.init()
    currency.value = money$.currency
    if (existing.value) fill(existing.value)
    loaded.value = true
  } catch (e) {
    error.value = errorMessage(e)
  }
})
</script>

<template>
  <main class="narrow stack recurring">
    <BackLink :to="back">‹ Budget</BackLink>
    <h1>{{ existing ? existing.name : isIncome ? 'New income' : 'New bill' }}</h1>

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="!loaded && !error" class="muted">Loading…</p>
    <p v-else-if="loaded && id && !existing" class="muted">Not found.</p>

    <form v-else-if="loaded" class="stack" @submit.prevent="save">
      <div class="field">
        <label for="rec-name">Name</label>
        <input
          id="rec-name"
          v-model="name"
          type="text"
          maxlength="100"
          required
          :placeholder="isIncome ? 'Pay from work' : 'Rent, Netflix, car insurance…'"
        />
      </div>

      <div class="field">
        <label for="rec-amount">Amount</label>
        <div class="amount-row">
          <input
            id="rec-amount"
            v-model="amountText"
            type="text"
            inputmode="decimal"
            placeholder="0.00"
            required
          />
          <select v-model="currency" aria-label="Currency">
            <option v-for="c in CURRENCIES" :key="c" :value="c">{{ c }}</option>
          </select>
        </div>
        <label v-if="!isIncome" class="check">
          <input v-model="isEstimate" type="checkbox" />
          It changes each time (this is a guess)
        </label>
      </div>

      <div class="field">
        <label for="rec-frequency">How often</label>
        <select id="rec-frequency" v-model="frequency">
          <option v-for="f in FREQUENCIES" :key="f.value" :value="f.value">{{ f.label }}</option>
        </select>
      </div>

      <div v-if="frequency === 'semimonthly'" class="row two">
        <div v-for="i in [0, 1]" :key="i" class="field">
          <label :for="`rec-day-${i}`">{{ i === 0 ? 'First day' : 'Second day' }}</label>
          <select :id="`rec-day-${i}`" v-model="days[i]">
            <option v-for="d in 31" :key="d" :value="d">
              {{ d === 31 ? 'Last day' : ordinal(d) }}
            </option>
          </select>
        </div>
      </div>

      <template v-else>
        <label class="check">
          <input v-model="datesKnown" type="checkbox" />
          I know the dates
        </label>
        <div v-if="datesKnown" class="row two">
          <div class="field">
            <label for="rec-first">{{
              isMonthly ? 'A date it happens' : 'Next or a past date'
            }}</label>
            <input id="rec-first" v-model="firstOn" type="date" required />
          </div>
          <div v-if="isMonthly && labels" class="field">
            <label for="rec-rule">Which day</label>
            <select id="rec-rule" v-model="rule">
              <option v-for="(label, key) in labels" :key="key" :value="key">{{ label }}</option>
            </select>
          </div>
        </div>
        <p v-else class="muted small">
          It still counts in the budget; there just won’t be due dates or reminders.
        </p>
      </template>

      <template v-if="!isIncome">
        <div class="row two">
          <div class="field">
            <label for="rec-category">Category</label>
            <select id="rec-category" v-model="categoryId">
              <option :value="null">None</option>
              <option v-for="c in money$.activeCategories" :key="c.id" :value="c.id">
                {{ c.name }}
              </option>
            </select>
          </div>
          <div class="field">
            <label for="rec-account">Paid from</label>
            <select id="rec-account" v-model="accountId">
              <option :value="null">—</option>
              <option v-for="a in money$.activeAccounts" :key="a.id" :value="a.id">
                {{ a.name }}
              </option>
            </select>
          </div>
        </div>
      </template>

      <div class="field">
        <label for="rec-ends">Ends on <span class="muted">(optional)</span></label>
        <input id="rec-ends" v-model="endsOn" type="date" />
      </div>

      <p class="muted small">
        {{ describeSchedule(schedule) }}
        <template v-if="preview !== null && money$.budget">
          · {{ isIncome ? 'counts as' : 'sets aside' }} {{ money(preview, currency) }} each budget
          period
        </template>
      </p>

      <button type="submit" :disabled="busy || !name.trim()">
        {{ busy ? 'Saving…' : 'Save' }}
      </button>
    </form>

    <section v-if="existing && existing.dates.length" class="card stack dates">
      <h2>Dates</h2>
      <p v-if="existing.is_estimate" class="muted small">
        Enter the real amount when the bill comes in.
      </p>
      <ul class="date-list">
        <li v-for="d in existing.dates" :key="d.due_on" :class="{ skipped: d.skipped }">
          <span class="when">{{ dayLabel(d.due_on) }}</span>
          <span class="amount">
            {{ d.skipped ? 'Skipped' : money(d.amount ?? existing.amount, existing.currency) }}
            <span v-if="!d.skipped && d.amount === null && existing.is_estimate" class="muted"
              >guess</span
            >
          </span>
          <span class="actions">
            <template v-if="existing.is_estimate && !d.skipped">
              <input
                v-model="dateAmounts[d.due_on]"
                type="text"
                inputmode="decimal"
                placeholder="Real"
                :aria-label="`Real amount for ${dayLabel(d.due_on)}`"
              />
              <button
                type="button"
                class="link"
                :disabled="parseMoney(dateAmounts[d.due_on] ?? '') === null"
                @click="adjust(d.due_on, { amount: parseMoney(dateAmounts[d.due_on] ?? '') })"
              >
                Set
              </button>
            </template>
            <button
              v-if="d.skipped || d.amount !== null"
              type="button"
              class="link"
              @click="adjust(d.due_on, { amount: null, skipped: false })"
            >
              Undo
            </button>
            <button v-else type="button" class="link" @click="adjust(d.due_on, { skipped: true })">
              Skip
            </button>
          </span>
        </li>
      </ul>
    </section>

    <div v-if="existing" class="row foot">
      <button
        v-if="!confirmingDelete"
        type="button"
        class="link danger-link"
        @click="confirmingDelete = true"
      >
        Delete
      </button>
      <button v-else type="button" class="danger" :disabled="busy" @click="remove">
        Delete for good
      </button>
    </div>
  </main>
</template>

<style scoped>
.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  min-width: 0;
}

.amount-row {
  display: flex;
  gap: 0.5rem;
}

.amount-row input {
  flex: 1;
}

.check {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 400;
}

.check input {
  width: auto;
}

.two {
  display: grid;
  grid-template-columns: 1fr 1fr;
}

.small {
  font-size: 0.85rem;
}

.dates h2 {
  margin: 0;
}

.date-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.date-list li {
  display: grid;
  grid-template-columns: 1fr auto;
  align-items: center;
  gap: 0.25rem 0.75rem;
  padding: 0.5rem 0;
  border-top: 1px solid var(--border);
}

.date-list li:first-child {
  border-top: 0;
}

.date-list li.skipped .when,
.date-list li.skipped .amount {
  opacity: 0.55;
  text-decoration: line-through;
}

.amount {
  font-weight: 600;
  text-align: right;
}

.amount .muted {
  font-weight: 400;
  font-size: 0.8rem;
}

.actions {
  display: flex;
  grid-column: 1 / -1;
  justify-content: flex-end;
  align-items: center;
  gap: 0.75rem;
}

.actions input {
  width: 6rem;
  padding: 0.35rem 0.5rem;
}

.foot {
  justify-content: flex-end;
}

.danger-link {
  color: var(--danger);
}
</style>
