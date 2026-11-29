import { ensureCsrfCookie, http } from '@/api/http'

/** Amounts are integer cents everywhere. */
export type Currency = 'CAD' | 'USD'
export const CURRENCIES: Currency[] = ['CAD', 'USD']

export interface Space {
  id: number
  name: string
  home_currency: Currency
  owner: { id: number; name: string }
  is_owner: boolean
  current: boolean
}

export interface Category {
  id: number
  name: string
  archived: boolean
  /** Used by an expense or bill: can be archived but not deleted. */
  in_use: boolean
}

export interface Account {
  id: number
  name: string
  archived: boolean
  /** Used by an expense or bill: can be archived but not deleted. */
  in_use: boolean
}

export type Frequency =
  | 'weekly'
  | 'biweekly'
  | 'fourweekly'
  | 'semimonthly'
  | 'monthly'
  | 'quarterly'
  | 'semiannual'
  | 'yearly'

export type ScheduleRule = 'day' | 'last_day' | 'nth_weekday' | 'last_weekday'

export interface Schedule {
  frequency: Frequency
  first_on: string | null
  rule: ScheduleRule
  days: number[]
}

export interface RecurringItem {
  id: number
  direction: 'income' | 'expense'
  name: string
  amount: number
  currency: Currency
  category_id: number | null
  account_id: number | null
  is_estimate: boolean
  position: number
  schedule: Schedule
  starts_on: string | null
  ends_on: string | null
  next_on: string | null
  changes: { due_on: string; amount: number | null; skipped: boolean }[]
  /** The latest past date and the next few, with any change applied. */
  dates: { due_on: string; amount: number | null; skipped: boolean }[]
}

export type RecurringInput = Partial<
  Omit<RecurringItem, 'id' | 'next_on' | 'changes' | 'dates' | 'position'>
>

export type BudgetPeriod = 'weekly' | 'biweekly' | 'fourweekly' | 'semimonthly' | 'monthly'

export interface Budget {
  period: BudgetPeriod
  anchor_on: string
  allocations: { category_id: number; amount: number }[]
}

export interface Split {
  category_id: number
  amount: number | null
}

export interface Expense {
  id: number
  description: string | null
  amount: number | null
  currency: Currency
  home_amount: number | null
  spent_on: string
  account_id: number | null
  splits: Split[]
  has_receipt: boolean
  complete: boolean
  created_by: { id: number; name: string } | null
}

export interface ExpenseInput {
  description?: string | null
  amount?: number | null
  currency?: Currency
  spent_on?: string
  account_id?: number | null
  splits?: Split[]
}

export interface Suggestion {
  description: string
  category_id: number | null
  account_id: number | null
  currency: Currency
}

export interface CategoryRow {
  id: number | null
  name: string
  allocated: number
  set_aside: number
  budget: number
  expenses: number
  bills_posted: number
  spent: number
  upcoming: number
  remaining: number
}

export interface Scheduled {
  item_id: number
  name: string
  direction: 'income' | 'expense'
  due_on: string
  amount: number
  currency: Currency
  is_estimate: boolean
}

export interface Summary {
  period: {
    type: BudgetPeriod
    start: string
    end: string
    is_current: boolean
    is_past: boolean
    days_left: number | null
  }
  currency: Currency
  income: {
    planned: number
    scheduled: number
    received: number
    paydays: { item_id: number; name: string; due_on: string; amount: number; received: boolean }[]
  }
  categories: CategoryRow[]
  totals: {
    budgeted: number
    unallocated: number
    spent: number
    upcoming: number
    /** Budgeted minus spent and still to come: under (positive) or over budget. */
    remaining: number
    left: number
  }
  /** Recent finished periods, newest first; difference > 0 is under budget. */
  history: { start: string; end: string; budgeted: number; spent: number; difference: number }[]
  coming_up: Scheduled[]
  incomplete_count: number
  recent: Expense[]
}

export type CardId = 'next' | 'period' | 'categories' | 'history' | 'coming' | 'review' | 'recent'

export interface CardSetting {
  id: CardId
  visible: boolean
}

export type BillSort = 'custom' | 'name' | 'date' | 'category'

export interface MemberSettings {
  cards: CardSetting[]
  bills_sort: BillSort
}

export interface Member {
  id: number
  profile: { id: number; name: string; avatar_url: string | null }
  is_owner: boolean
  is_me: boolean
}

export interface Members {
  members: Member[]
  candidates: { id: number; name: string; avatar_url: string | null }[]
}

type Data<T> = { data: T }

const base = (space: number) => `/api/money/spaces/${space}`

async function get<T>(url: string, params?: Record<string, unknown>): Promise<T> {
  return (await http.get<Data<T>>(url, { params })).data.data
}

async function send<T>(method: 'post' | 'put' | 'patch', url: string, body?: unknown): Promise<T> {
  await ensureCsrfCookie()
  return (await http[method]<Data<T>>(url, body)).data?.data
}

