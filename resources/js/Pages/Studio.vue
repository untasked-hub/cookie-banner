<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { BarChart3, Code2, Cookie, LogIn, LogOut, Plus, ShieldCheck, SlidersHorizontal, Trash2, UserPlus } from 'lucide-vue-next'
import BannerPreview from '../Components/BannerPreview.vue'
import AnalyticsPanel from '../Components/AnalyticsPanel.vue'
import DeployModelPanel from '../Components/DeployModelPanel.vue'
import ConfigEditorPanel from '../Components/ConfigEditorPanel.vue'
import GettingStartedPanel from '../Components/GettingStartedPanel.vue'
import StudioModals from '../Components/StudioModals.vue'
import type { ConsentAnalyticsData, CookieSiteData, SiteSummaryItem } from '../types/cookiebanner'

const props = defineProps<{
  appName: string
  sites: SiteSummaryItem[]
  activeSite: CookieSiteData
  canEditActive: boolean
  analytics: ConsentAnalyticsData
  install: {
    script_url: string
    script_tag: string
    consent_endpoint: string
    studio_url: string
  }
  nextSteps: string[]
  apiDocsUrl: string
}>()

const page = usePage<{
  auth?: { user?: { id: number; name: string; email: string } | null }
  flash?: string | null
}>()

const user = computed(() => page.props.auth?.user ?? null)
const flashStatus = computed(() => page.props.flash ?? null)

const activeTab = ref<'configure' | 'analytics' | 'deploy'>('configure')
const showAuth = ref(false)
const authMode = ref<'login' | 'register'>('register')
const showCreateSite = ref(false)
const saving = ref(false)
const errors = ref<Record<string, string>>({})
const recording = ref(false)
const lastRecordedMessage = ref<string | null>(null)

function cloneSite(site: CookieSiteData): CookieSiteData {
  return JSON.parse(JSON.stringify(site))
}

const form = reactive<CookieSiteData>(cloneSite(props.activeSite))

watch(
  () => props.activeSite,
  (next) => {
    Object.assign(form, cloneSite(next))
    errors.value = {}
    lastRecordedMessage.value = null
  },
  { deep: true }
)

function openAuth(mode: 'login' | 'register') {
  authMode.value = mode
  showAuth.value = true
}

function selectSite(publicKey: string) {
  router.get('/', { site: publicKey }, { preserveScroll: true })
}

function resetForm() {
  Object.assign(form, cloneSite(props.activeSite))
  errors.value = {}
}

function addCategory() {
  if (form.categories.length >= 10) return
  let num = form.categories.length + 1
  while (form.categories.some((category) => category.key === `custom_${num}`)) num++
  form.categories.push({
    key: `custom_${num}`,
    name: `Custom Category ${num}`,
    description: 'Optional cookies controlled by visitor consent.',
    required: false,
    enabled_by_default: false,
    cookies: [],
  })
}

function removeCategory(idx: number) {
  if (form.categories[idx]?.required) return
  form.categories.splice(idx, 1)
}

function saveConfig() {
  if (!props.canEditActive && !user.value) {
    openAuth('register')
    return
  }
  saving.value = true
  errors.value = {}
  const payload = {
    name: form.name,
    domain: form.domain,
    compliance_mode: form.compliance_mode,
    position: form.position,
    theme: form.theme,
    accent_color: form.accent_color,
    heading: form.heading,
    message: form.message,
    accept_all_label: form.accept_all_label,
    reject_all_label: form.reject_all_label,
    customize_label: form.customize_label,
    save_preferences_label: form.save_preferences_label,
    privacy_policy_url: form.privacy_policy_url || null,
    show_reject_all: form.show_reject_all,
    show_close_button: form.show_close_button,
    respect_dnt: form.respect_dnt,
    respect_gpc: form.respect_gpc,
    auto_block_scripts: form.auto_block_scripts,
    consent_expiry_days: form.consent_expiry_days,
    categories: form.categories.map((category) => ({ ...category })),
  }

  const opts = {
    preserveScroll: true,
    onError: (errs: Record<string, string>) => {
      errors.value = errs
    },
    onFinish: () => {
      saving.value = false
    },
  }

  router.put(`/sites/${form.id}`, payload, opts)
}

function deleteActiveSite() {
  if (!user.value || form.is_demo) return
  router.delete(`/sites/${form.id}`, { preserveScroll: true })
}

function logout() {
  router.post('/auth/logout', {}, { preserveScroll: true })
}

