<script setup lang="ts">
import type { BannerSnapshotData } from '../types/cookiebanner'

defineProps<{
  siteId: number
  snapshots: BannerSnapshotData[]
}>()
</script>

<template>
  <section aria-label="Published banner snapshots">
    <p v-if="snapshots.length === 0" class="text-sm text-slate-600">No snapshots recorded.</p>
    <ul v-else class="divide-y divide-slate-200">
      <li v-for="snapshot in snapshots" :key="snapshot.id" class="space-y-1 py-3 first:pt-0 last:pb-0">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
          <h3 class="text-sm font-semibold text-slate-900">Version {{ snapshot.version }}</h3>
          <span v-if="snapshot.is_current" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800">
            Current live version
          </span>
          <time v-if="snapshot.created_at" :datetime="snapshot.created_at" class="text-xs text-slate-600">
            {{ new Date(snapshot.created_at).toLocaleString() }}
          </time>
        </div>
        <p v-if="snapshot.change_note" class="break-words text-sm text-slate-600">{{ snapshot.change_note }}</p>
        <p class="truncate text-sm font-medium text-slate-800" :title="snapshot.heading">{{ snapshot.heading }}</p>
        <p class="line-clamp-2 break-words text-sm text-slate-600" :title="snapshot.message">{{ snapshot.message }}</p>
        <a
          :href="`/sites/${siteId}/snapshots/${snapshot.id}/export`"
          class="inline-block text-sm font-medium text-emerald-800 hover:underline"
        >Export banner config JSON</a>
      </li>
    </ul>
  </section>
</template>
