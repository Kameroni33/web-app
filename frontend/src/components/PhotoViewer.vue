<script setup lang="ts">
import { onBeforeUnmount, onMounted } from 'vue'

/**
 * A photo filling the screen, with a close button. Tapping outside the
 * photo or pressing Escape also closes it.
 */
defineProps<{ src: string; alt: string }>()
const emit = defineEmits<{ close: [] }>()

function onKey(event: KeyboardEvent): void {
  if (event.key === 'Escape') emit('close')
}

onMounted(() => document.addEventListener('keydown', onKey))
onBeforeUnmount(() => document.removeEventListener('keydown', onKey))
</script>

<template>
  <div class="viewer" role="dialog" aria-modal="true" :aria-label="alt" @click.self="emit('close')">
    <img :src="src" :alt="alt" />
    <button type="button" class="close" aria-label="Close" @click="emit('close')">
      <svg
        width="22"
        height="22"
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="2.5"
        stroke-linecap="round"
        aria-hidden="true"
      >
        <path d="M6 6l12 12M18 6L6 18" />
      </svg>
    </button>
  </div>
</template>

<style scoped>
.viewer {
  position: fixed;
  inset: 0;
  z-index: 50;
  display: grid;
  place-items: center;
  padding: calc(3.5rem + env(safe-area-inset-top)) 1rem calc(1rem + env(safe-area-inset-bottom));
  background: rgb(0 0 0 / 0.92);
}

img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
  border-radius: 6px;
}

.close {
  position: absolute;
  top: calc(0.75rem + env(safe-area-inset-top));
  right: 0.75rem;
  display: grid;
  place-items: center;
  width: 2.75rem;
  height: 2.75rem;
  padding: 0;
  color: #ffffff;
  background: rgb(255 255 255 / 0.18);
  border-radius: 50%;
}
</style>
