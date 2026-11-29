<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import { Head, router, usePage } from '@inertiajs/vue3'
import { BarChart3, CircleAlert, CircleCheck, CircleX, Code2, Cookie, LogIn, LogOut, Plus, ShieldCheck, SlidersHorizontal, Trash2, UserPlus } from 'lucide-vue-next'
import AgentQuickstart from '../Components/AgentQuickstart.vue'
import BannerPreview from '../Components/BannerPreview.vue'
import AnalyticsPanel from '../Components/AnalyticsPanel.vue'
import DeployModelPanel from '../Components/DeployModelPanel.vue'
import ConfigEditorPanel from '../Components/ConfigEditorPanel.vue'
import GettingStartedPanel from '../Components/GettingStartedPanel.vue'
import SnapshotsPanel from '../Components/SnapshotsPanel.vue'
import StudioModals from '../Components/StudioModals.vue'
import type { AccessibilityAuditReport, BannerSnapshotData, ConsentAnalyticsData, ConsentLogRetentionSummary, CookieSiteData, CopyLinterReport, InstallDetails, SelfHostDoctorReport, SiteSummaryItem } from '../types/cookiebanner'

const props = defineProps<{
  appName: string
  previewRuntime: string
  sites: SiteSummaryItem[]
  activeSite: CookieSiteData
  canEditActive: boolean
  analytics: ConsentAnalyticsData
  retention: ConsentLogRetentionSummary
  snapshots: BannerSnapshotData[]
  install: InstallDetails
  verification: {
    install_status: 'verified' | 'pending' | 'check_failed'
    install_ping_at: string | null
    install_check_at: string | null
    install_check_status: 'snippet_found' | 'snippet_missing' | 'stale_snippet' | 'config_mismatch' | 'embed_unreachable' | 'unreachable' | 'error' | null
    install_check_http_status: number | null
    install_check_detail: string | null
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

const panels = [
  { key: 'configure', label: 'Configure', title: 'Configure banner', icon: SlidersHorizontal },
  { key: 'analytics', label: 'Analytics', title: 'Consent analytics', icon: BarChart3 },
  { key: 'deploy', label: 'Install', title: 'Installation', icon: Code2 },
  { key: 'snapshots', label: 'Snapshots', title: 'Snapshots', icon: null },
] as const
const activeTab = ref<typeof panels[number]['key']>('configure')
const previewDialog = ref<HTMLDialogElement | null>(null)
let lastField: HTMLElement | null = null
let returnTarget: HTMLElement | null = null
let returnScroll = 0

function rememberField(event: FocusEvent) {
  if (event.target instanceof HTMLElement && event.target.matches('input, textarea, select')) lastField = event.target
}

function openPreview(event: MouseEvent) {
  returnTarget = lastField?.isConnected ? lastField : event.currentTarget as HTMLElement
  returnScroll = window.scrollY
  previewDialog.value?.showModal()
}

function returnToEditor() {
  returnTarget?.focus({ preventScroll: true })
  window.scrollTo(0, returnScroll)
}

const showAuth = ref(false)
const authMode = ref<'login' | 'register'>('register')
const showCreateSite = ref(false)
const saving = ref(false)
const dismissedSite = ref<number | null>(null)
const verifying = ref(false)
const doctorReport = ref<SelfHostDoctorReport | null>(null)
const runningDoctor = ref(false)
const doctorError = ref(false)
const auditReport = ref<AccessibilityAuditReport | null>(null)
const runningAudit = ref(false)
const auditError = ref(false)
const overallAuditStatus = computed(() => {
  if (!auditReport.value?.ok) return 'fail'
  return auditReport.value.checks.some((check) => check.status === 'warn') ? 'warn' : 'pass'
})
const copyLinterReport = ref<CopyLinterReport | null>(null)
const runningCopyLinter = ref(false)
const copyLinterError = ref(false)
const reportStatus = {
  pass: { label: 'Pass', icon: CircleCheck, classes: 'bg-emerald-100 text-emerald-800' },
  warn: { label: 'Warn', icon: CircleAlert, classes: 'bg-amber-100 text-amber-900' },
  fail: { label: 'Fail', icon: CircleX, classes: 'bg-rose-100 text-rose-800' },
}
const checkStatusLabel = {
  snippet_found: 'Snippet found',
  snippet_missing: 'Snippet missing',
  stale_snippet: 'Outdated embed snippet',
  config_mismatch: 'Configuration mismatch',
  embed_unreachable: 'Embed unreachable',
  unreachable: 'Site unreachable',
  error: 'Error',
}

function formatInstallTime(value: string | null) {
  return value ? new Date(value).toLocaleString() : 'Never'
}

function verifyInstall() {
  verifying.value = true
  router.post(`/sites/${props.activeSite.id}/verify`, {}, {
    preserveScroll: true,
    only: ['verification', 'flash'],
    onFinish: () => { verifying.value = false },
  })
}
async function runDoctor() {
  runningDoctor.value = true
  doctorReport.value = null
  doctorError.value = false

  try {
    const response = await fetch('/doctor', { headers: { Accept: 'application/json' } })
    if (!response.ok) throw new Error('Doctor request failed')
    doctorReport.value = await response.json()
  } catch {
    doctorError.value = true
  } finally {
    runningDoctor.value = false
  }
}

async function runAccessibilityAudit() {
  const site = props.activeSite
  runningAudit.value = true
  auditReport.value = null
  auditError.value = false

  try {
    const xsrf = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    const response = await fetch(`/sites/${site.id}/accessibility-audit`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length)) } : {}),
      },
    })
    if (!response.ok) throw new Error('Accessibility audit request failed')
    const report: AccessibilityAuditReport = await response.json()
    if (props.activeSite === site) auditReport.value = report
  } catch {
    if (props.activeSite === site) auditError.value = true
  } finally {
    runningAudit.value = false
  }
}

