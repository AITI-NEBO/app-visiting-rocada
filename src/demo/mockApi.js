// src/demo/mockApi.js
// Демо-режим: отвечает вместо модуля rocada.visits теми же структурами, что и настоящий API
// (lib/api/*.php). Нужен только чтобы локально посмотреть интерфейс без входа в Битрикс24.
// Включается сборкой в режиме demo (`npm run demo`, VITE_DEMO=1) — в обычную сборку не попадает.

const pad = n => String(n).padStart(2, '0')

function dayAt(offsetDays, hh, mm) {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}T${pad(hh)}:${pad(mm)}:00+03:00`
}
function ymd(offsetDays) {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`
}
function ruDate(offsetDays, hh, mm) {
  const d = new Date()
  d.setDate(d.getDate() + offsetDays)
  return `${pad(d.getDate())}.${pad(d.getMonth() + 1)}.${d.getFullYear()} ${pad(hh)}:${pad(mm)}:00`
}

// ── Справочники ─────────────────────────────────────────────────────────────
const STAGES = {
  today:    { id: 'C7:PREPARATION', name: '3.Визиты на сегодня' },
  tomorrow: { id: 'C7:PREPAYMENT_INVOICE', name: '4.Визиты на завтра' },
  won:      { id: 'C7:WON', name: 'Визит состоялся' },
  lose:     { id: 'C7:LOSE', name: 'Визит не состоялся' },
  new:      { id: 'C7:NEW', name: '1.Новая' },
}

const DIRECTIONS = [
  {
    id: 'sales', name: 'Продажи', icon: 'briefcase', completion_type: 'sales',
    photo_required: true, photo_allow_camera: true, photo_allow_gallery: true,
    result_statuses: [
      { id: 'ok',       name: 'Визит состоялся',          color: '#16A34A', photo_fields: [], is_successful: true,  photo_required: true },
      { id: 'resched',  name: 'Перенос на другую дату',   color: '#F59E0B', photo_fields: [], is_successful: false, photo_required: false },
      { id: 'closed',   name: 'Клиника закрыта',          color: '#64748B', photo_fields: [], is_successful: false, photo_required: true },
      { id: 'refused',  name: 'Отказ от встречи',         color: '#EF4444', photo_fields: [], is_successful: false, photo_required: false },
    ],
  },
  {
    id: 'service', name: 'Сервис', icon: 'build', completion_type: 'service',
    photo_required: true, photo_allow_camera: true, photo_allow_gallery: false,
    result_statuses: [
      { id: 'done',    name: 'Работы выполнены',  color: '#16A34A', photo_fields: ['UF_PHOTO_BEFORE', 'UF_PHOTO_AFTER'], is_successful: true, photo_required: true },
      { id: 'partial', name: 'Нужен повторный выезд', color: '#F59E0B', photo_fields: ['UF_PHOTO_DEFECT'], is_successful: false, photo_required: true },
    ],
  },
]

const COMPANIES = {
  101: { id: 101, title: 'Стоматология «Дента Люкс»', phone: '+7 (843) 210-45-67', address: 'г Казань, пр-кт Победы, зд 204В, офис 238', web: 'denta-lux.ru', lat: 55.8041, lng: 49.2124 },
  102: { id: 102, title: 'Клиника «Улыбка»',          phone: '+7 (843) 555-12-90', address: 'г Казань, ул Петербургская, д 26',          web: '',            lat: 55.7845, lng: 49.1265 },
  103: { id: 103, title: 'ДентаМед на Баумана',        phone: '+7 (843) 292-00-11', address: 'г Казань, ул Баумана, д 44/8',               web: 'dentamed.ru', lat: 55.7887, lng: 49.1179 },
  104: { id: 104, title: 'Центр имплантации «Корона»', phone: '+7 (843) 238-77-14', address: 'г Казань, ул Чистопольская, д 61А',          web: '',            lat: 55.8193, lng: 49.1096 },
  105: { id: 105, title: 'Семейная стоматология «32»', phone: '+7 (843) 204-32-32', address: 'г Казань, ул Ямашева, д 97',                 web: '32dent.ru',   lat: 55.8279, lng: 49.1395 },
  106: { id: 106, title: 'Стоматология «Белый клык»',  phone: '+7 (342) 259-48-00', address: 'г Пермь, ул Стахановская, д 15',              web: '',            lat: 58.0105, lng: 56.2502 },
  107: { id: 107, title: 'Клиника доктора Галиева',    phone: '+7 (843) 211-03-03', address: 'г Казань, ул Достоевского, д 52',             web: '',            lat: 55.7905, lng: 49.1452 },
  108: { id: 108, title: 'Smile Studio',               phone: '+7 (843) 590-90-90', address: 'г Казань, ул Сибгата Хакима, д 5',            web: 'smile.studio',lat: 55.8216, lng: 49.0935 },
}

