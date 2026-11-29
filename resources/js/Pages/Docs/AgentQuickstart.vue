<script setup lang="ts">
import AgentQuickstart from '../../Components/AgentQuickstart.vue'
import DocsLayout from '../../Components/DocsLayout.vue'
</script>

<template>
  <DocsLayout title="Agent Quickstart">
    <p class="text-sm text-slate-600">
      Register a workspace, install the banner, and verify that cookie preferences work.
      See the <a href="/docs/api" class="font-semibold text-emerald-800 underline">API Reference</a> for the full contract.
    </p>
    <AgentQuickstart />
  </DocsLayout>
</template>
