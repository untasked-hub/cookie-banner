<script setup lang="ts">
import { computed, onMounted, onUnmounted, ref } from 'vue'
import { RotateCcw } from 'lucide-vue-next'
import type { CookieSiteData } from '../types/cookiebanner'

const props = defineProps<{
  config: CookieSiteData
  runtime: string
  closeOnEscape?: boolean
  recording: boolean
  lastRecordedMessage: string | null
}>()

type PreviewAction = 'accept_all' | 'reject_all' | 'custom' | 'dismiss'

const emit = defineEmits<{
  (e: 'close-preview'): void
  (e: 'simulate-consent', action: PreviewAction, accepted: string[]): void
}>()

const frame = ref<HTMLIFrameElement>()
const resetCount = ref(0)

function handlePreviewMessage(event: MessageEvent) {
  if (event.source !== frame.value?.contentWindow) return
  if (event.data?.type === 'cookiebanner-preview-close' && props.closeOnEscape) {
    emit('close-preview')
    return
  }
  if (event.data?.type !== 'cookiebanner-preview-consent') return
  const { action, accepted } = event.data
  if (!['accept_all', 'reject_all', 'custom', 'dismiss'].includes(action) || !Array.isArray(accepted)) return
  emit('simulate-consent', action, accepted)
}

onMounted(() => window.addEventListener('message', handlePreviewMessage))
onUnmounted(() => window.removeEventListener('message', handlePreviewMessage))

const previewDocument = computed(() => {
  const config = props.config
  const runtimeConfig = {
    publicKey: config.public_key,
    consentVersion: config.consent_version,
    consentExpiryDays: config.consent_expiry_days,
    complianceMode: config.compliance_mode,
    position: config.position,
    theme: config.theme,
    accentColor: config.accent_color,
    heading: config.heading,
    message: config.message,
    privacyPolicyUrl: config.privacy_policy_url,
    acceptAllLabel: config.accept_all_label,
    rejectAllLabel: config.reject_all_label,
    customizeLabel: config.customize_label,
    savePreferencesLabel: config.save_preferences_label,
    showRejectAll: config.show_reject_all,
    showCloseButton: config.show_close_button,
    autoBlockScripts: config.auto_block_scripts,
    categories: config.categories,
  }
  const serialized = JSON.stringify(runtimeConfig).replaceAll('<', '\\u003c')

  return `<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta http-equiv="Content-Security-Policy" content="default-src 'none'; script-src 'unsafe-inline'; style-src 'unsafe-inline'">
  <style>
    body { margin: 0; padding: 16px; font: 14px system-ui, sans-serif; color: #334155; background: #f1f5f9; }
    p { margin: 0 0 8px; }
  </style>
</head>
<body>
  <p id="analytics-status" role="status"><strong>Analytics blocked</strong></p>
  <p>Try a consent choice to see when the tagged analytics script runs.</p>
  <script type="text/plain" data-cookie-category="analytics">
    document.querySelector('#analytics-status strong').textContent = 'Analytics loaded';
  <\/script>
  <script>
    window.cookieBannerPreviewConfig = ${serialized};
    if (${Boolean(props.closeOnEscape)}) {
      document.addEventListener('keydown', function (event) {
        if (event.key !== 'Escape') return;
        event.preventDefault();
        event.stopImmediatePropagation();
        parent.postMessage({ type: 'cookiebanner-preview-close' }, '*');
      }, true);
    }
    window.addEventListener('cookiebanner:consent', function (event) {
      parent.postMessage({ type: 'cookiebanner-preview-consent', action: event.detail.action, accepted: event.detail.accepted }, '*');
    });
    ${props.runtime}
  <\/script>
</body>
</html>`
})
</script>

<template>
  <div class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 bg-zinc-50 px-4 py-3">
      <span class="min-w-0 break-all text-sm font-medium text-zinc-700">{{ config.domain || 'example.com' }}</span>
      <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg border border-zinc-200 bg-white px-2.5 py-1 text-xs font-medium text-zinc-700 hover:bg-zinc-100"
        @click="resetCount++"
      >
        <RotateCcw class="h-3.5 w-3.5" />
        Reset banner
      </button>
    </div>
    <iframe
      :key="resetCount"
      ref="frame"
      title="Cookie banner preview"
      sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"
      :srcdoc="previewDocument"
      class="block h-[480px] w-full border-0"
    />
    <p v-if="recording || lastRecordedMessage" class="border-t border-zinc-200 px-4 py-2 text-xs text-zinc-600" aria-live="polite">
      {{ recording ? 'Recording consent…' : lastRecordedMessage }}
    </p>
  </div>
</template>
