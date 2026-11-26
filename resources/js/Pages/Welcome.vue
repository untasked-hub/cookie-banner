<script setup lang="ts">
defineProps<{ title: string }>()
</script>

<template>
  <main class="min-h-screen bg-zinc-50 text-zinc-900 p-8">
    <h1 class="text-3xl font-semibold tracking-tight">{{ title }}</h1>
    <p class="mt-2 text-zinc-600">CookieBanner — Open-Core Cookie Consent Management &amp; Analytics Studio.</p>
  </main>
</template>
