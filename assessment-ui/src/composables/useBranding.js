import { ref } from 'vue'
import api from '@/plugins/axios'

// Module-level singleton — shared across all component instances
const branding = ref({ name: '', logo_url: null })
let loaded = false

export function useBranding() {
  async function fetchBranding() {
    try {
      const res = await api.get('/branding')
      branding.value = res.data
      loaded = true
    } catch { /* leave defaults */ }
  }

  function setBranding(data) {
    branding.value = { ...branding.value, ...data }
  }

  // Only fetch once per session
  if (!loaded) fetchBranding()

  return { branding, fetchBranding, setBranding }
}