const CONTACTS = {
  201: { id: 201, last: 'Шахмуратова', name: 'Людмила', second: 'Валерьевна', post: 'Главный врач',        phone: '+7 (917) 255-18-40', email: 'shah@denta-lux.ru', company: 101 },
  202: { id: 202, last: 'Масягутов',   name: 'Ильдар',  second: 'Рашитович',  post: 'Владелец',            phone: '+7 (987) 290-11-22', email: 'ildar@ulybka.ru',  company: 102 },
  203: { id: 203, last: 'Аронзон',     name: 'Екатерина', second: 'Сергеевна', post: 'Администратор',     phone: '+7 (902) 470-33-01', email: '',                 company: 106 },
  204: { id: 204, last: 'Хайруллин',   name: 'Тимур',   second: 'Айдарович',  post: 'Закупщик',            phone: '+7 (960) 044-55-66', email: 'zakup@dentamed.ru', company: 103 },
  205: { id: 205, last: 'Сафина',      name: 'Алсу',    second: 'Ринатовна',  post: 'Главный врач',        phone: '+7 (917) 900-12-12', email: '',                 company: 104 },
  206: { id: 206, last: 'Орлова',      name: 'Мария',   second: 'Игоревна',   post: 'Старшая медсестра',   phone: '',                   email: 'orlova@32dent.ru', company: 105 },
}

function contactName(c) { return [c.last, c.name, c.second].filter(Boolean).join(' ') }

// ── Сделки (визиты) ─────────────────────────────────────────────────────────
function deal(id, period, offset, hh, mm, companyId, contactId, extra = {}) {
  const c = CONTACTS[contactId]
  const comp = COMPANIES[companyId]
  const stage = extra.stage || STAGES[period]
  return {
    id,
    title: `${c ? contactName(c) : comp.title}${extra.email ? ' ' + extra.email : ''} визит ${ruDate(offset, hh - 1, mm)}`,
    stage_id: stage.id,
    stage_name: stage.name,
    category_id: 7,
    company_id: companyId,
    contact_id: contactId || null,
    assigned_id: 1,
    date: ymd(offset - 3),
    close_date: ymd(offset - (extra.overdue ? 2 : 0)),
    date_create: '2026-03-24',
    date_modify: ymd(0),
    visit_date: dayAt(offset, hh, mm),
    opportunity: extra.opportunity || 0,
    currency: 'RUB',
    comments: extra.comments || '',
    lat: comp.lat,
    lng: comp.lng,
    geo_set: true,
    company_address: comp.address,
    fields: extra.fields || [],
    field_codes: (extra.fields || []).map(f => f.code),
    _period: period,
  }
}

