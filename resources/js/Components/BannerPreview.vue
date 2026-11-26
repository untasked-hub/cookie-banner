<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Check, Cookie, Globe, Lock, RotateCcw, SlidersHorizontal, X } from 'lucide-vue-next'
import type { CookieSiteData } from '../types/cookiebanner'

const props = defineProps<{
  config: CookieSiteData
  recording: boolean
  lastRecordedMessage: string | null
}>()

const emit = defineEmits<{
  (e: 'simulate-consent', action: 'accept_all' | 'reject_all' | 'custom' | 'dismiss', accepted: string[]): void
}>()

const showPreferences = ref(false)
const bannerVisible = ref(true)
const selectedCategories = ref<string[]>([])

function resetSelection() {
  selectedCategories.value = (props.config.categories || [])
    .filter((c) => c.required || (props.config.compliance_mode === 'opt_out' ? true : c.enabled_by_default))
    .map((c) => c.key)
}

watch(
  () => [props.config.categories, props.config.compliance_mode],
  () => {
    resetSelection()
  },
  { immediate: true, deep: true },
)

const isDarkTheme = computed(() => props.config.theme === 'dark' || props.config.theme === 'slate')

const bannerClasses = computed(() => {
  switch (props.config.theme) {
    case 'dark':
      return 'bg-zinc-950 text-zinc-100 border-zinc-800'
    case 'slate':
      return 'bg-slate-900 text-slate-100 border-slate-700'
    case 'emerald':
      return 'bg-emerald-50 text-emerald-950 border-emerald-200'
    default:
      return 'bg-white text-zinc-900 border-zinc-200'
  }
})

const mutedTextClass = computed(() => (isDarkTheme.value ? 'text-zinc-400' : 'text-zinc-600'))
const outlineBtnClass = computed(() =>
  isDarkTheme.value
    ? 'border-zinc-700 text-zinc-200 hover:bg-zinc-800'
    : 'border-zinc-300 text-zinc-700 hover:bg-zinc-100',
)

const positionWrapperClass = computed(() => {
  switch (props.config.position) {
    case 'bottom_left':
      return 'items-end justify-start p-4'
    case 'bottom_bar':
      return 'items-end justify-center p-0'
    case 'center_modal':
      return 'items-center justify-center p-4 bg-zinc-950/35 backdrop-blur-[1px]'
    default:
      return 'items-end justify-end p-4'
  }
})

const cardWidthClass = computed(() => {
  if (props.config.position === 'bottom_bar') {
    return 'w-full rounded-none border-x-0 border-b-0'
  }
  if (props.config.position === 'center_modal') {
    return 'w-full max-w-md rounded-2xl'
  }
  return 'w-full max-w-sm rounded-2xl'
})

function toggleCategory(key: string, required: boolean) {
  if (required) return
  if (selectedCategories.value.includes(key)) {
    selectedCategories.value = selectedCategories.value.filter((k) => k !== key)
  } else {
    selectedCategories.value = [...selectedCategories.value, key]
  }
}

function handleAcceptAll() {
  const all = (props.config.categories || []).map((c) => c.key)
  bannerVisible.value = false
  emit('simulate-consent', 'accept_all', all)
}

function handleRejectAll() {
  const required = (props.config.categories || []).filter((c) => c.required).map((c) => c.key)
  bannerVisible.value = false
  emit('simulate-consent', 'reject_all', required)
}

function handleSaveCustom() {
  const required = (props.config.categories || []).filter((c) => c.required).map((c) => c.key)
  const merged = Array.from(new Set([...required, ...selectedCategories.value]))
  bannerVisible.value = false
  emit('simulate-consent', 'custom', merged)
}

function handleDismiss() {
  const required = (props.config.categories || []).filter((c) => c.required).map((c) => c.key)
  bannerVisible.value = false
  emit('simulate-consent', 'dismiss', required)
}

