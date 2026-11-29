<script setup lang="ts">
import type { CookieSiteData } from '../types/cookiebanner'

const props = defineProps<{
  form: CookieSiteData
  canEdit: boolean
  saving: boolean
  isAuthenticated: boolean
  errors: Record<string, string>
}>()

const emit = defineEmits<{
  (e: 'save'): void
  (e: 'reset'): void
  (e: 'addCategory'): void
  (e: 'removeCategory', idx: number): void
}>()
</script>

<template>
  <form class="space-y-6" @submit.prevent="emit('save')">
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Site Name</label>
        <input
          v-model="form.name"
          type="text"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
          required
        />
        <p v-if="errors.name" class="mt-1 text-xs text-rose-600">{{ errors.name }}</p>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Domain</label>
        <input
          v-model="form.domain"
          type="text"
          placeholder="example.com"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
          required
        />
        <p v-if="errors.domain" class="mt-1 text-xs text-rose-600">{{ errors.domain }}</p>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-4">
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Compliance Mode</label>
        <select
          v-model="form.compliance_mode"
          class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
        >
          <option value="opt_in">Opt-in (GDPR / ePrivacy)</option>
          <option value="opt_out">Opt-out (CCPA / CPRA)</option>
          <option value="notice_only">Notice Only</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Position</label>
        <select
          v-model="form.position"
          class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
        >
          <option value="bottom_left">Bottom Left Card</option>
          <option value="bottom_right">Bottom Right Card</option>
          <option value="bottom_bar">Bottom Bar</option>
          <option value="center_modal">Center Modal</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Theme</label>
        <select
          v-model="form.theme"
          class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
        >
          <option value="light">Light</option>
          <option value="dark">Dark</option>
          <option value="slate">Slate</option>
          <option value="emerald">Emerald</option>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Accent Color</label>
        <div class="flex items-center gap-2">
          <input
            v-model="form.accent_color"
            type="color"
            class="h-9 w-11 rounded border border-slate-300 p-0.5 cursor-pointer"
          />
          <input
            v-model="form.accent_color"
            type="text"
            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono"
          />
        </div>
      </div>
    </div>

    <div class="space-y-3">
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Banner Heading</label>
        <input
          v-model="form.heading"
          type="text"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        />
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Banner Message</label>
        <textarea
          v-model="form.message"
          rows="2"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        />
      </div>
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Accept Label</label>
          <input v-model="form.accept_all_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Reject Label</label>
          <input v-model="form.reject_all_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Customize Label</label>
          <input v-model="form.customize_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label class="block text-xs font-medium text-slate-700 mb-1">Save Label</label>
          <input v-model="form.save_preferences_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Privacy Policy URL</label>
        <input
          v-model="form.privacy_policy_url"
          type="url"
          placeholder="https://example.com/privacy"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        />
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Consent Expiry (days)</label>
        <input
          v-model.number="form.consent_expiry_days"
          type="number"
          min="1"
          max="730"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        />
      </div>
    </div>

    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3 rounded-xl bg-slate-50 border border-slate-200 p-4">
      <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="form.show_reject_all" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
        Show Reject All button
      </label>
      <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="form.show_close_button" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
        Show Close (dismiss) button
      </label>
      <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="form.respect_gpc" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
        Respect Global Privacy Control (GPC)
      </label>
      <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="form.respect_dnt" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
        Respect Do Not Track (DNT)
      </label>
      <label class="flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer">
        <input v-model="form.auto_block_scripts" type="checkbox" class="rounded border-slate-300 text-emerald-600" />
        Auto-block tagged scripts until consent
      </label>
    </div>

    <div>
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-sm font-semibold text-slate-900">Cookie Categories</h3>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
          @click="emit('addCategory')"
        >
          + Add Category
        </button>
      </div>
      <div class="space-y-3">
        <div
          v-for="(cat, idx) in form.categories"
          :key="cat.key + '-' + idx"
          class="rounded-xl border border-slate-200 bg-white p-3 space-y-2"
        >
          <div class="grid gap-2 sm:grid-cols-3">
            <input
              v-model="cat.name"
              type="text"
              placeholder="Category name"
              class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium"
            />
            <input
              v-model="cat.key"
              type="text"
              :disabled="cat.required"
              placeholder="key_slug"
              class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono disabled:bg-slate-100"
            />
            <div class="flex items-center justify-end gap-3 text-xs">
              <label class="flex items-center gap-1.5 text-slate-600">
                <input v-model="cat.enabled_by_default" type="checkbox" :disabled="cat.required" />
                Default on
              </label>
              <button
                v-if="!cat.required"
                type="button"
                class="text-rose-600 hover:underline"
                @click="emit('removeCategory', idx)"
              >
                Remove
              </button>
              <span v-else class="rounded bg-slate-100 px-2 py-0.5 text-[11px] text-slate-600">Required</span>
            </div>
          </div>
          <input
            v-model="cat.description"
            type="text"
            placeholder="Describe what cookies in this category do"
            class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-700"
          />
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
      <p class="text-xs text-slate-500">
        <template v-if="form.is_demo">
          Editing the live demo sandbox. Saving creates your own hosted site copy.
        </template>
        <template v-else-if="!isAuthenticated">
          Sign in to save changes to your hosted workspace.
        </template>
        <template v-else>
          Changes publish immediately to your embed script and JSON config.
        </template>
      </p>
      <div class="flex items-center gap-2">
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
          @click="emit('reset')"
        >
          Reset
        </button>
        <button
          type="submit"
          :disabled="saving"
          class="rounded-lg bg-emerald-600 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-700 disabled:opacity-50"
        >
          {{ saving ? 'Saving...' : form.is_demo ? 'Save as My Site' : 'Save Configuration' }}
        </button>
      </div>
    </div>
  </form>
</template>
