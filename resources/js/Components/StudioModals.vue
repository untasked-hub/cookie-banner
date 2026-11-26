<script setup lang="ts">
import { ref, watch } from 'vue'
import { useForm } from '@inertiajs/vue3'
import { Globe, X } from 'lucide-vue-next'

const props = defineProps<{
  showAuth: boolean
  authMode: 'login' | 'register'
  showCreateSite: boolean
  suggestedDomain?: string
}>()

const emit = defineEmits<{
  (e: 'closeAuth'): void
  (e: 'switchAuthMode', mode: 'login' | 'register'): void
  (e: 'closeCreateSite'): void
}>()

const authDialog = ref<HTMLDialogElement>()
const siteDialog = ref<HTMLDialogElement>()

watch(() => props.showAuth, (open) => {
  if (open) authDialog.value?.showModal()
  else authDialog.value?.close()
}, { flush: 'post' })

watch(() => props.showCreateSite, (open) => {
  if (open) siteDialog.value?.showModal()
  else siteDialog.value?.close()
}, { flush: 'post' })

watch(() => props.authMode, () => authForm.clearErrors())

const authForm = useForm({
  name: '',
  email: '',
  password: '',
  domain: '',
})

const siteForm = useForm({
  domain: '',
  name: '',
  compliance_mode: 'opt_in' as 'opt_in' | 'opt_out' | 'notice_only',
})

// Pre-fill the site the visitor was exploring so "Add my site" is one click.
watch(
  () => props.showCreateSite,
  (open) => {
    if (open && siteForm.domain === '' && props.suggestedDomain) {
      siteForm.domain = props.suggestedDomain
    }
  }
)

const submitAuth = () => {
  const url = props.authMode === 'register' ? '/auth/register' : '/auth/login'
  authForm.post(url, {
    preserveScroll: true,
    onSuccess: () => {
      authForm.reset()
      emit('closeAuth')
    },
  })
}

const submitCreateSite = () => {
  siteForm.post('/sites', {
    preserveScroll: true,
    onSuccess: () => {
      siteForm.reset()
      emit('closeCreateSite')
    },
  })
}
</script>

