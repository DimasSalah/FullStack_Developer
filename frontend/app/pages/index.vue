<template>
  <main class="flex min-h-screen items-center justify-center bg-background px-4 text-text-secondary">
    <div class="panel px-4 py-3 text-sm">Redirecting...</div>
  </main>
</template>

<script setup lang="ts">
const token = useCookie<string | null>('auth_token')

await navigateTo(token.value ? '/dashboard' : '/login', { replace: true })
</script>