function reopenPreview() {
  bannerVisible.value = true
}
</script>

<template>
  <div class="rounded-2xl border border-zinc-200 bg-white shadow-sm overflow-hidden">
    <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-50 px-4 py-3">
      <div class="flex items-center gap-2 text-xs text-zinc-600">
        <span class="inline-flex gap-1.5">
          <span class="h-2.5 w-2.5 rounded-full bg-rose-400"></span>
          <span class="h-2.5 w-2.5 rounded-full bg-amber-400"></span>
          <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
        </span>
        <span class="ml-2 inline-flex items-center gap-1 rounded-md bg-white px-2.5 py-1 border border-zinc-200 font-mono text-[11px] text-zinc-700">
          <Lock class="h-3 w-3 text-emerald-600" />
          {{ config.domain || 'example.com' }}
        </span>
      </div>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100"
        @click="reopenPreview"
      >
        <RotateCcw class="h-3.5 w-3.5" />
        Reset banner
      </button>
    </div>

    <div class="relative min-h-[430px] bg-gradient-to-br from-zinc-100 via-zinc-50 to-emerald-50/40 flex flex-col justify-between">
      <!-- Simulated Host Website Content -->
      <div class="p-6 space-y-4 select-none">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2 text-sm font-semibold text-zinc-700">
            <Globe class="h-4 w-4 text-zinc-500" />
            <span>{{ config.name }}</span>
          </div>
          <div class="flex items-center gap-2 text-xs text-zinc-500">
            <span class="rounded-full bg-white/80 px-2.5 py-0.5 border border-zinc-200">
              Mode: {{ config.compliance_mode.replace('_', ' ').toUpperCase() }}
            </span>
          </div>
        </div>
        <div class="grid grid-cols-3 gap-3 opacity-60">
          <div class="h-16 rounded-xl bg-white border border-zinc-200/80 p-3">
            <div class="h-2 w-12 rounded bg-zinc-200"></div>
            <div class="mt-2 h-3 w-20 rounded bg-zinc-300"></div>
          </div>
          <div class="h-16 rounded-xl bg-white border border-zinc-200/80 p-3">
            <div class="h-2 w-14 rounded bg-zinc-200"></div>
            <div class="mt-2 h-3 w-16 rounded bg-zinc-300"></div>
          </div>
          <div class="h-16 rounded-xl bg-white border border-zinc-200/80 p-3">
            <div class="h-2 w-10 rounded bg-zinc-200"></div>
            <div class="mt-2 h-3 w-24 rounded bg-zinc-300"></div>
          </div>
        </div>
        <p class="text-xs text-zinc-500 max-w-md">
          Interactive preview: click any button below to record a live anonymized consent event to Postgres and watch the Analytics tab update.
        </p>
      </div>

      <!-- Simulated Cookie Banner -->
      <div
        v-if="bannerVisible"
        class="absolute inset-0 flex pointer-events-none"
        :class="positionWrapperClass"
      >
        <div
          class="pointer-events-auto border p-4 shadow-xl transition-all"
          :class="[bannerClasses, cardWidthClass]"
        >
          <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2">
              <Cookie class="h-4 w-4 shrink-0" :style="{ color: config.accent_color }" />
              <h3 class="text-sm font-semibold leading-snug">
                {{ config.heading }}
              </h3>
            </div>
            <button
              v-if="config.show_close_button"
              type="button"
              aria-label="Dismiss banner"
              class="rounded-md p-1 transition hover:opacity-75"
              :class="mutedTextClass"
              :disabled="recording"
              @click="handleDismiss"
            >
              <X class="h-4 w-4" />
            </button>
          </div>

          <p class="mt-2 text-xs leading-relaxed" :class="mutedTextClass">
            {{ config.message }}
            <a
              v-if="config.privacy_policy_url && /^https?:\/\//i.test(config.privacy_policy_url)"
              :href="config.privacy_policy_url"
              target="_blank"
              rel="noopener noreferrer"
              class="underline font-medium ml-1"
              :style="{ color: config.accent_color }"
            >
              Privacy Policy
            </a>
          </p>

          <!-- Category Customization Panel -->
          <div v-if="showPreferences && config.compliance_mode !== 'notice_only'" class="mt-3 space-y-2 max-h-48 overflow-y-auto pr-1">
            <div
              v-for="cat in config.categories"
              :key="cat.key"
              class="flex items-start justify-between gap-3 rounded-lg border p-2.5 text-xs"
              :class="isDarkTheme ? 'border-zinc-800 bg-zinc-900/60' : 'border-zinc-200 bg-zinc-50/70'"
            >
              <div class="space-y-0.5">
                <div class="font-semibold flex items-center gap-1.5">
                  <span>{{ cat.name }}</span>
                  <span v-if="cat.required" class="rounded px-1.5 py-0.5 text-[10px] font-medium bg-zinc-200 text-zinc-700">
                    Required
                  </span>
                </div>
                <p class="text-[11px] leading-snug" :class="mutedTextClass">
                  {{ cat.description }}
                </p>
                <p v-if="cat.cookies?.length" class="text-[10px] font-mono opacity-75">
                  Cookies: {{ cat.cookies.join(', ') }}
                </p>
              </div>
              <input
                type="checkbox"
                class="mt-1 h-4 w-4 rounded cursor-pointer"
                :style="{ accentColor: config.accent_color }"
                :checked="cat.required || selectedCategories.includes(cat.key)"
                :disabled="cat.required"
                @change="toggleCategory(cat.key, cat.required)"
              />
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="mt-4 flex flex-wrap items-center justify-end gap-2">
            <button
              v-if="config.compliance_mode !== 'notice_only'"
              type="button"
              class="inline-flex items-center gap-1 rounded-lg border px-3 py-1.5 text-xs font-medium transition"
              :class="outlineBtnClass"
              @click="showPreferences = !showPreferences"
            >
              <SlidersHorizontal class="h-3 w-3" />
              {{ config.customize_label }}
            </button>
            <button
              v-if="config.show_reject_all && config.compliance_mode !== 'notice_only'"
              type="button"
              class="rounded-lg border px-3 py-1.5 text-xs font-medium transition"
              :class="outlineBtnClass"
              :disabled="recording"
              @click="handleRejectAll"
            >
              {{ config.reject_all_label }}
            </button>
            <button
              v-if="showPreferences && config.compliance_mode !== 'notice_only'"
              type="button"
              class="rounded-lg px-3 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:opacity-90"
              :style="{ backgroundColor: config.accent_color }"
              :disabled="recording"
              @click="handleSaveCustom"
            >
              {{ config.save_preferences_label }}
            </button>
            <button
              type="button"
              class="rounded-lg px-3.5 py-1.5 text-xs font-semibold text-white shadow-sm transition hover:opacity-90"
              :style="{ backgroundColor: config.accent_color }"
              :disabled="recording"
              @click="handleAcceptAll"
            >
              {{ config.accept_all_label }}
            </button>
          </div>
        </div>
      </div>

      <!-- Post-Consent State Pill -->
      <div v-else class="p-6 flex items-center justify-center">
        <div class="rounded-xl border border-emerald-200 bg-white px-4 py-3 shadow-sm flex items-center gap-3 text-xs text-zinc-700">
          <span class="flex h-7 w-7 items-center justify-center rounded-full bg-emerald-100 text-emerald-700">
            <Check class="h-4 w-4" />
          </span>
          <div>
            <p class="font-semibold text-zinc-900">
              {{ lastRecordedMessage || (recording ? 'Recording consent…' : 'Consent choice recorded') }}
            </p>
            <p class="text-zinc-500">
              Banner hidden for {{ config.consent_expiry_days }} days. Click "Reset banner" to test another choice.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
