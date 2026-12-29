// src/data/visitFormat.js
// Отображение визитов: разбор названия сделки, цвет стадии, даты и «через сколько».
// Только форматирование — данные с сервера не меняются.

/**
 * Название сделки обычно вида «Фамилия Имя Отчество [email] визит 19.12.2026 17:00:00».
 * Делим на имя, email и хвост, чтобы показать имя крупно, а остальное — мелко.
 * Если формат другой — возвращаем название как есть.
 */
export function splitTitle(title = '') {
  const src = String(title || '').trim()
  if (!src) return { name: '—', email: '', tail: '' }
  let name = src
  let tail = ''
  // \b в JS не работает с кириллицей — граница слова задана пробелом/концом строки
  const m = src.match(/^(.*?)\s+(визит(?:\s.*)?)$/i)
  if (m && m[1].trim()) {
    name = m[1].trim()
    tail = m[2].trim()
  }
  let email = ''
  const em = name.match(/\s*([\w.+-]+@[\w-]+\.[\w.-]+)\s*/)
  if (em) {
    email = em[1]
    name = name.replace(em[0], ' ').replace(/\s+/g, ' ').trim()
  }
  return { name: name || src, email, tail }
}

export function initials(name = '') {
  const parts = String(name).replace(/[«»"]/g, '').split(/\s+/).filter(w => /[A-Za-zА-Яа-яЁё]/.test(w))
  return ((parts[0]?.[0] || '') + (parts[1]?.[0] || '')).toUpperCase() || '•'
}

// ── Стадии → тон ────────────────────────────────────────────────────────────
const TONES = {
  success: { color: '#40C94E', bg: 'var(--mint-soft)', fg: 'var(--mint)', icon: 'check_circle' },
  fail:    { color: '#EB5757', bg: 'var(--rose-soft)', fg: 'var(--rose)', icon: 'cancel' },
  today:   { color: '#354052', bg: 'var(--lilac-soft)', fg: 'var(--lilac)', icon: 'today' },
  tomorrow:{ color: '#0386FF', bg: 'var(--sky-soft)', fg: 'var(--sky)', icon: 'event' },
  new:     { color: '#8F8F8F', bg: 'var(--slate-soft)', fg: 'var(--slate)', icon: 'fiber_new' },
  other:   { color: '#FFA203', bg: 'var(--peach-soft)', fg: 'var(--peach)', icon: 'pending' },
}

export function stageKind(stageId = '', stageName = '') {
  const id = String(stageId || '').toUpperCase()
  const name = String(stageName || '').toLowerCase()
  if (id.includes('LOSE') || id.includes('APOLOGY') || name.includes('не состоял') || name.includes('отказ') || name.includes('провал')) return 'fail'
  if (id.includes('WON') || name.includes('состоялся') || name.includes('успеш') || name.includes('выполн')) return 'success'
  if (name.includes('сегодня')) return 'today'
  if (name.includes('завтра')) return 'tomorrow'
  if (id.endsWith('NEW') || name.includes('нов')) return 'new'
  return 'other'
}

export function stageTone(stageId, stageName) {
  return TONES[stageKind(stageId, stageName)]
}

export function isClosedStage(stageId, stageName) {
  const k = stageKind(stageId, stageName)
  return k === 'success' || k === 'fail'
}

// ── Даты ────────────────────────────────────────────────────────────────────
export function toDate(src) {
  if (!src) return null
  const d = new Date(src)
  return isNaN(d) ? null : d
}

export function hasTime(d) {
  return !!d && (d.getHours() !== 0 || d.getMinutes() !== 0)
}

export function fmtTime(src) {
  const d = toDate(src)
  if (!d || !hasTime(d)) return ''
  return d.toLocaleTimeString('ru-RU', { hour: '2-digit', minute: '2-digit' })
}

function sameDay(a, b) {
  return a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate()
}

export function dayLabel(src) {
  const d = toDate(src)
  if (!d) return ''
  const now = new Date()
  const tmr = new Date(); tmr.setDate(now.getDate() + 1)
  const yst = new Date(); yst.setDate(now.getDate() - 1)
  if (sameDay(d, now)) return 'Сегодня'
  if (sameDay(d, tmr)) return 'Завтра'
  if (sameDay(d, yst)) return 'Вчера'
  return d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'short' }).replace('.', '')
}

export function fmtDay(src, withYear = false) {
  const d = toDate(src)
  if (!d) return src || ''
  return d.toLocaleDateString('ru-RU', { day: 'numeric', month: 'long', ...(withYear ? { year: 'numeric' } : {}) })
}

export function fmtDayTime(src) {
  const d = toDate(src)
  if (!d) return src || ''
  const t = fmtTime(src)
  return `${dayLabel(src)}${t ? ', ' + t : ''}`
}

/** «через 2 ч 15 мин» / «идёт сейчас» / «прошло 40 мин» */
export function relativeTo(src, now = new Date()) {
  const d = toDate(src)
  if (!d || !hasTime(d)) return ''
  const diff = Math.round((d - now) / 60000)
  const abs = Math.abs(diff)
  const h = Math.floor(abs / 60)
  const m = abs % 60
  const span = h ? `${h} ч${m ? ' ' + m + ' мин' : ''}` : `${m} мин`
  if (diff > 24 * 60) return ''
  if (diff > 0) return `через ${span}`
  if (diff > -30) return 'сейчас'
  if (diff > -24 * 60) return `${span} назад`
  return ''
}

export function plural(n, one, few, many) {
  const a = Math.abs(n) % 100
  const b = a % 10
  if (a > 10 && a < 20) return many
  if (b > 1 && b < 5) return few
  if (b === 1) return one
  return many
}

export function stripBBCode(str) {
  if (!str) return ''
  return String(str).replace(/\[\/?\w+(?:=[^\]]+)?\]/g, '').trim()
}

export function money(val) {
  return Number(val || 0).toLocaleString('ru-RU', { maximumFractionDigits: 0 })
}

export function mapsLink(lat, lng, label = '') {
  if (!Number.isFinite(Number(lat)) || !Number.isFinite(Number(lng))) return ''
  return `https://yandex.ru/maps/?rtext=~${lat},${lng}&rtt=auto${label ? '&text=' + encodeURIComponent(label) : ''}`
}

/** Название стадии для экрана: без служебного номера из CRM («3.Визиты на сегодня» → «Визиты на сегодня») */
export function stageLabel(name, id) {
  return String(name || id || '—').replace(/^\d+\s*[.)]\s*/, '')
}