function buildDeals() {
  return [
    deal(5001, 'today', 0, 10, 0, 103, 204, {
      opportunity: 48500,
      comments: '[b]Инфоповод:[/b] новая линейка композитов. Взять образцы на 2 кабинета.',
      fields: [{ code: 'UF_CRM_SEGMENT', label: 'Сегмент клиники', value: 'Премиум' }, { code: 'UF_CRM_CHAIRS', label: 'Кресел', value: '6' }],
    }),
    deal(5002, 'today', 0, 12, 30, 104, 205, { comments: 'Перезвонить перед визитом, главврач принимает с 12:00.' }),
    deal(5003, 'today', 0, 15, 0, 107, null, { opportunity: 12900 }),
    deal(5004, 'today', 0, 18, 0, 101, 201, { overdue: true }),
    deal(5005, 'today', 0, 19, 30, 105, 206, {}),
    deal(5101, 'tomorrow', 1, 18, 0, 106, 203, { email: 'e.jakovleva@rocadamed.ru' }),
    deal(5102, 'tomorrow', 1, 11, 0, 108, null, { opportunity: 76000, comments: 'Презентация аппарата для отбеливания.' }),
    deal(5103, 'tomorrow', 1, 14, 30, 102, 202, {}),
    deal(4901, 'completed', 0, 12, 0, 102, 202, { stage: STAGES.won, email: 'i.masiagutov@rocadamed.ru' }),
    deal(4902, 'completed', 0, 9, 0, 105, 206, { stage: STAGES.lose }),
  ]
}

// ── Состояние демо (живёт до перезагрузки страницы) ─────────────────────────
const state = {
  deals: buildDeals(),
  comments: {
    5004: [
      { id: 1, text: 'Клиника переехала в новый корпус, вход со двора.', author_id: 7, author_name: 'Анна Смирнова', created_at: `${ymd(-2)} 16:20:00` },
      { id: 2, text: 'Договорились о встрече, ждут каталог.', author_id: 1, author_name: 'Небо Айти', created_at: `${ymd(-1)} 11:05:00` },
    ],
  },
  success: 1,
  fail: 1,
}

const INFOPOVODS = [
  {
    id: 9001, name: 'Новая линейка композитов Estelite', products: [{ xml_id: 'P-1', name: 'Estelite Sigma Quick' }, { xml_id: 'P-2', name: 'Estelite Asteria' }],
  },
  {
    id: 9002, name: 'Акция: наконечники W&H −15%', products: [{ xml_id: 'P-3', name: 'Synea Vision TK-98' }],
  },
]
function infopovodStatuses() {
  const f = (o = {}) => ({ add_date: false, fio: false, phone: false, payment_type: false, launch_bp: false, ...o })
  return {
    success: [
      { id: 31, name: 'Заинтересован, оформит заказ', is_comment_required: false, placeholder: 'Что именно и в каком объёме', fields: f({ payment_type: true, launch_bp: true }) },
      { id: 32, name: 'Нужен демо-образец', is_comment_required: true, placeholder: 'Кому и когда передать образец', fields: f({ fio: true, phone: true }) },
    ],
    error: [
      { id: 33, name: 'Не интересно', is_comment_required: true, placeholder: 'Почему клиенту не подходит', fields: f() },
    ],
    potential: [
      { id: 34, name: 'Вернуться позже', is_comment_required: false, placeholder: 'Когда и с чем вернуться', fields: f({ add_date: true }) },
    ],
  }
}

// ── Маршрутизация ───────────────────────────────────────────────────────────
const wait = ms => new Promise(r => setTimeout(r, ms))

function strip(d) {
  const { _period, ...rest } = d
  return rest
}

function list(period, q) {
  let items = state.deals.filter(d => d._period === period)
  if (period === 'all') items = state.deals.filter(d => d._period !== 'completed')
  if (q.company_id) items = state.deals.filter(d => d.company_id === Number(q.company_id) && d._period !== 'completed')
  items = items.slice().sort((a, b) => a.visit_date.localeCompare(b.visit_date))
  return {
    items: items.map(strip),
    total: items.length,
    page: 1,
    per_page: Number(q.per_page) || 20,
    pages: 1,
    success_count: period === 'today' ? state.success : 0,
    fail_count: period === 'today' ? state.fail : 0,
  }
}