async function runCopyLinter() {
  const site = props.activeSite
  runningCopyLinter.value = true
  copyLinterReport.value = null
  copyLinterError.value = false

  try {
    const xsrf = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    const response = await fetch(`/sites/${site.id}/copy-linter`, {
      method: 'POST',
      headers: {
        Accept: 'application/json',
        ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length)) } : {}),
      },
    })
    if (!response.ok) throw new Error('Copy linter request failed')
    const report: CopyLinterReport = await response.json()
    if (props.activeSite === site) copyLinterReport.value = report
  } catch {
    if (props.activeSite === site) copyLinterError.value = true
  } finally {
    runningCopyLinter.value = false
  }
}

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
    auditReport.value = null
    auditError.value = false
    copyLinterReport.value = null
    copyLinterError.value = false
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
    consent_log_retention_days: form.consent_log_retention_days,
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

async function importConfig(file: File) {
  const { id } = props.activeSite
  saving.value = true
  errors.value = {}

  try {
    const body = await file.text()
    JSON.parse(body)
    const xsrf = document.cookie.split('; ').find((cookie) => cookie.startsWith('XSRF-TOKEN='))
    const response = await fetch(`/sites/${id}/import-config`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        ...(xsrf ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length)) } : {}),
      },
      body,
    })

    if (!response.ok) {
      const failure = await response.json()
      if (props.activeSite.id === id) {
        errors.value = failure.errors
          ? Object.fromEntries(Object.entries(failure.errors).map(([field, messages]) => [
            field, (messages as string[])[0],
          ]))
          : { import: failure.message ?? 'Could not import configuration. Try again.' }
      }
      return
    }

    if (props.activeSite.id === id) {
      await new Promise<void>((resolve) => router.reload({ onFinish: () => resolve() }))
    }
  } catch (error) {
    if (props.activeSite.id === id) {
      errors.value = {
        import: error instanceof SyntaxError
          ? 'Choose a valid JSON configuration file.'
          : 'Could not import configuration. Try again.',
      }
    }
  } finally {
    saving.value = false
  }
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
    router.reload({ only: ['analytics', 'retention'] })
  } catch {
    lastRecordedMessage.value = 'Could not record preview consent. Try again.'
  } finally {
    recording.value = false
  }
}
</script>