async function remove(url: string): Promise<void> {
  await ensureCsrfCookie()
  await http.delete(url)
}

export const listSpaces = () => get<Space[]>('/api/money/spaces')
export const openSpace = (space: number) => send<void>('post', `${base(space)}/open`)
export const updateSpace = (space: number, input: Partial<Pick<Space, 'name' | 'home_currency'>>) =>
  send<Space>('patch', base(space), input)

export const getSettings = (space: number) => get<MemberSettings>(`${base(space)}/settings`)
export const saveSettings = (space: number, input: Partial<MemberSettings>) =>
  send<MemberSettings>('put', `${base(space)}/settings`, input)

export const listMembers = (space: number) => get<Members>(`${base(space)}/members`)
export const addMember = (space: number, profileId: number) =>
  send<void>('post', `${base(space)}/members`, { profile_id: profileId })
export const removeMember = (space: number, memberId: number) =>
  remove(`${base(space)}/members/${memberId}`)

export const listCategories = (space: number) => get<Category[]>(`${base(space)}/categories`)
export const createCategory = (space: number, input: { name: string }) =>
  send<Category>('post', `${base(space)}/categories`, input)
export const updateCategory = (
  space: number,
  id: number,
  input: Partial<Pick<Category, 'name' | 'archived'>>,
) => send<Category>('patch', `${base(space)}/categories/${id}`, input)
export const deleteCategory = (space: number, id: number) =>
  remove(`${base(space)}/categories/${id}`)
export const orderCategories = (space: number, ids: number[]) =>
  send<void>('put', `${base(space)}/categories/order`, { ids })

export const listAccounts = (space: number) => get<Account[]>(`${base(space)}/accounts`)
export const createAccount = (space: number, name: string) =>
  send<Account>('post', `${base(space)}/accounts`, { name })
export const deleteAccount = (space: number, id: number) => remove(`${base(space)}/accounts/${id}`)
export const orderAccounts = (space: number, ids: number[]) =>
  send<void>('put', `${base(space)}/accounts/order`, { ids })
export const updateAccount = (
  space: number,
  id: number,
  input: Partial<Pick<Account, 'name' | 'archived'>>,
) => send<Account>('patch', `${base(space)}/accounts/${id}`, input)

export const listRecurring = (space: number) => get<RecurringItem[]>(`${base(space)}/recurring`)
export const createRecurring = (space: number, input: RecurringInput) =>
  send<RecurringItem>('post', `${base(space)}/recurring`, input)
export const updateRecurring = (space: number, id: number, input: RecurringInput) =>
  send<RecurringItem>('patch', `${base(space)}/recurring/${id}`, input)
export const deleteRecurring = (space: number, id: number) =>
  remove(`${base(space)}/recurring/${id}`)
export const orderRecurring = (space: number, ids: number[]) =>
  send<void>('put', `${base(space)}/recurring/order`, { ids })
export const changeDate = (
  space: number,
  id: number,
  date: string,
  input: { amount?: number | null; skipped?: boolean },
) => send<RecurringItem>('put', `${base(space)}/recurring/${id}/dates/${date}`, input)

export const getBudget = (space: number) => get<Budget>(`${base(space)}/budget`)
export const saveBudget = (space: number, input: Partial<Budget>) =>
  send<Budget>('put', `${base(space)}/budget`, input)

export async function listExpenses(
  space: number,
  params: { incomplete?: boolean; category_id?: number; page?: number },
): Promise<{ expenses: Expense[]; more: boolean }> {
  const response = await http.get<Data<Expense[]> & { links: { next: string | null } }>(
    `${base(space)}/expenses`,
    { params: { ...params, incomplete: params.incomplete ? 1 : undefined } },
  )
  return { expenses: response.data.data, more: response.data.links.next !== null }
}
export const getExpense = (space: number, id: number) =>
  get<Expense>(`${base(space)}/expenses/${id}`)
export const createExpense = (space: number, input: ExpenseInput) =>
  send<Expense>('post', `${base(space)}/expenses`, input)
export const updateExpense = (space: number, id: number, input: ExpenseInput) =>
  send<Expense>('patch', `${base(space)}/expenses/${id}`, input)
export const deleteExpense = (space: number, id: number) => remove(`${base(space)}/expenses/${id}`)
export const listSuggestions = (space: number) =>
  get<Suggestion[]>(`${base(space)}/expenses/suggestions`)

export const receiptUrl = (space: number, id: number, version = 0) =>
  `${base(space)}/expenses/${id}/receipt?v=${version}`
export async function uploadReceipt(space: number, id: number, image: Blob): Promise<void> {
  await ensureCsrfCookie()
  const form = new FormData()
  form.append('image', image, 'receipt.jpg')
  await http.post(`${base(space)}/expenses/${id}/receipt`, form)
}
export const deleteReceipt = (space: number, id: number) =>
  remove(`${base(space)}/expenses/${id}/receipt`)

export const getSummary = (space: number, date?: string) =>
  get<Summary>(`${base(space)}/summary`, date ? { date } : undefined)
