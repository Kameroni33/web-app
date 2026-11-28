<template>
  <!-- Always within thumb reach: log an expense from any Money page. -->
  <RouterLink :to="{ name: 'money-expense-new' }" class="add-button" aria-label="Add an expense">
    <svg
      width="26"
      height="26"
      viewBox="0 0 24 24"
      fill="none"
      stroke="currentColor"
      stroke-width="2.5"
      stroke-linecap="round"
      aria-hidden="true"
    >
      <path d="M12 5v14M5 12h14" />
    </svg>
  </RouterLink>
</template>

<style scoped>
.add-button {
  position: fixed;
  right: max(1.25rem, calc((100vw - 32rem) / 2 + 1rem));
  bottom: calc(1.25rem + env(safe-area-inset-bottom));
  z-index: 10;
  display: grid;
  place-items: center;
  width: 3.5rem;
  height: 3.5rem;
  color: var(--on-accent);
  background: var(--accent);
  border-radius: 50%;
  box-shadow: 0 6px 18px rgb(0 0 0 / 0.25);
  transition: transform 0.1s;
}

.add-button:active {
  transform: scale(0.94);
}
</style>
