<template>
  <!-- Grip for dragging a row; pair with VueDraggable's handle=".handle". -->
  <span class="handle" aria-hidden="true">
    <svg width="10" height="16" viewBox="0 0 10 16" fill="currentColor">
      <circle cx="2" cy="2" r="1.5" />
      <circle cx="8" cy="2" r="1.5" />
      <circle cx="2" cy="8" r="1.5" />
      <circle cx="8" cy="8" r="1.5" />
      <circle cx="2" cy="14" r="1.5" />
      <circle cx="8" cy="14" r="1.5" />
    </svg>
  </span>
</template>

<style scoped>
.handle {
  display: grid;
  flex: none;
  place-items: center;
  padding: 0.5rem 0.2rem;
  color: var(--muted);
  cursor: grab;
  touch-action: none;
  user-select: none;
}
</style>
