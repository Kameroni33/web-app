import { computed, ref, watch } from 'vue'
import { defineStore } from 'pinia'
import { useAuthStore } from '@/stores/auth'
import * as api from './api'

/**
 * The space being looked at and its reference data (categories, accounts,
 * income and bills, the budget). Expenses and summaries load per page.
 */
export const useMoneyStore = defineStore('money', () => {
  const auth = useAuthStore()
  const spaces = ref<api.Space[]>([])
  const spaceId = ref<number | null>(null)
  const categories = ref<api.Category[]>([])
  const accounts = ref<api.Account[]>([])
  const recurring = ref<api.RecurringItem[]>([])
  const budget = ref<api.Budget | null>(null)
  const cards = ref<api.CardSetting[]>([])
  const billsSort = ref<api.BillSort>('custom')
  const suggestions = ref<api.Suggestion[]>([])
  const ready = ref(false)
  let loading: Promise<void> | null = null

  const space = computed(() => spaces.value.find((s) => s.id === spaceId.value) ?? null)
  const currency = computed<api.Currency>(() => space.value?.home_currency ?? 'CAD')
  const activeCategories = computed(() => categories.value.filter((c) => !c.archived))
  const activeAccounts = computed(() => accounts.value.filter((a) => !a.archived))
  const ordered = computed(() =>
    [...recurring.value].sort((a, b) => a.position - b.position || a.id - b.id),
  )
  const income = computed(() => ordered.value.filter((r) => r.direction === 'income'))
  const bills = computed(() => ordered.value.filter((r) => r.direction === 'expense'))

  /** The id of the open space; only call after init(). */
  function id(): number {
    if (spaceId.value === null) throw new Error('Money is not loaded yet')
    return spaceId.value
  }

  function categoryName(categoryId: number | null): string {
    return categories.value.find((c) => c.id === categoryId)?.name ?? 'No category'
  }

  function accountName(accountId: number | null): string | null {
    return accounts.value.find((a) => a.id === accountId)?.name ?? null
  }

  /** Load the spaces and open the one used last. Safe to call from every page. */
  function init(): Promise<void> {
    if (ready.value) return Promise.resolve()
    loading ??= (async () => {
      spaces.value = await api.listSpaces()
      spaceId.value = (spaces.value.find((s) => s.current) ?? spaces.value[0])!.id
      await loadSpace()
      ready.value = true
    })().finally(() => (loading = null))
    return loading
  }

  async function loadSpace(): Promise<void> {
    const sid = id()
    const [c, a, r, b, s, sug] = await Promise.all([
      api.listCategories(sid),
      api.listAccounts(sid),
      api.listRecurring(sid),
      api.getBudget(sid),
      api.getSettings(sid),
      api.listSuggestions(sid),
    ])
    categories.value = c
    accounts.value = a
    recurring.value = r
    budget.value = b
    cards.value = s.cards
    billsSort.value = s.bills_sort
    suggestions.value = sug
  }

  async function switchSpace(newId: number): Promise<void> {
    spaceId.value = newId
    await Promise.all([api.openSpace(newId), loadSpace()])
  }

  async function refreshSpaces(): Promise<void> {
    spaces.value = await api.listSpaces()
  }

  async function refreshSuggestions(): Promise<void> {
    suggestions.value = await api.listSuggestions(id())
  }

  async function saveRecurring(itemId: number | null, input: api.RecurringInput): Promise<void> {
    const saved = itemId
      ? await api.updateRecurring(id(), itemId, input)
      : await api.createRecurring(id(), input)
    putRecurring(saved)
  }

  function putRecurring(item: api.RecurringItem): void {
    const index = recurring.value.findIndex((r) => r.id === item.id)
    if (index === -1) recurring.value.push(item)
    else recurring.value[index] = item
  }

  /** Save a hand-picked order of bills (income keeps its place). */
  async function reorderBills(orderedBills: api.RecurringItem[]): Promise<void> {
    const ids = [...income.value, ...orderedBills].map((r) => r.id)
    recurring.value = recurring.value.map((r) => ({ ...r, position: ids.indexOf(r.id) }))
    await api.orderRecurring(id(), ids)
  }

  async function setBillsSort(sort: api.BillSort): Promise<void> {
    billsSort.value = sort
    await api.saveSettings(id(), { bills_sort: sort })
  }

  async function deleteRecurring(itemId: number): Promise<void> {
    await api.deleteRecurring(id(), itemId)
    recurring.value = recurring.value.filter((r) => r.id !== itemId)
  }

  async function saveBudget(input: Partial<api.Budget>): Promise<void> {
    budget.value = await api.saveBudget(id(), input)
  }

  async function addCategory(name: string): Promise<api.Category> {
    const category = await api.createCategory(id(), { name })
    categories.value.push(category)
    return category
  }

  async function updateCategory(
    categoryId: number,
    input: Partial<Pick<api.Category, 'name' | 'archived'>>,
  ): Promise<void> {
    const saved = await api.updateCategory(id(), categoryId, input)
    categories.value = categories.value.map((c) => (c.id === saved.id ? saved : c))
  }

  /** Put `moved` in this order; anything not in it (e.g. hidden archived ones) keeps its place after. */
  function withOrder<T extends { id: number }>(all: T[], moved: T[]): T[] {
    const ids = new Set(moved.map((m) => m.id))
    return [...moved, ...all.filter((x) => !ids.has(x.id))]
  }

  /** Only archived ones that nothing uses; the server refuses anything else. */
  async function deleteCategory(categoryId: number): Promise<void> {
    await api.deleteCategory(id(), categoryId)
    categories.value = categories.value.filter((c) => c.id !== categoryId)
  }

  async function deleteAccount(accountId: number): Promise<void> {
    await api.deleteAccount(id(), accountId)
    accounts.value = accounts.value.filter((a) => a.id !== accountId)
  }

  async function reorderCategories(moved: api.Category[]): Promise<void> {
    categories.value = withOrder(categories.value, moved)
    await api.orderCategories(
      id(),
      categories.value.map((c) => c.id),
    )
  }

  async function reorderAccounts(moved: api.Account[]): Promise<void> {
    accounts.value = withOrder(accounts.value, moved)
    await api.orderAccounts(
      id(),
      accounts.value.map((a) => a.id),
    )
  }

  async function addAccount(name: string): Promise<api.Account> {
    const account = await api.createAccount(id(), name)
    accounts.value.push(account)
    return account
  }

  async function updateAccount(
    accountId: number,
    input: Partial<Pick<api.Account, 'name' | 'archived'>>,
  ): Promise<void> {
    const saved = await api.updateAccount(id(), accountId, input)
    accounts.value = accounts.value.map((a) => (a.id === saved.id ? saved : a))
  }

  async function saveCards(next: api.CardSetting[]): Promise<void> {
    cards.value = next
    cards.value = (await api.saveSettings(id(), { cards: next })).cards
  }

  // Another profile's money must never linger on screen after switching.
  watch(
    () => auth.profile?.id,
    () => {
      spaces.value = []
      spaceId.value = null
      categories.value = []
      accounts.value = []
      recurring.value = []
      budget.value = null
      cards.value = []
      billsSort.value = 'custom'
      suggestions.value = []
      ready.value = false
    },
  )

  return {
    spaces,
    spaceId,
    space,
    currency,
    categories,
    accounts,
    recurring,
    budget,
    cards,
    billsSort,
    suggestions,
    ready,
    activeCategories,
    activeAccounts,
    income,
    bills,
    id,
    categoryName,
    accountName,
    init,
    loadSpace,
    switchSpace,
    refreshSpaces,
    refreshSuggestions,
    saveRecurring,
    putRecurring,
    deleteRecurring,
    reorderBills,
    setBillsSort,
    saveBudget,
    addCategory,
    updateCategory,
    reorderCategories,
    reorderAccounts,
    deleteCategory,
    deleteAccount,
    addAccount,
    updateAccount,
    saveCards,
  }
})