<template>
  <Head :title="`${appName} — Open-Core Cookie Consent & Analytics`" />

  <div class="studio min-h-screen bg-slate-50 text-slate-900">
    <a class="skip-link" href="#workspace-navigation">Skip to workspace navigation</a>
    <header class="relative border-b border-emerald-950 bg-emerald-950 text-white">
      <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <div class="flex items-center gap-3">
          <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-600 text-white shadow-sm">
            <Cookie class="h-5 w-5" />
          </div>
          <h1 class="text-xl font-bold tracking-tight">{{ appName }} <span class="font-normal text-emerald-200">Studio</span></h1>
        </div>

        <div class="site-actions flex min-w-0 max-w-full flex-wrap items-center gap-2">
          <a href="#agent-quickstart" class="rounded-lg px-2.5 py-1.5 text-xs font-semibold text-emerald-100 underline underline-offset-4 hover:text-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
            Agent Quickstart
          </a>
          <button
            v-if="activeSite.is_demo && !user"
            type="button"
            class="rounded-lg bg-white px-4 py-2 text-sm font-bold text-emerald-950 hover:bg-emerald-50"
            @click="showCreateSite = true"
          >
            Set up my site
          </button>
          <select
            :value="activeSite.public_key"
            aria-label="Active site"
            class="min-w-0 max-w-full rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700"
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
            <span class="hidden sm:inline text-xs font-medium text-emerald-100 px-1">{{ user.name }}</span>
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
      <nav id="workspace-navigation" tabindex="-1" aria-label="Workspace" class="grid grid-cols-2 gap-1 rounded-xl border p-1 sm:grid-cols-4">
        <button
          v-for="panel in panels"
          :key="panel.key"
          type="button"
          class="inline-flex items-center justify-center gap-2 rounded-lg px-3 font-semibold text-slate-700 hover:bg-white"
          :aria-pressed="activeTab === panel.key"
          @click="activeTab = panel.key"
        >
          <component :is="panel.icon" v-if="panel.icon" class="h-4 w-4" />{{ panel.label }}
        </button>
      </nav>

      <section v-if="!activeSite.is_demo" aria-label="Install status" class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-2">
          <h2 class="font-semibold text-slate-900">Install status</h2>
          <span
            class="rounded-full px-2 py-1 font-medium"
            :class="verification.install_ping_at ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700'"
          >
            {{ verification.install_ping_at ? 'Ping received' : 'Waiting for first ping' }}
          </span>
          <span>{{ verification.install_check_status ? checkStatusLabel[verification.install_check_status] : 'Snippet unchecked' }}</span>
          <button
            v-if="canEditActive"
            type="button"
            class="ml-auto rounded-md border border-slate-300 bg-white px-2.5 py-1 font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-50"
            :disabled="verifying"
            @click="verifyInstall"
          >
            {{ verifying ? 'Verifying…' : 'Verify now' }}
          </button>
        </div>
        <details class="mt-2">
          <summary>Verification details</summary>
          <p>Most recent ping: {{ formatInstallTime(verification.install_ping_at) }}</p>
          <p>Last check: {{ formatInstallTime(verification.install_check_at) }}</p>
          <p v-if="verification.install_check_detail" class="break-words">{{ verification.install_check_detail }}</p>
        </details>
      </section>
      <div
        v-if="flashStatus"
        role="status"
        class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800"
      >
        <ShieldCheck class="h-4 w-4 shrink-0" />
        <span>{{ flashStatus }}</span>
      </div>

      <div class="grid gap-6 lg:grid-cols-12 items-start">
        <div class="min-w-0 space-y-4" :class="activeTab === 'configure' ? 'lg:col-span-7' : 'lg:col-span-12'">
          <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="panel-heading">
              <h2>{{ panels.find(panel => panel.key === activeTab)?.title }}</h2>
              <button v-if="activeTab === 'configure'" type="button" @click="openPreview">{{ activeSite.is_demo ? 'Try banner demo' : 'Preview draft' }}</button>
            </div>
            <ConfigEditorPanel
              @focusin="rememberField"
              v-if="activeTab === 'configure'"
              :form="form"
              :can-edit="canEditActive"
              :saving="saving"
              :is-authenticated="Boolean(user)"
              :errors="errors"
              @save="saveConfig"
              @import-config="importConfig"
              @reset="resetForm"
              @add-category="addCategory"
              @remove-category="removeCategory"
            />
            <AnalyticsPanel
              v-else-if="activeTab === 'analytics'"
              :analytics="analytics"
              :retention="retention"
              :site-id="activeSite.id"
            />
            <SnapshotsPanel v-else-if="activeTab === 'snapshots'" :site-id="activeSite.id" :snapshots="snapshots" />
            <div v-else class="space-y-4">
              <details v-if="dismissedSite !== activeSite.id" class="workspace-disclosure"><summary>Installation checklist</summary>
                <GettingStartedPanel
                  :is-authenticated="Boolean(user)"
                  :is-demo-site="activeSite.is_demo"
                  :site-name="activeSite.name"
                  :domain="activeSite.domain"
                  :install="install"
                  :next-steps="nextSteps"
                  @dismiss="dismissedSite = activeSite.id"
                  :api-docs-url="apiDocsUrl"
                  @open-register="openAuth('register')"
                  @open-create-site="showCreateSite = true"
                />
              </details>
              <details class="workspace-disclosure"><summary>Embed and self-host instructions</summary>
                <DeployModelPanel :site="form" :install="install" />
              </details>
              <details v-if="user" class="workspace-disclosure"><summary>Diagnostics</summary>
                <section aria-labelledby="accessibility-audit-heading" class="space-y-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="accessibility-audit-heading" class="font-semibold text-slate-900">Accessibility audit</h2>
                    <button
                      type="button"
                      class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-50"
                      :disabled="runningAudit"
                      @click="runAccessibilityAudit"
                    >
                      {{ runningAudit ? 'Running…' : 'Audit saved banner' }}
                    </button>
                  </div>
                  <p v-if="auditError" role="alert" class="text-rose-800">Could not load the accessibility audit. Try again.</p>
                  <div v-if="auditReport" class="space-y-2">
                    <p role="status" class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" :class="reportStatus[overallAuditStatus].classes">
                      Overall: {{ reportStatus[overallAuditStatus].label }}
                    </p>
                    <ul class="divide-y divide-slate-200">
                      <li v-for="check in auditReport.checks" :key="check.key" class="space-y-1 py-2">
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="font-medium text-slate-900">{{ check.label }}</span>
                          <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium" :class="reportStatus[check.status].classes">
                            <component :is="reportStatus[check.status].icon" class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ reportStatus[check.status].label }}
                          </span>
                        </div>
                        <p class="break-words">{{ check.detail }}</p>
                        <p v-if="check.fix" class="break-words"><span class="font-medium">Fix</span> {{ check.fix }}</p>
                      </li>
                    </ul>
                  </div>
                </section>

                <section aria-labelledby="copy-linter-heading" class="space-y-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="copy-linter-heading" class="font-semibold text-slate-900">Consent copy clarity linter</h2>
                    <button
                      type="button"
                      class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-50"
                      :disabled="runningCopyLinter"
                      @click="runCopyLinter"
                    >
                      {{ runningCopyLinter ? 'Running…' : 'Run linter' }}
                    </button>
                  </div>
                  <p>Check your saved banner for unclear wording and labels visitors may find hard to understand.</p>
                  <p v-if="copyLinterError" role="alert" class="text-rose-800">Could not load the consent copy linter. Try again.</p>
                  <div v-if="copyLinterReport" class="space-y-2">
                    <p role="status" class="inline-flex rounded-full px-2 py-0.5 text-xs font-semibold" :class="reportStatus[copyLinterReport.ok ? 'pass' : 'fail'].classes">
                      Overall: {{ copyLinterReport.ok ? 'OK' : 'Needs attention' }}
                    </p>
                    <ul class="divide-y divide-slate-200">
                      <li v-for="check in copyLinterReport.checks" :key="check.key" class="space-y-1 py-2">
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="font-medium text-slate-900">{{ check.label }}</span>
                          <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium" :class="reportStatus[check.status].classes">
                            <component :is="reportStatus[check.status].icon" class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ reportStatus[check.status].label }}
                          </span>
                        </div>
                        <p class="break-words">{{ check.detail }}</p>
                        <p v-if="check.fix" class="break-words"><span class="font-medium">Fix</span> {{ check.fix }}</p>
                      </li>
                    </ul>
                  </div>
                </section>

                <section aria-labelledby="doctor-heading" class="space-y-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
                  <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="doctor-heading" class="font-semibold text-slate-900">Self-host doctor</h2>
                    <button
                      type="button"
                      class="rounded-md border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-slate-800 hover:bg-slate-100 disabled:opacity-50"
                      :disabled="runningDoctor"
                      @click="runDoctor"
                    >
                      {{ runningDoctor ? 'Running…' : 'Run doctor' }}
                    </button>
                  </div>
                  <p v-if="doctorError" role="alert" class="text-rose-800">Could not load the doctor report. Try again.</p>
                  <div v-if="doctorReport" class="space-y-2">
                    <p role="status" class="font-semibold" :class="doctorReport.ok ? 'text-emerald-800' : 'text-rose-800'">
                      {{ doctorReport.ok ? 'Overall: Pass' : 'Overall: Fail' }}
                    </p>
                    <ul class="divide-y divide-slate-200">
                      <li v-for="check in doctorReport.checks" :key="check.key" class="space-y-1 py-2">
                        <div class="flex flex-wrap items-center gap-2">
                          <span class="font-medium text-slate-900">{{ check.label }}</span>
                          <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium" :class="reportStatus[check.status].classes">
                            <component :is="reportStatus[check.status].icon" class="h-3.5 w-3.5" aria-hidden="true" />
                            {{ reportStatus[check.status].label }}
                          </span>
                        </div>
                        <p class="break-words">{{ check.detail }}</p>
                      </li>
                    </ul>
                  </div>
                </section>

              </details>
            </div>
          </div>
        </div>

        <div v-if="activeTab === 'configure'" class="hidden min-w-0 lg:block lg:col-span-5 lg:sticky lg:top-20">
          <BannerPreview
            :config="form"
            :runtime="previewRuntime"
            :recording="recording"
            :last-recorded-message="lastRecordedMessage"
            @simulate-consent="handleSimulateConsent"
          />
        </div>
      </div>
      <AgentQuickstart :api-docs-url="apiDocsUrl" />
    </main>

    <dialog class="draft-preview" ref="previewDialog" aria-label="Draft preview" @close="returnToEditor">
      <button autofocus type="button" class="mb-3" @click="previewDialog?.close()">Close preview</button>
      <BannerPreview
        :config="form"
        :runtime="previewRuntime"
        close-on-escape
        @close-preview="previewDialog?.close()"
        :recording="recording"
        :last-recorded-message="lastRecordedMessage"
        @simulate-consent="handleSimulateConsent"
      />
    </dialog>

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
