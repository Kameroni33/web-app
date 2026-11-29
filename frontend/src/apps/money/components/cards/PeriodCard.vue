<script setup lang="ts">
import { computed } from 'vue'
import type { Summary } from '../../api'
import { money } from '../../format'
import StackedBar from '../StackedBar.vue'

/** The budget period at a glance: income, spent, still to come, left. */
const props = defineProps<{ summary: Summary }>()

const s = computed(() => props.summary)
const c = computed(() => props.summary.currency)
</script>

<template>
  <section class="card stack period">
    <div class="row head">
      <h2>This Period</h2>
      <span v-if="s.period.days_left" class="muted">
        {{ s.period.days_left }} {{ s.period.days_left === 1 ? 'day' : 'days' }} left
      </span>
    </div>

    <div class="big">
      <template v-if="s.period.is_past">
        <span class="muted">{{ s.totals.remaining < 0 ? 'Over budget' : 'Under budget' }}</span>
        <strong :class="{ negative: s.totals.remaining < 0 }">
          {{ money(Math.abs(s.totals.remaining), c) }}
        </strong>
      </template>
      <template v-else>
        <span class="muted">Left</span>
        <strong :class="{ negative: s.totals.left < 0 }">{{ money(s.totals.left, c) }}</strong>
      </template>
    </div>

    <StackedBar
      :total="s.totals.budgeted + Math.max(0, s.totals.unallocated)"
      :segments="[
        { value: s.totals.spent, tone: 'spent' },
        { value: s.totals.upcoming, tone: 'upcoming' },
      ]"
      :label="`${money(s.totals.spent, c)} spent and ${money(s.totals.upcoming, c)} still to come`"
    />

    <dl class="figures">
      <div>
        <dt>Planned income</dt>
        <dd>{{ money(s.income.planned, c) }}</dd>
      </div>
      <div>
        <dt><span class="dot spent" />Spent</dt>
        <dd>{{ money(s.totals.spent, c) }}</dd>
      </div>
      <div>
        <dt><span class="dot upcoming" />Bills to come</dt>
        <dd>{{ money(s.totals.upcoming, c) }}</dd>
      </div>
      <div>
        <dt>Paydays this period</dt>
        <dd>
          {{ money(s.income.received, c) }}
          <span v-if="s.income.scheduled !== s.income.received" class="muted">
            of {{ money(s.income.scheduled, c) }}
          </span>
        </dd>
      </div>
      <div v-if="s.totals.unallocated !== 0">
        <dt>{{ s.totals.unallocated > 0 ? 'Unallocated' : 'Over-allocated' }}</dt>
        <dd :class="{ negative: s.totals.unallocated < 0 }">
          {{ money(Math.abs(s.totals.unallocated), c) }}
        </dd>
      </div>
    </dl>
  </section>
</template>

<style scoped>
.period {
  gap: 0.75rem;
}

.head {
  justify-content: space-between;
}

.head h2 {
  margin: 0;
}

.big {
  display: flex;
  flex-direction: column;
}

.big strong {
  font-size: 1.9rem;
  line-height: 1.2;
}

.negative {
  color: var(--danger);
}

.figures {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 0.5rem 1rem;
  margin: 0;
}

.figures dt {
  font-size: 0.8rem;
  color: var(--muted);
}

.figures dd {
  margin: 0;
  font-weight: 600;
}

.dot {
  display: inline-block;
  width: 0.6rem;
  height: 0.6rem;
  margin-right: 0.3rem;
  border-radius: 50%;
}

.dot.spent {
  background: var(--accent);
}

.dot.upcoming {
  background: var(--accent);
  opacity: 0.45;
}
</style>
