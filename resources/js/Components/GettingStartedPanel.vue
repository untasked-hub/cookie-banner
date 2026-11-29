<script setup lang="ts">
import { computed, ref } from 'vue'
import { Check, CheckCircle2, Copy, Globe, Rocket, UserPlus, X } from 'lucide-vue-next'
import type { InstallDetails } from '../types/cookiebanner'

const props = defineProps<{
  isAuthenticated: boolean
  isDemoSite: boolean
  siteName: string
  domain: string
  install: InstallDetails
  nextSteps: string[]
}>()

const emit = defineEmits<{
  (e: 'dismiss'): void
  (e: 'openRegister'): void
  (e: 'openCreateSite'): void
}>()

const copied = ref<string | null>(null)

const siteReady = computed(() => !props.isDemoSite)

const steps = computed(() => [
  {
    key: 'account',
    title: siteReady.value ? 'Save your workspace (optional)' : 'Create your workspace',
    detail: siteReady.value
      ? 'Create an account to keep access to this site across browsers.'
      : 'Enter your email and choose a password.',
    done: props.isAuthenticated,
  },
  {
    key: 'site',
    title: 'Add the site you are building',
    detail: 'Just the domain. We derive the name, copy and category defaults.',
    done: siteReady.value,
  },
  {
    key: 'install',
    title: 'Paste one script tag',
    detail: 'The banner renders on load and records consent choices for you.',
    done: false,
  },
])

const copyError = ref(false)

async function copy(id: string, text: string) {
  copyError.value = false
  try {
    await navigator.clipboard.writeText(text)
    copied.value = id
    setTimeout(() => {
      if (copied.value === id) copied.value = null
    }, 1800)
  } catch {
    copyError.value = true
    copied.value = null
  }
}
</script>

<template>
  <section
    class="rounded-2xl border border-emerald-200 bg-white shadow-sm"
    aria-labelledby="getting-started-heading"
  >
    <div class="flex items-start justify-between gap-3 border-b border-emerald-100 bg-emerald-50/60 px-5 py-3.5">
      <div class="flex items-start gap-2.5">
        <div class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-600 text-white">
          <Rocket class="h-4 w-4" />
        </div>
        <div>
          <h2 id="getting-started-heading" class="text-sm font-bold text-slate-900">
            {{ siteReady ? `Install ${siteName}` : 'Get started in three steps' }}
          </h2>
          <p class="text-xs text-slate-600">
            <template v-if="siteReady">
              Installation checklist for <span class="font-medium text-slate-800">{{ domain }}</span>.
            </template>
            <template v-else>
              From zero to a working consent banner for {{ domain || 'your site' }} — no credit card, no config files.
            </template>
          </p>
        </div>
      </div>
      <button type="button" class="text-slate-400 hover:text-slate-700" title="Dismiss checklist" @click="emit('dismiss')">
        <X class="h-4 w-4" />
      </button>
    </div>

    <div class="grid gap-4 px-5 py-4 lg:grid-cols-3">
      <div
        v-for="(step, index) in steps"
        :key="step.key"
        class="rounded-xl border px-3.5 py-3"
        :class="step.done ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50/60'"
      >
        <div class="flex items-center gap-2">
          <CheckCircle2 v-if="step.done" class="h-4 w-4 shrink-0 text-emerald-600" />
          <span
            v-else
            class="flex h-4 w-4 shrink-0 items-center justify-center rounded-full border border-slate-300 text-[10px] font-bold text-slate-500"
          >
            {{ index + 1 }}
          </span>
          <p class="text-xs font-semibold text-slate-900">{{ step.title }}</p>
        </div>
        <p class="mt-1.5 text-[11px] leading-relaxed text-slate-600">{{ step.detail }}</p>

        <button
          v-if="step.key === 'account' && !step.done"
          type="button"
          class="mt-2.5 inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700"
          @click="emit('openRegister')"
        >
          <UserPlus class="h-3 w-3" /> Create account
        </button>
        <button
          v-else-if="step.key === 'site' && !step.done"
          type="button"
          class="mt-2.5 inline-flex items-center gap-1 rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-slate-800"
          @click="emit('openCreateSite')"
        >
          <Globe class="h-3 w-3" /> Add my site
        </button>
      </div>
    </div>

    <div class="space-y-2 border-t border-slate-100 px-5 py-4">
      <div class="flex items-center justify-between gap-2">
        <p class="text-xs font-semibold text-slate-800">Embed tag — paste inside &lt;head&gt;</p>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50"
          aria-label="Copy embed tag"
          @click="copy('embed', install.script_tag)"
        >
          <Check v-if="copied === 'embed'" class="h-3 w-3 text-emerald-600" />
          <Copy v-else class="h-3 w-3" />
          {{ copied === 'embed' ? 'Copied' : 'Copy' }}
        </button>
      </div>
      <p v-if="copyError" role="alert" class="text-xs text-rose-700">Clipboard unavailable. Select and copy the code manually.</p>
      <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 text-[11px] font-mono text-emerald-300">{{ install.script_tag }}</pre>
      <p class="text-xs text-slate-600">Published banner changes load automatically with this tag.</p>
      <details class="workspace-disclosure">
        <summary>Advanced installation options</summary>
        <p class="my-2 text-xs text-slate-600">{{ install.upgrade_note }}</p>
        <button type="button" class="mb-2 text-xs font-semibold underline" @click="copy('pinned', install.pinned_script_tag)">
          {{ copied === 'pinned' ? 'Copied pinned tag' : 'Copy integrity-pinned tag' }}
        </button>
        <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 text-[11px] font-mono text-emerald-300">{{ install.pinned_script_tag }}</pre>
      </details>

      <div class="flex items-center justify-between gap-2">
        <div>
          <p class="text-xs font-semibold text-slate-800">Preferences link</p>
          <p class="text-xs text-slate-600">Paste anywhere on a page that loads the embed. {{ install.preferences_note }}</p>
        </div>
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2 py-1 text-[11px] font-medium text-slate-700 hover:bg-slate-50"
          aria-label="Copy preferences link"
          @click="copy('preferences', install.preferences_snippet)"
        >
          <Check v-if="copied === 'preferences'" class="h-3 w-3 text-emerald-600" />
          <Copy v-else class="h-3 w-3" />
          {{ copied === 'preferences' ? 'Copied' : 'Copy' }}
        </button>
      </div>
      <pre class="overflow-x-auto rounded-xl bg-slate-950 p-3 text-[11px] font-mono text-emerald-300">{{ install.preferences_snippet }}</pre>



      <p class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-[11px] text-slate-600">
        Automating setup? See the
        <a href="/docs/agent-quickstart" class="font-semibold text-emerald-800 underline">Agent Quickstart</a>
        and <a href="/docs/api" class="font-semibold text-emerald-800 underline">API Reference</a>.
      </p>

      <ul v-if="nextSteps.length" class="mt-1 space-y-1 pl-4 text-[11px] leading-relaxed text-slate-500">
        <li v-for="step in nextSteps" :key="step" class="list-disc">{{ step }}</li>
      </ul>
    </div>
  </section>
</template>