function companyFull(id) {
  const c = COMPANIES[id]
  if (!c) throw new Error('Компания не найдена')
  return {
    company: {
      ID: String(c.id), TITLE: c.title, ADDRESS: c.address, WEBSITE: c.web ? 'https://' + c.web : '',
      PHONE: c.phone ? [{ VALUE: c.phone, VALUE_TYPE: 'WORK' }] : [],
      EMAIL: [{ VALUE: 'info@' + (c.web || 'clinic.ru'), VALUE_TYPE: 'WORK' }],
      UF_CRM_INN: '1655' + String(c.id).padStart(6, '0'),
    },
    contacts: Object.values(CONTACTS).filter(x => x.company === id).map(x => ({
      ID: String(x.id), NAME: x.name, LAST_NAME: x.last, PHONE: x.phone ? [{ VALUE: x.phone }] : [],
    })),
    extra_fields: [{ code: 'UF_CRM_INN', label: 'ИНН' }],
  }
}

function contactFull(id) {
  const c = CONTACTS[id]
  if (!c) throw new Error('Контакт не найден')
  return {
    contact: {
      ID: String(c.id), NAME: c.name, LAST_NAME: c.last, SECOND_NAME: c.second, POST: c.post,
      COMPANY_ID: String(c.company), COMPANY_TITLE: COMPANIES[c.company]?.title || '',
      PHONE: c.phone ? [{ VALUE: c.phone, VALUE_TYPE: 'MOBILE' }] : [],
      EMAIL: c.email ? [{ VALUE: c.email, VALUE_TYPE: 'WORK' }] : [],
      UF_CRM_BIRTHDAY: '14 мая',
    },
    extra_fields: [{ code: 'UF_CRM_BIRTHDAY', label: 'День рождения' }],
  }
}

function clients() {
  const seen = new Set()
  const items = []
  for (const d of state.deals) {
    if (seen.has(d.company_id) || d._period === 'completed') continue
    seen.add(d.company_id)
    const c = COMPANIES[d.company_id]
    items.push({
      deal_id: d.id, deal_title: d.title, company_id: c.id, stage_id: d.stage_id,
      lat: c.lat, lng: c.lng, visit_date: d.visit_date.slice(0, 10),
      is_planned: d._period === 'today' || d._period === 'tomorrow',
      company_name: c.title, company_address: c.address, company_phone: c.phone,
    })
  }
  // Клиенты без запланированных визитов
  for (const id of [102, 108]) {
    if (seen.has(id)) continue
    const c = COMPANIES[id]
    items.push({ deal_id: 6000 + id, deal_title: 'Повторная продажа: ' + c.title, company_id: id, stage_id: STAGES.new.id, lat: c.lat, lng: c.lng, visit_date: null, is_planned: false, company_name: c.title, company_address: c.address, company_phone: c.phone })
  }
  return { items, total: items.length, page: 1, per_page: 100 }
}

