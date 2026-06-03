<template>
  <div class="min-h-screen bg-background text-text-primary">
    <NuxtRouteAnnouncer />
    <NuxtPage />
    <Toaster
      theme="dark"
      position="bottom-right"
      rich-colors
      close-button
    />
  </div>
</template>

<script setup lang="ts">
import { Toaster } from 'vue-sonner'
import 'vue-sonner/style.css'
</script>
