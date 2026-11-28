<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import BackLink from '@/components/BackLink.vue'
import ProfileAvatar from '@/components/ProfileAvatar.vue'
import { useAppNavigation } from '@/composables/useAppNavigation'
import { errorMessage } from '@/api/http'
import {
  CURRENCIES,
  addMember,
  listMembers,
  removeMember,
  updateSpace,
  type CardId,
  type CardSetting,
  type Currency,
  type Members,
} from '../api'
import { useMoneyStore } from '../store'

/** Insight cards, categories, accounts and sharing for the open space. */
const money$ = useMoneyStore()
const nav = useAppNavigation()
const error = ref('')
const members = ref<Members | null>(null)
const newCategory = ref('')
const newAccount = ref('')
const shareWith = ref<number | null>(null)
const showArchived = ref(false)
const spaceName = ref('')
const homeCurrency = ref<Currency>('CAD')

const CARD_NAMES: Record<CardId, string> = {
  next: 'Next bill and payday',
  period: 'This period',
  categories: 'Categories',
  coming: 'Coming up',
  review: 'Look at later',
  recent: 'Recent expenses',
}

const categories = computed(() =>
  showArchived.value ? money$.categories : money$.categories.filter((c) => !c.archived),
)
const accounts = computed(() =>
  showArchived.value ? money$.accounts : money$.accounts.filter((a) => !a.archived),
)
const archivedCount = computed(
  () =>
    money$.categories.filter((c) => c.archived).length +
    money$.accounts.filter((a) => a.archived).length,
)

async function run(action: () => Promise<unknown>): Promise<void> {
  error.value = ''
  try {
    await action()
  } catch (e) {
    error.value = errorMessage(e)
  }
}

function moveCard(index: number, by: -1 | 1): void {
  const next = [...money$.cards]
  const to = index + by
  if (to < 0 || to >= next.length) return
  ;[next[index], next[to]] = [next[to]!, next[index]!]
  void run(() => money$.saveCards(next))
}

function toggleCard(card: CardSetting): void {
  void run(() =>
    money$.saveCards(
      money$.cards.map((c) => (c.id === card.id ? { ...c, visible: !c.visible } : c)),
    ),
  )
}

function renameCategory(id: number, event: Event): void {
  const name = (event.target as HTMLInputElement).value.trim()
  const current = money$.categories.find((c) => c.id === id)
  if (name && name !== current?.name) void run(() => money$.updateCategory(id, { name }))
}

function renameAccount(id: number, event: Event): void {
  const name = (event.target as HTMLInputElement).value.trim()
  const current = money$.accounts.find((a) => a.id === id)
  if (name && name !== current?.name) void run(() => money$.updateAccount(id, { name }))
}

async function addCategory(): Promise<void> {
  const name = newCategory.value.trim()
  if (!name) return
  await run(() => money$.addCategory(name))
  newCategory.value = ''
}

async function addAccount(): Promise<void> {
  const name = newAccount.value.trim()
  if (!name) return
  await run(() => money$.addAccount(name))
  newAccount.value = ''
}

async function loadMembers(): Promise<void> {
  members.value = await listMembers(money$.id())
}

async function share(): Promise<void> {
  if (!shareWith.value) return
  await run(async () => {
    await addMember(money$.id(), shareWith.value!)
    shareWith.value = null
    await loadMembers()
  })
}

async function unshare(memberId: number, leaving: boolean): Promise<void> {
  await run(async () => {
    await removeMember(money$.id(), memberId)
    if (leaving) {
      money$.ready = false
      await money$.init()
      await nav.startAt({ name: 'money' })
    } else {
      await loadMembers()
    }
  })
}

async function saveSpace(): Promise<void> {
  await run(async () => {
    await updateSpace(money$.id(), {
      name: spaceName.value.trim(),
      home_currency: homeCurrency.value,
    })
    await money$.refreshSpaces()
  })
}

onMounted(() =>
  run(async () => {
    await money$.init()
    spaceName.value = money$.space?.name ?? ''
    homeCurrency.value = money$.currency
    await loadMembers()
  }),
)
</script>

