<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import PhotoViewer from '@/components/PhotoViewer.vue'
import { useAppNavigation } from '@/composables/useAppNavigation'
import { errorMessage } from '@/api/http'
import {
  CURRENCIES,
  createExpense,
  deleteExpense,
  deleteReceipt,
  getExpense,
  receiptUrl,
  updateExpense,
  uploadReceipt,
  type Currency,
  type Expense,
  type ExpenseInput,
} from '../api'
import { money, moneyInput, parseMoney, shrinkImage, today } from '../format'
import MoneyBackLink from '../components/MoneyBackLink.vue'
import { useMoneyStore } from '../store'

/**
 * Add or fix an expense. Everything is optional: whatever is left out
 * puts it in "look at later".
 */
const props = defineProps<{ id?: string }>()
const money$ = useMoneyStore()
const nav = useAppNavigation()
const back = { name: 'money-expenses' }

const existing = ref<Expense | null>(null)
const loaded = ref(false)
const busy = ref(false)
const error = ref('')
const confirmingDelete = ref(false)

const amountText = ref('')
const currency = ref<Currency>('CAD')
const description = ref('')
const spentOn = ref(today())
const accountId = ref<number | null>(null)
const categoryId = ref<number | null>(null)
const splitting = ref(false)
/** Split rows: amount text may be "30%" of the total. */
const splits = ref<{ category_id: number | null; text: string }[]>([])

const receiptFile = ref<Blob | null>(null)
const receiptPreview = ref<string | null>(null)
const receiptVersion = ref(Date.now())
const hasReceipt = ref(false)
const removeReceipt = ref(false)

const total = computed(() => parseMoney(amountText.value))

function splitAmount(text: string): number | null {
  const percent = text.trim().match(/^(\d+(?:\.\d+)?)\s*%$/)
  if (percent)
    return total.value === null ? null : Math.round((total.value * Number(percent[1])) / 100)
  return parseMoney(text)
}

const splitRemaining = computed(() => {
  if (total.value === null) return null
  return total.value - splits.value.reduce((sum, s) => sum + (splitAmount(s.text) ?? 0), 0)
})

const suggestionByText = computed(
  () => new Map(money$.suggestions.map((s) => [s.description.toLowerCase(), s])),
)

// Picking an earlier description fills in what was used last time.
watch(description, (text) => {
  if (existing.value) return
  const match = suggestionByText.value.get(text.trim().toLowerCase())
  if (!match) return
  if (match.category_id && categoryId.value === null && !splitting.value)
    categoryId.value = match.category_id
  if (match.account_id && accountId.value === null) accountId.value = match.account_id
  currency.value = match.currency
})

function startSplit(): void {
  splitting.value = true
  splits.value = [
    { category_id: categoryId.value, text: moneyInput(total.value) },
    { category_id: null, text: '' },
  ]
}

function stopSplit(): void {
  splitting.value = false
  categoryId.value = splits.value.find((s) => s.category_id)?.category_id ?? null
}

function fillRest(index: number): void {
  const others = splits.value.reduce(
    (sum, s, i) => (i === index ? sum : sum + (splitAmount(s.text) ?? 0)),
    0,
  )
  if (total.value !== null) splits.value[index]!.text = moneyInput(total.value - others)
}

function onReceipt(event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (!file) return
  if (receiptPreview.value) URL.revokeObjectURL(receiptPreview.value)
  receiptPreview.value = URL.createObjectURL(file)
  receiptFile.value = file
  removeReceipt.value = false
}

function dropReceipt(): void {
  if (receiptPreview.value) URL.revokeObjectURL(receiptPreview.value)
  receiptPreview.value = null
  receiptFile.value = null
  removeReceipt.value = hasReceipt.value
}

/**
 * The receipt opens full screen as its own history entry (?photo=1), so the
 * back gesture closes it without leaving the form.
 */
const route = useRoute()
const router = useRouter()
const viewing = computed(() => route.query.photo === '1' && shownReceipt.value !== null)

function openReceipt(): void {
  void router.push({ query: { ...route.query, photo: '1' } })
}

function closeReceipt(): void {
  const query = { ...route.query }
  delete query.photo
  const back = (window.history.state as { back?: string } | null)?.back
  if (back === router.resolve({ query }).fullPath) router.back()
  else void router.replace({ query })
}

const shownReceipt = computed(() => {
  if (receiptPreview.value) return receiptPreview.value
  if (hasReceipt.value && !removeReceipt.value && existing.value)
    return receiptUrl(money$.id(), existing.value.id, receiptVersion.value)
  return null
})

