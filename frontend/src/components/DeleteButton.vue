<script setup lang="ts">
import { ref } from 'vue'

/**
 * A full-width delete button that asks once: the first tap turns it into
 * "Delete for good", the second emits `confirm`.
 */
defineProps<{ busy?: boolean }>()
const emit = defineEmits<{ confirm: [] }>()
const armed = ref(false)

function tap(): void {
  if (armed.value) emit('confirm')
  else armed.value = true
}
</script>

<template>
  <button
    type="button"
    class="delete"
    :class="{ armed }"
    :disabled="busy"
    @click="tap"
    @blur="armed = false"
  >
    <svg
      width="18"
      height="18"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2"
      stroke-linecap="round"
      stroke-linejoin="round"
      aria-hidden="true"
    >
      <path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3" />
    </svg>
    {{ armed ? 'Delete for good' : 'Delete' }}
  </button>
</template>

<style scoped>
.delete {
  display: flex;
  justify-content: center;
  align-items: center;
  gap: 0.45rem;
  width: 100%;
  color: var(--danger);
  background: transparent;
  border: 1px solid var(--danger);
}

.delete.armed {
  color: #ffffff;
  background: var(--danger);
}
</style>