<template>
  <main class="narrow stack settings">
    <BackLink :to="{ name: 'money' }">‹ Money</BackLink>
    <h1>Money settings</h1>
    <p v-if="money$.spaces.length > 1 && money$.space" class="muted">
      For {{ money$.space.is_owner ? 'your space' : `${money$.space.name}’s space` }}.
    </p>

    <p v-if="error" class="error" role="alert">{{ error }}</p>

    <template v-if="money$.ready">
      <section class="card stack">
        <h2>Insights cards</h2>
        <p class="muted small">Only you see your choice.</p>
        <ul class="list">
          <li v-for="(card, index) in money$.cards" :key="card.id" class="line">
            <label class="check grow">
              <input type="checkbox" :checked="card.visible" @change="toggleCard(card)" />
              {{ CARD_NAMES[card.id] }}
            </label>
            <button
              type="button"
              class="link"
              :disabled="index === 0"
              aria-label="Move up"
              @click="moveCard(index, -1)"
            >
              ↑
            </button>
            <button
              type="button"
              class="link"
              :disabled="index === money$.cards.length - 1"
              aria-label="Move down"
              @click="moveCard(index, 1)"
            >
              ↓
            </button>
          </li>
        </ul>
      </section>

      <section class="card stack">
        <h2>Categories</h2>
        <p class="muted small">
          ↻ Carry over: money left at the end of a period moves to the next.
        </p>
        <ul class="list">
          <li
            v-for="(c, index) in categories"
            :key="c.id"
            class="line"
            :class="{ archived: c.archived }"
          >
            <input
              type="text"
              :value="c.name"
              maxlength="50"
              :aria-label="`Name of ${c.name}`"
              class="grow name-input"
              @change="renameCategory(c.id, $event)"
            />
            <button
              type="button"
              class="pill"
              :class="{ on: c.rollover }"
              :aria-pressed="c.rollover"
              title="Carry over unspent money"
              @click="run(() => money$.updateCategory(c.id, { rollover: !c.rollover }))"
            >
              ↻
            </button>
            <button
              type="button"
              class="link"
              :disabled="index === 0"
              aria-label="Move up"
              @click="run(() => money$.moveCategory(c.id, -1))"
            >
              ↑
            </button>
            <button
              type="button"
              class="link"
              @click="run(() => money$.updateCategory(c.id, { archived: !c.archived }))"
            >
              {{ c.archived ? 'Restore' : 'Archive' }}
            </button>
          </li>
        </ul>
        <form class="add" @submit.prevent="addCategory">
          <input
            v-model="newCategory"
            type="text"
            maxlength="50"
            placeholder="New category"
            aria-label="New category"
          />
          <button type="submit" :disabled="!newCategory.trim()">Add</button>
        </form>
      </section>

      <section class="card stack">
        <h2>Accounts</h2>
        <p class="muted small">
          Optional labels for where money comes from: chequing, a credit card, cash.
        </p>
        <ul v-if="accounts.length" class="list">
          <li v-for="a in accounts" :key="a.id" class="line" :class="{ archived: a.archived }">
            <input
              type="text"
              :value="a.name"
              maxlength="50"
              :aria-label="`Name of ${a.name}`"
              class="grow name-input"
              @change="renameAccount(a.id, $event)"
            />
            <button
              type="button"
              class="link"
              @click="run(() => money$.updateAccount(a.id, { archived: !a.archived }))"
            >
              {{ a.archived ? 'Restore' : 'Archive' }}
            </button>
          </li>
        </ul>
        <form class="add" @submit.prevent="addAccount">
          <input
            v-model="newAccount"
            type="text"
            maxlength="50"
            placeholder="Chequing, Mastercard…"
            aria-label="New account"
          />
          <button type="submit" :disabled="!newAccount.trim()">Add</button>
        </form>
      </section>

      <button v-if="archivedCount" type="button" class="link" @click="showArchived = !showArchived">
        {{ showArchived ? 'Hide archived' : `Show archived (${archivedCount})` }}
      </button>

      <section v-if="members" class="card stack">
        <h2>Sharing</h2>
        <p class="muted small">Everyone here can see and change everything in this space.</p>
        <ul class="list">
          <li v-for="m in members.members" :key="m.id" class="line">
            <ProfileAvatar
              :name="m.profile.name"
              :id="m.profile.id"
              :src="m.profile.avatar_url"
              :size="28"
            />
            <span class="grow">
              {{ m.profile.name }}
              <span v-if="m.is_owner" class="muted small">owner</span>
              <span v-else-if="m.is_me" class="muted small">you</span>
            </span>
            <button
              v-if="!m.is_owner && (money$.space?.is_owner || m.is_me)"
              type="button"
              class="link danger-link"
              @click="unshare(m.id, m.is_me)"
            >
              {{ m.is_me ? 'Leave' : 'Remove' }}
            </button>
          </li>
        </ul>
        <form
          v-if="money$.space?.is_owner && members.candidates.length"
          class="add"
          @submit.prevent="share"
        >
          <select v-model="shareWith" aria-label="Share with">
            <option :value="null" disabled>Share with…</option>
            <option v-for="p in members.candidates" :key="p.id" :value="p.id">{{ p.name }}</option>
          </select>
          <button type="submit" :disabled="!shareWith">Share</button>
        </form>
        <p v-else-if="money$.space?.is_owner" class="muted small">
          You can share with the other profiles on your account and people in your families.
        </p>
      </section>

      <section v-if="money$.space?.is_owner" class="card stack">
        <h2>Space</h2>
        <div class="field">
          <label for="space-name">Name</label>
          <input id="space-name" v-model="spaceName" type="text" maxlength="100" />
        </div>
        <div class="field">
          <label for="space-currency">Home currency</label>
          <select id="space-currency" v-model="homeCurrency">
            <option v-for="c in CURRENCIES" :key="c" :value="c">{{ c }}</option>
          </select>
          <span class="muted small">Totals and the budget are shown in this currency.</span>
        </div>
        <button type="button" @click="saveSpace">Save</button>
      </section>
    </template>
  </main>
</template>

<style scoped>
h2 {
  margin: 0;
}

.small {
  font-size: 0.85rem;
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.line {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  padding: 0.35rem 0;
}

.line.archived {
  opacity: 0.55;
}

.grow {
  flex: 1;
  min-width: 0;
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

.name-input {
  padding: 0.4rem 0.6rem;
}

.pill {
  padding: 0.25rem 0.6rem;
  color: var(--muted);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
}

.pill.on {
  color: var(--on-accent);
  background: var(--accent);
  border-color: var(--accent);
}

.add {
  display: flex;
  gap: 0.5rem;
}

.add input,
.add select {
  flex: 1;
}

.field {
  display: flex;
  flex-direction: column;
  gap: 0.35rem;
}

.danger-link {
  color: var(--danger);
}
</style>