function input(): ExpenseInput {
  const data: ExpenseInput = {
    description: description.value.trim() || null,
    amount: total.value,
    currency: currency.value,
    spent_on: spentOn.value,
    account_id: accountId.value,
  }
  if (splitting.value) {
    data.splits = splits.value
      .filter((s) => s.category_id !== null)
      .map((s) => ({ category_id: s.category_id!, amount: splitAmount(s.text) ?? 0 }))
  } else {
    data.splits = categoryId.value ? [{ category_id: categoryId.value, amount: total.value }] : []
  }
  return data
}

async function save(): Promise<void> {
  busy.value = true
  error.value = ''
  try {
    const sid = money$.id()
    const saved = existing.value
      ? await updateExpense(sid, existing.value.id, input())
      : await createExpense(sid, input())
    if (receiptFile.value) await uploadReceipt(sid, saved.id, await shrinkImage(receiptFile.value))
    else if (removeReceipt.value) await deleteReceipt(sid, saved.id)
    void money$.refreshSuggestions()
    await nav.backOr(back)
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
    await deleteExpense(money$.id(), existing.value.id)
    await nav.backOr(back)
  } catch (e) {
    error.value = errorMessage(e)
    busy.value = false
  }
}

function fill(expense: Expense): void {
  existing.value = expense
  amountText.value = moneyInput(expense.amount)
  currency.value = expense.currency
  description.value = expense.description ?? ''
  spentOn.value = expense.spent_on
  accountId.value = expense.account_id
  hasReceipt.value = expense.has_receipt
  if (expense.splits.length > 1) {
    splitting.value = true
    splits.value = expense.splits.map((s) => ({
      category_id: s.category_id,
      text: moneyInput(s.amount),
    }))
  } else {
    categoryId.value = expense.splits[0]?.category_id ?? null
  }
}

onMounted(async () => {
  try {
    await money$.init()
    currency.value = money$.currency
    if (props.id) fill(await getExpense(money$.id(), Number(props.id)))
    loaded.value = true
  } catch (e) {
    error.value = errorMessage(e)
  }
})

onBeforeUnmount(() => {
  if (receiptPreview.value) URL.revokeObjectURL(receiptPreview.value)
})
</script>

<template>
  <main class="narrow stack expense">
    <MoneyBackLink :to="back" label="Expenses" />
    <h1>{{ id ? 'Expense' : 'New Expense' }}</h1>

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="!loaded && !error" class="muted">Loading…</p>

    <form v-if="loaded" class="stack" @submit.prevent="save">
      <div class="amount-row">
        <label for="expense-amount" class="visually-hidden">Amount</label>
        <input
          id="expense-amount"
          v-model="amountText"
          type="text"
          inputmode="decimal"
          autocomplete="off"
          placeholder="0.00"
          class="amount"
          :autofocus="!id"
        />
        <label for="expense-currency" class="visually-hidden">Currency</label>
        <select id="expense-currency" v-model="currency" class="plain">
          <option v-for="c in CURRENCIES" :key="c" :value="c">{{ c }}</option>
        </select>
      </div>

      <div>
        <label for="expense-description" class="visually-hidden">Description</label>
        <input
          id="expense-description"
          v-model="description"
          type="text"
          maxlength="200"
          placeholder="What was it?"
          list="expense-suggestions"
          autocomplete="off"
        />
        <datalist id="expense-suggestions">
          <option v-for="s in money$.suggestions" :key="s.description" :value="s.description" />
        </datalist>
      </div>

      <fieldset class="field">
        <legend>Category</legend>
        <template v-if="!splitting">
          <div class="chips">
            <button
              v-for="c in money$.activeCategories"
              :key="c.id"
              type="button"
              :class="{ on: categoryId === c.id }"
              @click="categoryId = categoryId === c.id ? null : c.id"
            >
              {{ c.name }}
            </button>
          </div>
          <button type="button" class="link split-link" @click="startSplit">Split</button>
        </template>

        <div v-else class="stack splits">
          <div v-for="(split, index) in splits" :key="index" class="split-row">
            <select v-model="split.category_id" :aria-label="`Category ${index + 1}`">
              <option :value="null" disabled>Category</option>
              <option v-for="c in money$.activeCategories" :key="c.id" :value="c.id">
                {{ c.name }}
              </option>
            </select>
            <input
              v-model="split.text"
              type="text"
              inputmode="decimal"
              placeholder="0.00 or 30%"
              :aria-label="`Amount ${index + 1}`"
            />
            <button type="button" class="link" @click="fillRest(index)">Rest</button>
            <button
              v-if="splits.length > 2"
              type="button"
              class="link remove"
              aria-label="Remove"
              @click="splits.splice(index, 1)"
            >
              ✕
            </button>
          </div>
          <div class="row split-foot">
            <button
              v-if="splits.length < 10"
              type="button"
              class="link"
              @click="splits.push({ category_id: null, text: '' })"
            >
              + Category
            </button>
            <span v-if="splitRemaining !== null" :class="splitRemaining === 0 ? 'muted' : 'error'">
              {{
                splitRemaining === 0
                  ? 'Adds up'
                  : `${money(splitRemaining, currency)} left to split`
              }}
            </span>
            <button type="button" class="link" @click="stopSplit">One category</button>
          </div>
        </div>
      </fieldset>

      <div class="row two">
        <div class="field">
          <label for="expense-date">Date</label>
          <input id="expense-date" v-model="spentOn" type="date" required />
        </div>
        <div class="field">
          <label for="expense-account">Account</label>
          <select id="expense-account" v-model="accountId">
            <option :value="null">None</option>
            <option v-for="a in money$.activeAccounts" :key="a.id" :value="a.id">
              {{ a.name }}
            </option>
          </select>
        </div>
      </div>

      <div class="field">
        <span class="field-label">Receipt</span>
        <div v-if="shownReceipt" class="receipt">
          <button type="button" class="photo" aria-label="View receipt" @click="openReceipt">
            <img :src="shownReceipt" alt="Receipt" />
          </button>
          <button type="button" class="remove" aria-label="Remove receipt" @click="dropReceipt">
            <svg
              width="16"
              height="16"
              viewBox="0 0 24 24"
              fill="none"
              stroke="currentColor"
              stroke-width="2.2"
              stroke-linecap="round"
              stroke-linejoin="round"
              aria-hidden="true"
            >
              <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
            </svg>
          </button>
        </div>
        <label v-else class="receipt-add">
          <input
            type="file"
            accept="image/*"
            capture="environment"
            class="visually-hidden"
            @change="onReceipt"
          />
          📷 Add a photo
        </label>
      </div>

      <button type="submit" :disabled="busy">{{ busy ? 'Saving…' : 'Save' }}</button>

      <div v-if="existing" class="row foot">
        <span v-if="existing.created_by" class="muted"
          >Added by {{ existing.created_by.name }}</span
        >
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
    </form>
    <PhotoViewer
      v-if="viewing && shownReceipt"
      :src="shownReceipt"
      alt="Receipt"
      @close="closeReceipt"
    />
  </main>
