<script setup lang="ts">
import { computed } from 'vue'
import { Activity, BarChart3, Monitor, ShieldCheck, Smartphone, Tablet } from 'lucide-vue-next'
import type { ConsentAnalyticsData, ConsentLogRetentionSummary } from '../types/cookiebanner'

const props = defineProps<{
  analytics: ConsentAnalyticsData
  retention?: ConsentLogRetentionSummary
  siteId: number
}>()

const decisions = [
  { key: 'accept_all', label: 'Accept all', color: 'bg-emerald-500' },
  { key: 'custom', label: 'Custom', color: 'bg-sky-500' },
  { key: 'reject_all', label: 'Reject', color: 'bg-rose-400' },
  { key: 'withdraw', label: 'Withdraw', color: 'bg-amber-500' },
  { key: 'other', label: 'GPC / Dismiss', color: 'bg-zinc-400' },
] as const

const days = computed(() => props.analytics.daily.map(day => ({
  ...day,
  segments: decisions.map(decision => ({ ...decision, count: day[decision.key] ?? 0 })),
})))

const maxDailyTotal = computed(() => {
  const max = Math.max(...(props.analytics.daily || []).map((d) => d.total), 1)
  return max
})

function actionBadgeClass(action: string): string {
  switch (action) {
    case 'accept_all':
      return 'bg-emerald-50 text-emerald-700 border-emerald-200'
    case 'reject_all':
    case 'gpc_auto':
      return 'bg-rose-50 text-rose-700 border-rose-200'
    case 'custom':
      return 'bg-sky-50 text-sky-700 border-sky-200'
    default:
      return 'bg-zinc-100 text-zinc-700 border-zinc-200'
  }
}

function formatActionLabel(action: string): string {
  return action.replace('_', ' ')
}

function formatTime(iso: string | null): string {
  if (!iso) return 'just now'
  const date = new Date(iso)
  return date.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' })
}
</script>