async function handleSimulateConsent(
  action: 'accept_all' | 'reject_all' | 'custom' | 'dismiss',
  accepted: string[]
) {
  recording.value = true
  lastRecordedMessage.value = null
  try {
    const res = await fetch(`/api/consent/${form.public_key}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({
        action,
        accepted_categories: accepted,
        page_path: '/preview',
        device_type: 'desktop',
        country_code: 'US',
      }),
    })
    if (!res.ok) throw new Error('Consent request failed')
    lastRecordedMessage.value = `Recorded "${action.replaceAll('_', ' ')}" event — analytics updated.`
    router.reload({ only: ['analytics'] })
  } catch {
    lastRecordedMessage.value = 'Could not record preview consent. Try again.'
  } finally {
    recording.value = false
  }
}
</script>

<template>
  <Head :title="`${appName} — Open-Core Cookie Consent & Analytics`" />

  <div class="min-h-screen bg-slate-50 text-slate-900">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/90 backdrop-blur">
      <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
            <Cookie class="h-5 w-5" />
          </div>
          <div>
            <div class="flex items-center gap-2">
              <h1 class="text-lg font-bold tracking-tight text-slate-900">{{ appName }}</h1>
              <span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                MIT Open Core + SaaS
              </span>
            </div>
            <p class="text-xs text-slate-500">Configurable cookie consent banners, script blocking & privacy-first analytics</p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <select
            :value="activeSite.public_key"
            aria-label="Active site"
            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700"
            @change="selectSite(($event.target as HTMLSelectElement).value)"
          >
            <option v-for="s in sites" :key="s.id" :value="s.public_key">
              {{ s.name }} ({{ s.domain }}){{ s.is_demo ? ' — Demo' : '' }}
            </option>
          </select>

          <button
            v-if="user"
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700"
            @click="showCreateSite = true"
          >
            <Plus class="h-3.5 w-3.5" /> New Site
          </button>

          <button
            v-if="user && !activeSite.is_demo"
            type="button"
            title="Delete current site"
            class="inline-flex items-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-600 hover:bg-rose-100"
            @click="deleteActiveSite"
          >
            <Trash2 class="h-4 w-4" />
          </button>

          <template v-if="user">
            <span class="hidden sm:inline text-xs font-medium text-slate-600 px-1">{{ user.name }}</span>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="logout"
            >
              <LogOut class="h-3.5 w-3.5" /> Sign Out
            </button>
          </template>
          <template v-else>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
              @click="openAuth('login')"
            >
              <LogIn class="h-3.5 w-3.5" /> Sign In
            </button>
            <button
              type="button"
              class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-slate-800"
              @click="openAuth('register')"
            >
              <UserPlus class="h-3.5 w-3.5" /> Create account
            </button>
          </template>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-6 sm:px-6 space-y-6">
      <GettingStartedPanel
        :is-authenticated="Boolean(user)"
        :is-demo-site="activeSite.is_demo"
        :site-name="activeSite.name"
        :domain="activeSite.domain"
        :install="install"
        :next-steps="nextSteps"
        :api-docs-url="apiDocsUrl"
        @open-register="openAuth('register')"
        @open-create-site="showCreateSite = true"
      />

      <div
        v-if="flashStatus"
        role="status"
        class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800"
      >
        <ShieldCheck class="h-4 w-4 shrink-0" />
        <span>{{ flashStatus }}</span>
      </div>

      <div class="grid gap-6 lg:grid-cols-12 items-start">
        <div class="min-w-0 space-y-4 lg:col-span-7">
          <div class="grid gap-1 rounded-xl border border-slate-200 bg-white p-1 shadow-sm sm:grid-cols-3">
            <button
              type="button"
              :class="[
                'flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition',
                activeTab === 'configure' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100',
              ]"
              @click="activeTab = 'configure'"
              :aria-pressed="activeTab === 'configure'"
            >
              <SlidersHorizontal class="h-3.5 w-3.5" /> Configure Banner
            </button>
            <button
              type="button"
              :class="[
                'flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition',
                activeTab === 'analytics' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100',
              ]"
              @click="activeTab = 'analytics'"
              :aria-pressed="activeTab === 'analytics'"
            >
              <BarChart3 class="h-3.5 w-3.5" /> Consent Analytics ({{ analytics.total_events }})
            </button>
            <button
              type="button"
              :class="[
                'flex-1 inline-flex items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-xs font-semibold transition',
                activeTab === 'deploy' ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100',
              ]"
              @click="activeTab = 'deploy'"
              :aria-pressed="activeTab === 'deploy'"
            >
              <Code2 class="h-3.5 w-3.5" /> SaaS Embed & Self-Host
            </button>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <ConfigEditorPanel
              v-if="activeTab === 'configure'"
              :form="form"
              :can-edit="canEditActive"
              :saving="saving"
              :is-authenticated="Boolean(user)"
              :errors="errors"
              @save="saveConfig"
              @reset="resetForm"
              @add-category="addCategory"
              @remove-category="removeCategory"
            />
            <AnalyticsPanel v-else-if="activeTab === 'analytics'" :analytics="analytics" />
            <DeployModelPanel v-else :site="form" />
          </div>
        </div>

        <div class="min-w-0 lg:col-span-5 lg:sticky lg:top-20">
          <BannerPreview
            :config="form"
            :recording="recording"
            :last-recorded-message="lastRecordedMessage"
            @simulate-consent="handleSimulateConsent"
          />
        </div>
      </div>
    </main>

    <StudioModals
      :show-auth="showAuth"
      :auth-mode="authMode"
      :show-create-site="showCreateSite"
      :suggested-domain="activeSite.is_demo ? '' : activeSite.domain"
      @close-auth="showAuth = false"
      @switch-auth-mode="authMode = $event"
      @close-create-site="showCreateSite = false"
    />
  </div>
</template>