</template>

<style scoped>
.amount-row {
  display: flex;
  gap: 0.5rem;
}

.amount-row select {
  height: auto;
}

.amount {
  flex: 1;
  height: auto;
  font-size: 1.8rem;
  font-weight: 700;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
  min-width: 0;
}

fieldset.field {
  margin: 0;
  padding: 0;
  border: 0;
}

legend,
.field-label {
  margin-bottom: 0.35rem;
  font-weight: 600;
}

.chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.4rem;
}

.chips button {
  padding: 0.35rem 0.8rem;
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--text);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
}

.chips button.on {
  color: var(--on-accent);
  background: var(--accent);
  border-color: var(--accent);
}

.split-link {
  align-self: flex-start;
  margin-top: 0.5rem;
  font-size: 0.9rem;
}

.splits {
  gap: 0.5rem;
}

.split-row {
  display: grid;
  grid-template-columns: 1fr 6.5rem auto auto;
  align-items: center;
  gap: 0.5rem;
}

.split-row input {
  padding: 0.55rem 0.6rem;
}

.split-foot {
  justify-content: space-between;
  font-size: 0.9rem;
}

.two {
  display: grid;
  grid-template-columns: 1fr 1fr;
  align-items: start;
}

.receipt {
  position: relative;
  align-self: flex-start;
}

.photo {
  display: block;
  padding: 0;
  background: none;
  border-radius: 8px;
}

.photo img {
  display: block;
  max-width: 10rem;
  max-height: 12rem;
  border: 1px solid var(--border);
  border-radius: 8px;
  object-fit: cover;
}

.remove {
  position: absolute;
  top: 0.4rem;
  right: 0.4rem;
  display: grid;
  place-items: center;
  width: 2rem;
  height: 2rem;
  padding: 0;
  color: #ffffff;
  background: rgb(0 0 0 / 0.6);
  border-radius: 50%;
}

.receipt-add {
  align-self: flex-start;
  padding: 0.5rem 0.9rem;
  font-weight: 500;
  background: var(--surface);
  border: 1px dashed var(--border);
  border-radius: 8px;
  cursor: pointer;
}

.danger-link {
  color: var(--danger);
}

.foot {
  justify-content: space-between;
}
</style>
