export interface CookieCategory {
  key: string
  name: string
  description: string
  required: boolean
  enabled_by_default: boolean
  cookies: string[]
}

export interface CookieSiteData {
  id: number
  public_key: string
  name: string
  domain: string
  compliance_mode: 'opt_in' | 'opt_out' | 'notice_only'
  position: 'bottom_left' | 'bottom_right' | 'bottom_bar' | 'center_modal'
  theme: 'light' | 'dark' | 'slate' | 'emerald'
  accent_color: string
  heading: string
  message: string
  accept_all_label: string
  reject_all_label: string
  customize_label: string
  save_preferences_label: string
  privacy_policy_url: string | null
  show_reject_all: boolean
  show_close_button: boolean
  respect_dnt: boolean
  respect_gpc: boolean
  auto_block_scripts: boolean
  consent_expiry_days: number
  categories: CookieCategory[]
  is_demo: boolean
  consent_version: number
}

export interface SiteSummaryItem {
  id: number
  public_key: string
  name: string
  domain: string
  compliance_mode: string
  is_demo: boolean
}

export interface ConsentAnalyticsData {
  total_events: number
  accept_rate: number
  reject_rate: number
  custom_rate: number
  actions: Record<string, number>
  devices: Record<string, number>
  categories: Array<{
    key: string
    name: string
    required: boolean
    accepted: number
    rate: number
  }>
  daily: Array<{
    date: string
    label: string
    accept_all: number
    reject_all: number
    custom: number
    other: number
    total: number
  }>
  recent: Array<{
    id: number
    action: string
    accepted_categories: string[]
    compliance_mode: string
    device_type: string
    country_code: string
    page_path: string
    created_at: string | null
  }>
}
