import { ref, watch, onMounted, onUnmounted } from 'vue'
import { useOfficesStore } from '@/stores/offices'

const ACTIVE_STATUSES = new Set(['open', 'in_progress', 'submitted'])

function resolveOfficeId(getOfficeId) {
  if (typeof getOfficeId === 'function') return getOfficeId() ?? null
  return getOfficeId?.value ?? null
}

export function useARTACountdown(getArtaMetric, getOfficeId, getStatus) {
  const remaining = ref(0)
  const offices = useOfficesStore()
  let timer = null

  watch(getArtaMetric, (metric) => {
    if (metric?.remaining_time != null) {
      remaining.value = metric.remaining_time
    }
  }, { immediate: true })

  function tick() {
    if (remaining.value <= 0) return
    if (getStatus) {
      const status = typeof getStatus === 'function' ? getStatus() : (getStatus?.value ?? getStatus)
      if (!ACTIVE_STATUSES.has(status)) return
    }
    const officeId = resolveOfficeId(getOfficeId)
    if (!officeId) { remaining.value = Math.max(0, remaining.value - 1 / 3600); return }
    const office = offices.items.find(o => o.id === officeId)
    const schedule = (office?.schedules && Array.isArray(office.schedules) && office.schedules.length > 0) ? office.schedules : null
    if (!schedule) { remaining.value = Math.max(0, remaining.value - 1 / 3600); return }
    const now = new Date()
    const ph = new Date(now.toLocaleString('en-US', { timeZone: 'Asia/Manila' }))
    const day = ph.getDay()
    const minutes = ph.getHours() * 60 + ph.getMinutes()
    const daySch = schedule.find(s => s.day_of_week === day)
    if (!daySch || daySch.is_closed) return
    const open = parseTime(daySch.open_time)
    const close = parseTime(daySch.close_time)
    if (minutes >= open && minutes < close) {
      remaining.value = Math.max(0, remaining.value - 1 / 3600)
    }
  }

  onMounted(async () => {
    const officeId = resolveOfficeId(getOfficeId)
    if (officeId && !offices.items.find(o => o.id === officeId)) {
      try { await offices.fetchOffice(officeId) } catch {}
    }
    timer = setInterval(tick, 1000)
  })

  onUnmounted(() => clearInterval(timer))

  return { remaining }
}

export function formatHours(hours) {
  if (hours == null || hours <= 0) return '0h'
  const h = Math.floor(hours)
  const m = Math.round((hours - h) * 60)
  if (m === 0) return `${h}h`
  if (h === 0) return `${m}m`
  return `${h}h ${m}m`
}

export function parseTime(str) {
  if (!str) return 0
  const parts = str.split(':')
  return Number(parts[0]) * 60 + Number(parts[1] || 0)
}
