import type { RouteRecordRaw } from 'vue-router'

const meta = { requiresAuth: true, app: 'money' }

export const moneyRoutes: RouteRecordRaw[] = [
  { path: '/money', name: 'money', component: () => import('./views/InsightsView.vue'), meta },
  {
    path: '/money/expenses',
    name: 'money-expenses',
    component: () => import('./views/ExpensesView.vue'),
    meta,
  },
  {
    path: '/money/expenses/new',
    name: 'money-expense-new',
    component: () => import('./views/ExpenseView.vue'),
    meta,
  },
  {
    path: '/money/expenses/:id(\\d+)',
    name: 'money-expense',
    component: () => import('./views/ExpenseView.vue'),
    props: true,
    meta,
  },
  {
    path: '/money/budget',
    name: 'money-budget',
    component: () => import('./views/BudgetView.vue'),
    meta,
  },
  {
    path: '/money/budget/new/:direction(income|expense)',
    name: 'money-recurring-new',
    component: () => import('./views/RecurringView.vue'),
    props: true,
    meta,
  },
  {
    path: '/money/budget/items/:id(\\d+)',
    name: 'money-recurring',
    component: () => import('./views/RecurringView.vue'),
    props: true,
    meta,
  },
  {
    path: '/money/settings',
    name: 'money-settings',
    component: () => import('./views/MoneySettingsView.vue'),
    meta,
  },
]
