<script setup lang="ts">
import { computed, onMounted, ref, type Component } from 'vue'
import { errorMessage } from '@/api/http'
import { getSummary, type CardId, type Summary } from '../api'
import AddButton from '../components/AddButton.vue'
import CategoriesCard from '../components/cards/CategoriesCard.vue'
import ComingUpCard from '../components/cards/ComingUpCard.vue'
import HistoryCard from '../components/cards/HistoryCard.vue'
import NextCard from '../components/cards/NextCard.vue'
import PeriodCard from '../components/cards/PeriodCard.vue'
import RecentCard from '../components/cards/RecentCard.vue'
import ReviewCard from '../components/cards/ReviewCard.vue'
import MoneyHeader from '../components/MoneyHeader.vue'
import { addDays, rangeLabel } from '../format'
import { useMoneyStore } from '../store'

/** The Money home: cards about the current budget period, in the member's chosen order. */
const money = useMoneyStore()
const summary = ref<Summary | null>(null)
const error = ref('')
/** Any date inside the period being shown; null means today's period. */
const date = ref<string | null>(null)

const CARDS: Record<CardId, Component> = {
  next: NextCard,
  period: PeriodCard,
  categories: CategoriesCard,
  history: HistoryCard,
  coming: ComingUpCard,
  review: ReviewCard,
  recent: RecentCard,
}
const visibleCards = computed(() => money.cards.filter((c) => c.visible).map((c) => c.id))

async function load(): Promise<void> {
  error.value = ''
  try {
    await money.init()
    summary.value = await getSummary(money.id(), date.value ?? undefined)
  } catch (e) {
    error.value = errorMessage(e)
  }
}

function step(by: -1 | 1): void {
  if (!summary.value) return
  const p = summary.value.period
  date.value = by === -1 ? addDays(p.start, -1) : addDays(p.end, 1)
  void load()
}

function backToToday(): void {
  date.value = null
  void load()
}

onMounted(load)
</script>

<template>
  <main class="narrow stack insights">
    <MoneyHeader @switched="backToToday" />

    <p v-if="error" class="error" role="alert">{{ error }}</p>
    <p v-if="!summary && !error" class="muted">Loading…</p>

    <template v-if="summary">
      <div class="row period-nav">
        <button type="button" class="secondary step" aria-label="Previous period" @click="step(-1)">
          ‹
        </button>
        <span class="range">
          {{ rangeLabel(summary.period.start, summary.period.end) }}
          <button v-if="!summary.period.is_current" type="button" class="link" @click="backToToday">
            Back to now
          </button>
        </span>
        <button type="button" class="secondary step" aria-label="Next period" @click="step(1)">
          ›
        </button>
      </div>

      <template v-for="id in visibleCards" :key="id">
        <component :is="CARDS[id]" :summary="summary" />
      </template>

      <p v-if="visibleCards.length === 0" class="muted">
        All cards are hidden. <RouterLink :to="{ name: 'money-settings' }">Choose cards</RouterLink>
      </p>
    </template>

    <AddButton />
  </main>
</template>

<style scoped>
.insights {
  padding-bottom: 6rem;
}

.period-nav {
  flex-wrap: nowrap;
  justify-content: space-between;
}

.range {
  display: flex;
  flex-direction: column;
  align-items: center;
  font-weight: 600;
}

.range .link {
  font-size: 0.85rem;
}

.step {
  padding: 0.35rem 0.85rem;
  font-size: 1.2rem;
  line-height: 1;
}
</style>
