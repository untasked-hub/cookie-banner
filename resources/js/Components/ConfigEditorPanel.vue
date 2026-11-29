<script setup lang="ts">
import { ref } from 'vue'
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
  (e: 'importConfig', file: File): void
  (e: 'reset'): void
  (e: 'addCategory'): void
  (e: 'removeCategory', idx: number): void
}>()
const importFile = ref<HTMLInputElement | null>(null)

function selectImportFile(event: Event) {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  input.value = ''
  if (file) emit('importConfig', file)
}

function updateRetention(event: Event) {
  const input = event.target as HTMLInputElement
  props.form.consent_log_retention_days = input.value === '' ? null : input.valueAsNumber
}
</script>

<template>
  <form class="space-y-6" @submit.prevent="emit('save')">
    <ul v-if="Object.keys(errors).length" role="alert" class="list-disc space-y-1 rounded-lg bg-rose-50 px-7 py-3 text-sm text-rose-800">
      <li v-for="(error, field) in errors" :key="field">{{ error }}</li>
    </ul>
    <div>
      <label for="config-heading" class="block text-xs font-medium text-slate-700 mb-1">Banner Heading</label>
      <input
        id="config-heading" v-model="form.heading"
        type="text"
        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        required
      />
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="config-name" class="block text-xs font-medium text-slate-700 mb-1">Site Name</label>
        <input
          id="config-name" v-model="form.name"
          type="text"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
          required
        />
      </div>
      <div>
        <label for="config-domain" class="block text-xs font-medium text-slate-700 mb-1">Domain</label>
        <input
          id="config-domain" v-model="form.domain"
          type="text"
          placeholder="example.com"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-emerald-500 focus:outline-none"
          required
        />
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
      <div>
        <label for="config-position" class="block text-xs font-medium text-slate-700 mb-1">Position</label>
        <select
          id="config-position" v-model="form.position"
          class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
        >
          <option value="bottom_left">Bottom Left Card</option>
          <option value="bottom_right">Bottom Right Card</option>
          <option value="bottom_bar">Bottom Bar</option>
          <option value="center_modal">Center Modal</option>
        </select>
      </div>
      <div>
        <label for="config-theme" class="block text-xs font-medium text-slate-700 mb-1">Theme</label>
        <select
          id="config-theme" v-model="form.theme"
          class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
        >
          <option value="light">Light</option>
          <option value="dark">Dark</option>
          <option value="slate">Slate</option>
          <option value="emerald">Emerald</option>
        </select>
      </div>
      <div>
        <label for="config-accent_color" class="block text-xs font-medium text-slate-700 mb-1">Accent Color</label>
        <div class="flex items-center gap-2">
          <input
            v-model="form.accent_color"
            type="color" aria-label="Pick accent color"
            class="h-9 w-11 rounded border border-slate-300 p-0.5 cursor-pointer"
          />
          <input
            id="config-accent_color" v-model="form.accent_color"
            type="text"
            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-xs font-mono"
          />
        </div>
      </div>
    </div>

    <div class="space-y-3">
      <div>
        <label for="config-message" class="block text-xs font-medium text-slate-700 mb-1">Banner Message</label>
        <textarea
          id="config-message" v-model="form.message"
          rows="2"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          required
        />
      </div>
      <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div>
          <label for="config-accept_all_label" class="block text-xs font-medium text-slate-700 mb-1">Accept Label</label>
          <input id="config-accept_all_label" v-model="form.accept_all_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label for="config-reject_all_label" class="block text-xs font-medium text-slate-700 mb-1">Reject Label</label>
          <input id="config-reject_all_label" v-model="form.reject_all_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label for="config-customize_label" class="block text-xs font-medium text-slate-700 mb-1">Customize Label</label>
          <input id="config-customize_label" v-model="form.customize_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
        <div>
          <label for="config-save_preferences_label" class="block text-xs font-medium text-slate-700 mb-1">Save Label</label>
          <input id="config-save_preferences_label" v-model="form.save_preferences_label" type="text" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-sm" />
        </div>
      </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2">
      <div>
        <label for="config-privacy_policy_url" class="block text-xs font-medium text-slate-700 mb-1">Privacy Policy URL</label>
        <input
          id="config-privacy_policy_url" v-model="form.privacy_policy_url"
          type="url"
          placeholder="https://example.com/privacy"
          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
        />
      </div>
    </div>

    <details class="workspace-disclosure">
      <summary>Advanced settings</summary>
      <div class="mt-3 space-y-3">
        <div>
          <label for="config-compliance_mode" class="block text-xs font-medium text-slate-700 mb-1">Compliance Mode</label>
          <select
            id="config-compliance_mode" v-model="form.compliance_mode"
            class="w-full rounded-lg border border-slate-300 px-2.5 py-2 text-sm bg-white"
          >
            <option value="opt_in">Opt-in (GDPR / ePrivacy)</option>
            <option value="opt_out">Opt-out (CCPA / CPRA)</option>
            <option value="notice_only">Notice Only</option>
          </select>
        </div>
        <div>
          <label for="config-consent_expiry_days" class="block text-xs font-medium text-slate-700 mb-1">Consent Expiry (days)</label>
          <input
            id="config-consent_expiry_days" v-model.number="form.consent_expiry_days"
            type="number"
            min="1"
            max="730"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
          />
        </div>

        <div>
          <label for="config-consent_log_retention_days" class="block text-xs font-medium text-slate-700 mb-1">Consent log retention (days)</label>
          <input
            id="config-consent_log_retention_days"
            :value="form.consent_log_retention_days"
            type="number"
            min="1"
            max="3650"
            placeholder="Keep forever"
            aria-describedby="consent-log-retention-help"
            class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            @input="updateRetention"
          />
          <p id="consent-log-retention-help" class="mt-1 text-xs text-slate-500">
            Leave blank to keep forever. How long to keep consent records. Applies to consent events only; banner snapshots linked to kept events are retained.
          </p>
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
      </div>
    </details>

    <div>
      <div class="flex items-center justify-between mb-2">
        <h3 class="text-sm font-semibold text-slate-900">Cookie Categories</h3>
        <button
          type="button"
          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
          :disabled="form.categories.length >= 10"
          @click="emit('addCategory')"
        >
          + Add Category
        </button>
      </div>
      <div class="space-y-3">
        <div
          v-for="(cat, idx) in form.categories"
          :key="idx"
          class="rounded-xl border border-slate-200 bg-white p-3 space-y-2"
        >
          <div class="grid gap-2 sm:grid-cols-3">
            <input
              v-model="cat.name" aria-label="Category name"
              type="text"
              placeholder="Category name"
              class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium"
            />
            <input
              v-model="cat.key" aria-label="Category key"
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
            v-model="cat.description" aria-label="Category description"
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
        <template v-else-if="!canEdit && !isAuthenticated">
          Sign in to save changes to your hosted workspace.
        </template>
        <template v-else>
          Changes publish immediately to your embed script and JSON config.
        </template>
      </p>
      <div class="flex flex-wrap items-center gap-2">
        <template v-if="canEdit && isAuthenticated">
          <a
            :href="`/sites/${form.id}/export-config`"
            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50"
          >
            Export JSON
          </a>
          <input ref="importFile" type="file" accept=".json,application/json" hidden @change="selectImportFile" />
          <button
            type="button"
            :disabled="saving"
            class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50 disabled:opacity-50"
            @click="importFile?.click()"
          >
            Import JSON
          </button>
        </template>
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
