export type ApiBooking = {
  id: string
  customer: string
  customerEmail?: string
  sport: 'Badminton' | 'Pickleball'
  court: string
  date: string
  time: string
  amount: number
  status: 'Pending' | 'Confirmed' | 'Blocked' | 'Cancelled'
  receiptName?: string
  receiptUrl?: string
}

export type ApiPosSale = {
  id: string
  amount: number
  paymentMethod: string
  customer?: string
  createdAt?: string
  items?: Array<{ productId: string; name: string; unitPrice: number; quantity: number }>
}

export type ApiProduct = {
  id: string
  name: string
  category: string
  price: number
  active: boolean
}

export type ApiSport = 'Badminton' | 'Pickleball'

type ApiSettings = {
  rates: Record<ApiSport, number>
  blockedCourts: Record<ApiSport, string[]>
  bookingNotifications: boolean
}

export const defaultRatesBySport: Record<ApiSport, number> = { Badminton: 170, Pickleball: 180 }

/**
 * Converts the dashboard's flat `"Sport-Court"` toggle map into the API shape.
 */
export const blockMapToSettings = (blockedCourts: Record<string, boolean>) =>
  (['Badminton', 'Pickleball'] as ApiSport[]).reduce<Record<ApiSport, string[]>>((blocked, sport) => {
    blocked[sport] = Object.keys(blockedCourts)
      .filter((key) => key.startsWith(`${sport}-`) && blockedCourts[key])
      .map((key) => key.slice(sport.length + 1))
    return blocked
  }, { Badminton: [], Pickleball: [] })

/**
 * Converts the API's per-sport court lists into the dashboard's toggle map.
 */
export const settingsToBlockMap = (blockedCourts: Partial<Record<ApiSport, string[]>>) =>
  (['Badminton', 'Pickleball'] as ApiSport[]).reduce<Record<string, boolean>>((blocked, sport) => {
    for (const court of blockedCourts[sport] ?? []) blocked[`${sport}-${court}`] = true
    return blocked
  }, {})

type JSendEnvelope = {
  status?: string
  data?: unknown
  message?: string
}

const bookingApiBase = `${import.meta.env.BASE_URL}api/bookings/`
const phpApiRequest = async <T>(path: string, init: RequestInit): Promise<T> => {
  let response: Response
  try {
    response = await fetch(path, { ...init, credentials: 'include' })
  } catch {
    throw new Error('Cannot reach the booking API. Check the PHP booking service.')
  }

  const rawBody = await response.text()
  let envelope: JSendEnvelope | null = null
  if (rawBody.trim()) {
    try {
      envelope = JSON.parse(rawBody) as JSendEnvelope
    } catch {
      throw new Error(`The booking API returned an invalid response (${response.status}).`)
    }
  }

  if (!response.ok || envelope?.status !== 'success') {
    const errors = typeof envelope?.data === 'object' && envelope.data !== null && !Array.isArray(envelope.data)
      ? Object.values(envelope.data).filter((value): value is string => typeof value === 'string')
      : []
    throw new Error(envelope?.message || errors[0] || `The booking request failed (${response.status}).`)
  }

  return envelope.data as T
}

const bookingRequest = <T>(init: RequestInit, query = '') => phpApiRequest<T>(`${bookingApiBase}${query}`, init)

export const getMyBookings = () => bookingRequest<ApiBooking[]>({ method: 'GET' })
export const getAllBookings = () => bookingRequest<ApiBooking[]>({ method: 'GET' }, 'all/')
export const getAvailability = (date: string, sport: string) => phpApiRequest<{ blocked: string[]; blockedCourts: string[] }>(
  `${import.meta.env.BASE_URL}api/availability/?date=${encodeURIComponent(date)}&sport=${encodeURIComponent(sport)}`,
  { method: 'GET' },
)
export const getSettings = () => phpApiRequest<ApiSettings>(`${import.meta.env.BASE_URL}api/settings/`, { method: 'GET' })
export const saveSettings = (data: Partial<ApiSettings>) =>
  phpApiRequest<ApiSettings>(
    `${import.meta.env.BASE_URL}api/settings/`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ _method: 'PUT', ...data }),
    },
  )
export const getPosSales = (date?: string, timezoneOffset?: number) => {
  const query = date
    ? `?date=${encodeURIComponent(date)}&timezoneOffset=${encodeURIComponent(String(timezoneOffset ?? 0))}`
    : ''
  return phpApiRequest<ApiPosSale[]>(`${import.meta.env.BASE_URL}api/pos-sales/${query}`, { method: 'GET' })
}
export const submitPosSale = (data: {
  customer?: string
  paymentMethod: string
  items: Array<{ id: string; quantity: number }>
}) =>
  phpApiRequest<{ id: string; total: number }>(
    `${import.meta.env.BASE_URL}api/pos-sales/`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    },
  )
const productApiBase = `${import.meta.env.BASE_URL}api/products/`
export const getProducts = () => phpApiRequest<ApiProduct[]>(productApiBase, { method: 'GET' })
export const createProduct = (data: { name: string; category: string; price: number }) =>
  phpApiRequest<ApiProduct>(
    productApiBase,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    },
  )
export const updateProduct = (id: string, data: Partial<Omit<ApiProduct, 'id'>>) =>
  phpApiRequest<ApiProduct>(
    `${productApiBase}?id=${encodeURIComponent(id)}`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ _method: 'PUT', ...data }),
    },
  )
export const deleteProduct = (id: string) =>
  phpApiRequest<{ id: string; message: string }>(
    `${productApiBase}?id=${encodeURIComponent(id)}`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ _method: 'DELETE' }),
    },
  )
export const reversePosSale = (id: string) =>
  phpApiRequest<{ id: string; message: string }>(
    `${import.meta.env.BASE_URL}api/pos-sales/?id=${encodeURIComponent(id)}`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ _method: 'DELETE' }),
    },
  )
export const updateBookingStatus = (id: string, status: Exclude<ApiBooking['status'], 'Cancelled'>) =>
  bookingRequest<{ id: string; status: ApiBooking['status']; message: string }>({
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ _method: 'PUT', status }),
  }, `?id=${encodeURIComponent(id)}`)

export const submitBooking = async (data: {
  customer: string
  customerEmail?: string
  sport: string
  date: string
  courts: string[]
  times: string[]
  amount: number
  receipt: File
}) => {
  const formData = new FormData()
  formData.append('customer', data.customer)
  if (data.customerEmail) formData.append('customerEmail', data.customerEmail)
  formData.append('sport', data.sport)
  formData.append('date', data.date)
  formData.append('courts', JSON.stringify(data.courts))
  formData.append('times', JSON.stringify(data.times))
  formData.append('amount', String(data.amount))
  formData.append('receipt', data.receipt)
  return bookingRequest<{ id: string; message: string }>({ method: 'POST', body: formData })
}

export const addManualBooking = (data: {
  customer: string
  sport: string
  date: string
  court: string
  time: string
  amount: number
}) =>
  phpApiRequest<{ id: string; message: string }>(
    `${import.meta.env.BASE_URL}api/bookings/manual/`,
    {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    },
  )
