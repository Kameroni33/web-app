<script setup lang="ts">
import { ref } from 'vue'
import { errorMessage } from '@/api/http'
import { useMoneyStore } from '../store'

/** Top of each Money section: whose money, the three sections, and settings. */
const money = useMoneyStore()
const emit = defineEmits<{ switched: [] }>()
const error = ref('')

async function onSwitch(event: Event): Promise<void> {
  error.value = ''
  try {
    await money.switchSpace(Number((event.target as HTMLSelectElement).value))
    emit('switched')
  } catch (e) {
    error.value = errorMessage(e)
  }
}
</script>

<template>
  <div class="money-header stack">
    <div v-if="money.spaces.length > 1" class="row space-row">
      <label for="money-space" class="visually-hidden">Whose money</label>
      <select id="money-space" :value="money.spaceId ?? undefined" @change="onSwitch">
        <option v-for="s in money.spaces" :key="s.id" :value="s.id">
          {{ s.is_owner ? `${s.name} (you)` : s.name }}
        </option>
      </select>
    </div>
    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <div class="row nav-row">
      <nav class="money-nav" aria-label="Money">
        <RouterLink replace :to="{ name: 'money' }" exact-active-class="active"
          >Insights</RouterLink
        >
        <RouterLink replace :to="{ name: 'money-expenses' }" active-class="active">
          Expenses
        </RouterLink>
        <RouterLink replace :to="{ name: 'money-budget' }" active-class="active">Budget</RouterLink>
      </nav>
      <RouterLink
        :to="{ name: 'money-settings' }"
        class="settings-link"
        aria-label="Money settings"
      >
        <svg
          width="20"
          height="20"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          stroke-width="2"
          stroke-linecap="round"
          stroke-linejoin="round"
          aria-hidden="true"
        >
          <circle cx="12" cy="12" r="3" />
          <path
            d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"
          />
        </svg>
      </RouterLink>
    </div>
  </div>
</template>

<style scoped>
.money-header {
  gap: 0.6rem;
}

.space-row select {
  flex: 1;
}

.nav-row {
  flex-wrap: nowrap;
  gap: 0.5rem;
}

.money-nav {
  display: flex;
  flex: 1;
  gap: 0.25rem;
  padding: 0.2rem;
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 10px;
}

.money-nav a {
  flex: 1;
  padding: 0.45rem 0.25rem;
  text-align: center;
  color: var(--text);
  text-decoration: none;
  font-weight: 500;
  border-radius: 8px;
}

.money-nav a.active {
  color: var(--on-accent);
  background: var(--accent);
  font-weight: 600;
}

.settings-link {
  display: grid;
  place-items: center;
  width: 2.6rem;
  height: 2.6rem;
  flex: none;
  color: var(--muted);
  border: 1px solid var(--border);
  border-radius: 10px;
}
</style>
