<script setup lang="ts">
defineProps<{ categories: string[] }>()
const selected = defineModel<string | null>({ required: true })
</script>

<template>
  <div v-if="categories.length" class="filters" role="group" aria-label="Category">
    <button type="button" :class="{ on: selected === null }" @click="selected = null">All</button>
    <button
      v-for="category in categories"
      :key="category"
      type="button"
      :class="{ on: selected === category }"
      @click="selected = category"
    >
      {{ category }}
    </button>
  </div>
</template>

<style scoped>
.filters {
  display: flex;
  gap: 0.4rem;
  overflow-x: auto;
  scrollbar-width: none;
}

.filters button {
  flex: none;
  padding: 0.3rem 0.8rem;
  font-weight: 500;
  font-size: 0.9rem;
  color: var(--text);
  background: var(--surface);
  border: 1px solid var(--border);
  border-radius: 999px;
}

.filters button.on {
  color: var(--on-accent);
  background: var(--accent);
  border-color: var(--accent);
}
</style>
