<script setup lang="ts">
import { Head } from '@inertiajs/vue3'
import { Cookie } from 'lucide-vue-next'
import StudioFooter from './StudioFooter.vue'

defineProps<{ title: string }>()
</script>

<template>
  <Head :title="`${title} — CookieBanner Studio`" />
  <div class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
    <header class="border-b border-emerald-950 bg-emerald-950 text-white">
      <div class="mx-auto max-w-7xl px-4 py-3 sm:px-6">
        <a href="/" class="inline-flex items-center gap-3 rounded-lg text-lg font-bold hover:underline">
          <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600">
            <Cookie class="h-5 w-5" aria-hidden="true" />
          </span>
          <span>CookieBanner <span class="font-normal text-emerald-200">Studio</span></span>
        </a>
      </div>
    </header>
    <main class="mx-auto w-full max-w-4xl flex-1 space-y-5 px-4 py-8 sm:px-6">
      <h1 class="text-3xl font-bold tracking-tight">{{ title }}</h1>
      <slot />
    </main>
    <StudioFooter />
  </div>
</template>