<template>
  <dialog
    ref="authDialog"
    aria-labelledby="auth-modal-title"
    class="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl backdrop:bg-slate-900/50"
    @cancel.prevent="emit('closeAuth')"
  >
    <div>
      <div class="mb-1 flex items-start justify-between">
        <h2 id="auth-modal-title" class="text-lg font-bold text-slate-900">
          {{ authMode === 'register' ? 'Create your workspace' : 'Sign in to CookieBanner' }}
        </h2>
        <button type="button" aria-label="Close dialog" class="text-slate-400 hover:text-slate-700" @click="emit('closeAuth')">
          <X class="h-5 w-5" />
        </button>
      </div>
      <p class="mb-4 text-xs text-slate-500">
        <template v-if="authMode === 'register'">
          Email and password is all we need. Add your domain now and the embed tag is ready immediately.
        </template>
        <template v-else>Welcome back — your sites and consent analytics are waiting.</template>
      </p>

      <form class="space-y-4" @submit.prevent="submitAuth">
        <div>
          <label for="auth-email" class="mb-1 block text-xs font-medium text-slate-700">Email <span class="text-rose-500">*</span>
          </label>
          <input
            id="auth-email"
            autofocus
            v-model="authForm.email"
            type="email"
            required
            autocomplete="email"
            placeholder="you@example.com"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <p v-if="authForm.errors.email" role="alert" class="mt-1 text-xs text-rose-600">{{ authForm.errors.email }}</p>
        </div>

        <div>
          <label for="auth-password" class="mb-1 block text-xs font-medium text-slate-700">Password <span class="text-rose-500">*</span>
          </label>
          <input
            id="auth-password"
            v-model="authForm.password"
            type="password"
            required
            :minlength="authMode === 'register' ? 8 : undefined"
            :autocomplete="authMode === 'register' ? 'new-password' : 'current-password'"
            placeholder="At least 8 characters"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
          <p v-if="authForm.errors.password" role="alert" class="mt-1 text-xs text-rose-600">{{ authForm.errors.password }}</p>
        </div>

        <template v-if="authMode === 'register'">
          <div>
            <label for="auth-domain" class="mb-1 block text-xs font-medium text-slate-700">Site you are building <span class="font-normal text-slate-400">(optional)</span>
            </label>
            <div class="relative">
              <Globe class="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-slate-400" />
              <input
                id="auth-domain"
                v-model="authForm.domain"
                type="text"
                placeholder="docs.acme.io"
                class="w-full rounded-lg border border-slate-300 py-2 pl-8 pr-3 text-sm"
              />
            </div>
            <p class="mt-1 text-[11px] text-slate-500">
              We create a ready banner with sensible GDPR defaults for it. Leave blank to add sites later.
            </p>
            <p v-if="authForm.errors.domain" role="alert" class="mt-1 text-xs text-rose-600">{{ authForm.errors.domain }}</p>
          </div>

          <div>
            <label for="auth-name" class="mb-1 block text-xs font-medium text-slate-700">Display name <span class="font-normal text-slate-400">(optional)</span>
            </label>
            <input
              id="auth-name"
              v-model="authForm.name"
              type="text"
              placeholder="Acme Docs"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="authForm.errors.name" role="alert" class="mt-1 text-xs text-rose-600">{{ authForm.errors.name }}</p>
          </div>
        </template>

        <button
          type="submit"
          :disabled="authForm.processing"
          class="w-full rounded-lg bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
        >
          {{ authForm.processing ? 'Please wait…' : authMode === 'register' ? 'Create workspace & banner' : 'Sign in' }}
        </button>
      </form>

      <div class="mt-4 text-center text-xs text-slate-600">
        <template v-if="authMode === 'register'">
          Already have an account?
          <button type="button" class="font-semibold text-emerald-700 hover:underline" @click="emit('switchAuthMode', 'login')">
            Sign in
          </button>
        </template>
        <template v-else>
          New here?
          <button type="button" class="font-semibold text-emerald-700 hover:underline" @click="emit('switchAuthMode', 'register')">
            Create a free workspace
          </button>
        </template>
      </div>

      <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-[11px] leading-relaxed text-slate-500">
        Automating this? Skip the browser entirely with the
        <a href="/api/v1" target="_blank" rel="noreferrer" class="font-semibold text-emerald-700 hover:underline">JSON API</a>
        — <code class="font-mono">POST /api/v1/register</code> with an email and a domain returns a token and a finished script tag.
      </p>
    </div>
  </dialog>

  <dialog
    ref="siteDialog"
    aria-labelledby="create-site-title"
    class="m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-md overflow-y-auto rounded-2xl border border-slate-200 bg-white p-6 shadow-2xl backdrop:bg-slate-900/50"
    @cancel.prevent="emit('closeCreateSite')"
  >
    <div>
      <div class="mb-1 flex items-start justify-between">
        <h2 id="create-site-title" class="text-lg font-bold text-slate-900">Add a site</h2>
        <button type="button" aria-label="Close dialog" class="text-slate-400 hover:text-slate-700" @click="emit('closeCreateSite')">
          <X class="h-5 w-5" />
        </button>
      </div>
      <p class="mb-4 text-xs text-slate-500">
        Only the domain is required. We name the site, write the banner copy and set GDPR-safe category defaults.
      </p>

      <form class="space-y-4" @submit.prevent="submitCreateSite">
        <div>
          <label for="create-site-domain" class="mb-1 block text-xs font-medium text-slate-700">Domain <span class="text-rose-500">*</span>
          </label>
          <div class="relative">
            <Globe class="pointer-events-none absolute left-2.5 top-2.5 h-4 w-4 text-slate-400" />
            <input
              id="create-site-domain"
              v-model="siteForm.domain"
              type="text"
              required
              autofocus
              placeholder="app.example.com"
              class="w-full rounded-lg border border-slate-300 py-2 pl-8 pr-3 text-sm"
            />
          </div>
          <p class="mt-1 text-[11px] text-slate-500">Paste a full URL if you like — we keep only the host.</p>
          <p v-if="siteForm.errors.domain" role="alert" class="mt-1 text-xs text-rose-600">{{ siteForm.errors.domain }}</p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2">
          <div>
            <label for="create-site-name" class="mb-1 block text-xs font-medium text-slate-700">
              Site name <span class="font-normal text-slate-400">(optional)</span>
            </label>
            <input
              id="create-site-name"
              v-model="siteForm.name"
              type="text"
              placeholder="Derived from domain"
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="siteForm.errors.name" role="alert" class="mt-1 text-xs text-rose-600">{{ siteForm.errors.name }}</p>
          </div>
          <div>
            <label for="create-site-mode" class="mb-1 block text-xs font-medium text-slate-700">Compliance</label>
            <select
              id="create-site-mode"
              v-model="siteForm.compliance_mode"
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
            >
              <option value="opt_in">Opt-in (GDPR)</option>
              <option value="opt_out">Opt-out (CCPA)</option>
              <option value="notice_only">Notice only</option>
            </select>
          </div>
        </div>

        <button
          type="submit"
          :disabled="siteForm.processing"
          class="w-full rounded-lg bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
        >
          {{ siteForm.processing ? 'Creating…' : 'Create banner & get script tag' }}
        </button>
      </form>
    </div>
  </dialog>
</template>