<template>
  <div class="space-y-6">
    <section class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 bg-white p-4">
      <p v-if="retention" class="text-sm text-zinc-600">
        {{ retention.total_events.toLocaleString() }} consent events available
        <template v-if="retention.oldest_event_at"> since {{ new Date(retention.oldest_event_at).toLocaleDateString() }}</template>.
        Retention: {{ retention.retention_days === null ? 'Keep forever' : `${retention.retention_days} days` }}.
      </p>
      <div class="space-y-1">
        <a
          :href="`/sites/${siteId}/events/export?format=csv`"
          class="inline-block rounded-lg border border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-900 hover:bg-zinc-50"
        >Export consent events (CSV)</a>
        <p class="text-xs text-zinc-500">Up to 5,000 events from the past 90 days.</p>
      </div>
    </section>

    <!-- KPI Row -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="rounded-xl border border-zinc-200 bg-white p-4">
        <div class="flex items-center justify-between text-xs text-zinc-500">
          <span>Consent Events</span>
          <Activity class="h-4 w-4 text-zinc-400" />
        </div>
        <p class="mt-2 text-2xl font-bold text-zinc-900">{{ analytics.total_events }}</p>
        <p class="mt-0.5 text-[11px] text-zinc-500">Anonymized records</p>
      </div>

      <div class="rounded-xl border border-zinc-200 bg-white p-4">
        <div class="flex items-center justify-between text-xs text-zinc-500">
          <span>Accept All</span>
          <ShieldCheck class="h-4 w-4 text-emerald-600" />
        </div>
        <p class="mt-2 text-2xl font-bold text-emerald-700">{{ analytics.accept_rate }}%</p>
        <p class="mt-0.5 text-[11px] text-zinc-500">{{ analytics.actions.accept_all || 0 }} visitors</p>
      </div>

      <div class="rounded-xl border border-zinc-200 bg-white p-4">
        <div class="flex items-center justify-between text-xs text-zinc-500">
          <span>Reject / GPC</span>
          <BarChart3 class="h-4 w-4 text-rose-500" />
        </div>
        <p class="mt-2 text-2xl font-bold text-zinc-900">{{ analytics.reject_rate }}%</p>
        <p class="mt-0.5 text-[11px] text-zinc-500">
          {{ (analytics.actions.reject_all || 0) + (analytics.actions.gpc_auto || 0) }} declined
        </p>
      </div>

      <div class="rounded-xl border border-zinc-200 bg-white p-4">
        <div class="flex items-center justify-between text-xs text-zinc-500">
          <span>Customized</span>
          <BarChart3 class="h-4 w-4 text-sky-600" />
        </div>
        <p class="mt-2 text-2xl font-bold text-sky-700">{{ analytics.custom_rate }}%</p>
        <p class="mt-0.5 text-[11px] text-zinc-500">{{ analytics.actions.custom || 0 }} granular choices</p>
      </div>
    </div>
    <p class="text-xs text-zinc-500">Totals and rates for the last {{ analytics.daily.length }} days.</p>

    <!-- 14-Day Trend -->
    <div class="rounded-xl border border-zinc-200 bg-white p-5">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <div>
          <h3 class="text-sm font-semibold text-zinc-900">{{ analytics.daily.length }}-Day Consent Trend</h3>
          <p class="text-xs text-zinc-500">Daily breakdown by decision type</p>
        </div>
        <div class="flex flex-wrap items-center gap-3 text-[11px] text-zinc-600">
          <span v-for="item in decisions" :key="item.key" class="inline-flex items-center gap-1">
            <span class="h-2.5 w-2.5 rounded-sm" :class="item.color"></span>{{ item.label }}
          </span>
        </div>
      </div>

      <div role="list" aria-label="Daily consent events" class="grid grid-cols-14 gap-1.5 items-end h-36 pt-4">
        <div
          v-for="day in days"
          :key="day.date"
          class="flex flex-col items-center h-full justify-end group"
          role="listitem"
          :aria-label="`${day.date}: ${day.total} events, ${day.segments.map(item => item.label + ' ' + item.count).join(', ')}`"
        >
          <div class="w-full max-w-[22px] flex flex-col-reverse rounded-t overflow-hidden bg-zinc-100" :style="{ height: day.total > 0 ? Math.max(12, Math.round((day.total / maxDailyTotal) * 100)) + '%' : '4px' }">
            <div v-for="item in day.segments" :key="item.key" :class="item.color" :style="{ height: (day.total ? item.count / day.total * 100 : 0) + '%' }"></div>
          </div>
          <span class="mt-1.5 text-[10px] text-zinc-400 truncate max-w-full">{{ day.label.split(' ')[1] }}</span>
        </div>
      </div>
      <details class="workspace-disclosure mt-4">
        <summary>Daily counts</summary>
        <div class="overflow-x-auto">
          <table aria-label="Daily consent counts" class="w-full min-w-[32rem] text-sm tabular-nums">
            <thead><tr><th>Date</th><th v-for="item in decisions" :key="item.key">{{ item.label }}</th><th>Total</th></tr></thead>
            <tbody><tr v-for="day in days" :key="day.date">
              <th scope="row">{{ day.date }}</th><td v-for="item in day.segments" :key="item.key">{{ item.count }}</td><td>{{ day.total }}</td>
            </tr></tbody>
          </table>
        </div>
      </details>
    </div>

    <!-- Category Opt-in & Devices -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <div class="rounded-xl border border-zinc-200 bg-white p-5 space-y-3">
        <h3 class="text-sm font-semibold text-zinc-900">Opt-In Rate by Category</h3>
        <div v-for="cat in analytics.categories" :key="cat.key" class="space-y-1">
          <div class="flex items-center justify-between text-xs">
            <span class="font-medium text-zinc-800">{{ cat.name }}</span>
            <span class="font-mono text-zinc-600">{{ cat.rate }}% ({{ cat.accepted }})</span>
          </div>
          <div class="h-2 w-full rounded-full bg-zinc-100 overflow-hidden">
            <div
              class="h-full rounded-full bg-emerald-600 transition-all"
              :style="{ width: cat.rate + '%' }"
            ></div>
          </div>
        </div>
      </div>

      <div class="rounded-xl border border-zinc-200 bg-white p-5 space-y-4">
        <h3 class="text-sm font-semibold text-zinc-900">Device & Signal Breakdown</h3>
        <div class="grid grid-cols-3 gap-2">
          <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-center">
            <Monitor class="h-4 w-4 mx-auto text-zinc-500" />
            <p class="mt-1 text-lg font-bold text-zinc-900">{{ analytics.devices.desktop || 0 }}</p>
            <p class="text-[11px] text-zinc-500">Desktop</p>
          </div>
          <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-center">
            <Smartphone class="h-4 w-4 mx-auto text-zinc-500" />
            <p class="mt-1 text-lg font-bold text-zinc-900">{{ analytics.devices.mobile || 0 }}</p>
            <p class="text-[11px] text-zinc-500">Mobile</p>
          </div>
          <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 text-center">
            <Tablet class="h-4 w-4 mx-auto text-zinc-500" />
            <p class="mt-1 text-lg font-bold text-zinc-900">{{ analytics.devices.tablet || 0 }}</p>
            <p class="text-[11px] text-zinc-500">Tablet</p>
          </div>
        </div>
        <div class="rounded-lg bg-zinc-50 border border-zinc-200 p-3 text-xs text-zinc-600">
          Auto-honored GPC signals: <strong class="text-zinc-900">{{ analytics.actions.gpc_auto || 0 }}</strong> · Dismissed: <strong class="text-zinc-900">{{ analytics.actions.dismiss || 0 }}</strong>
          · Withdrawn: <strong class="text-zinc-900">{{ analytics.actions.withdraw || 0 }}</strong>
        </div>
      </div>
    </div>

    <!-- Recent Consent Log -->
    <div class="rounded-xl border border-zinc-200 bg-white overflow-hidden">
      <div class="border-b border-zinc-200 px-5 py-3 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-zinc-900">Recent Consent Events</h3>
        <span class="text-[11px] text-zinc-500">No raw IP addresses stored</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="bg-zinc-50 text-zinc-500 border-b border-zinc-200">
            <tr>
              <th scope="col" class="px-4 py-2.5 font-medium">Action</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Accepted Categories</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Device</th>
              <th scope="col" class="px-4 py-2.5 font-medium">Path</th>
              <th scope="col" class="px-4 py-2.5 font-medium">When</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-zinc-100">
            <tr v-if="!analytics.recent.length">
              <td colspan="5" class="px-4 py-6 text-center text-zinc-500">
                No consent events recorded yet. Click a button in the live preview to test!
              </td>
            </tr>
            <tr v-for="item in analytics.recent" :key="item.id" class="hover:bg-zinc-50/70">
              <td class="px-4 py-2.5">
                <span class="inline-flex rounded-full border px-2 py-0.5 text-[11px] font-medium capitalize" :class="actionBadgeClass(item.action)">
                  {{ formatActionLabel(item.action) }}
                </span>
              </td>
              <td class="px-4 py-2.5 font-mono text-[11px] text-zinc-700">
                {{ item.accepted_categories.join(', ') }}
              </td>
              <td class="px-4 py-2.5 capitalize text-zinc-600">{{ item.device_type }}</td>
              <td class="px-4 py-2.5 font-mono text-[11px] text-zinc-600">{{ item.page_path }}</td>
              <td class="px-4 py-2.5 text-zinc-500">{{ formatTime(item.created_at) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