async function handle(method, route, q, body) {
  const parts = route.replace(/^api\//, '').split('/')
  const [res, id, sub] = parts

  if (res === 'directions') return DIRECTIONS
  if (res === 'config') return { module_id: 'rocada.visits', directions: DIRECTIONS, fields: { deal: [], company: [], contact: [] }, crm_stages: [], result_stages: { success: [STAGES.won.id], fail: [STAGES.lose.id] } }
  if (res === 'stats') return { period: q.period || 'day', total: 7, completed: 2, planned: 5, by_stage: [] }
  if (res === 'clients' && !id) return clients()
  if (res === 'clients') return q.type === 'contact' ? contactFull(Number(id)) : companyFull(Number(id))
  if (res === 'push') return { ok: true }
  if (res === 'deals' && id === 'search') {
    const s = String(q.q || '').toLowerCase()
    const found = state.deals.filter(d => String(d.id) === s || d.title.toLowerCase().includes(s) || COMPANIES[d.company_id].title.toLowerCase().includes(s))
    return { deals: found.slice(0, 20).map(d => ({ ID: String(d.id), TITLE: d.title, STAGE_ID: d.stage_id, COMPANY_ID: String(d.company_id), ASSIGNED_BY_ID: '1' })) }
  }

  if (res === 'visits') {
    if (!id) return list(q.period || 'today', q)
    const d = state.deals.find(x => x.id === Number(id))
    if (!d && !sub) throw new Error('Визит не найден или нет доступа')

    if (!sub) {
      const c = d.contact_id ? CONTACTS[d.contact_id] : null
      const comp = COMPANIES[d.company_id]
      return {
        deal: strip(d),
        company: comp ? { id: comp.id, title: comp.title, phone: comp.phone, address: comp.address, web: comp.web } : null,
        contact: c ? { id: c.id, fullName: contactName(c), position: c.post, phone: c.phone, email: c.email } : null,
        products: d.opportunity ? [
          { id: 1, name: 'Estelite Sigma Quick A2, шприц 3,8 г', price: 2450, quantity: 10, sum: 24500 },
          { id: 2, name: 'Адгезив Bond Force II, 5 мл', price: 4000, quantity: 6, sum: 24000 },
        ] : [],
      }
    }
    if (sub === 'comment') {
      if (method === 'GET') return (state.comments[id] || []).slice().reverse()
      const arr = state.comments[id] || (state.comments[id] = [])
      arr.push({ id: Date.now(), text: body.text, author_id: 1, author_name: 'Небо Айти', created_at: new Date().toISOString().replace('T', ' ').slice(0, 19) })
      return { id: Date.now(), message: 'Комментарий добавлен' }
    }
    if (sub === 'result') {
      await wait(700)
      const statusId = body instanceof FormData ? body.get('status_id') : body.status_id
      const dir = DIRECTIONS.flatMap(x => x.result_statuses).find(s => s.id === statusId)
      if (d) {
        const ok = dir ? dir.is_successful : true
        d._period = 'completed'
        d.stage_id = ok ? STAGES.won.id : STAGES.lose.id
        d.stage_name = ok ? STAGES.won.name : STAGES.lose.name
        ok ? state.success++ : state.fail++
      }
      return { deal_id: Number(id), message: 'Результат сохранён' }
    }
    if (sub === 'files') return { deal_id: Number(id), file_ids: [1], count: 1, message: 'Файлы загружены' }
    if (sub === 'geo') return { deal_id: Number(id), lat: body.lat, lng: body.lng, message: 'Геолокация сохранена' }
    if (sub === 'unload-points') {
      const comp = COMPANIES[d?.company_id]
      return { points: comp ? [{ id: 700 + comp.id, name: comp.address }, { id: 800 + comp.id, name: comp.address.replace(/д \d+.*/, 'склад, д 3') }] : [] }
    }
    if (sub === 'plan') {
      if (d) {
        const isTomorrow = body.visit_date === ymd(1)
        const isToday = body.visit_date === ymd(0)
        d._period = isToday ? 'today' : isTomorrow ? 'tomorrow' : 'later'
        d.stage_id = (isToday ? STAGES.today : STAGES.tomorrow).id
        d.stage_name = (isToday ? STAGES.today : STAGES.tomorrow).name
        d.visit_date = `${body.visit_date}T${body.visit_time}:00+03:00`
      }
      return { deal_id: Number(id), message: 'Визит успешно запланирован' }
    }
    if (sub === 'infopovods') {
      if (method === 'POST') return { success: true, processed: (body.items || []).length }
      const st = infopovodStatuses()
      return {
        company_id: d?.company_id,
        items: INFOPOVODS.map(i => ({ ...i, statuses: st })),
        payment_types: [{ id: '1', name: 'Безналичный расчёт' }, { id: '2', name: 'Наличные' }, { id: '3', name: 'Рассрочка' }],
      }
    }
  }
  throw new Error(`Демо: маршрут ${method} ${route} не описан`)
}

export async function mockRequest(method, route, query = {}, body = {}) {
  await wait(250 + Math.random() * 250)
  return handle(method, route, query || {}, body || {})
}

export const DEMO_USER = {
  id: '1',
  fullName: 'Айти Небо',
  firstName: 'Небо',
  lastName: 'Айти',
  email: 'admin@nebo.me',
  phone: '+7 (900) 000-00-00',
  position: 'Специалист АйтиНебо',
  photo: null,
}
