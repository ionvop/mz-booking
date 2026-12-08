/** Returns today's date as YYYY-MM-DD using the local timezone. */
export function getTodayISO(): string {
  const now = new Date()
  const year = now.getFullYear()
  const month = String(now.getMonth() + 1).padStart(2, '0')
  const day = String(now.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
}

/**
 * Parses a UTC timestamp from the API into a Date for local rendering.
 * SQLite stores naive `YYYY-MM-DD HH:MM:SS` UTC values, which browsers would
 * otherwise interpret as local time; normalize those to ISO-8601 UTC first.
 */
export function parseUtcTimestamp(value?: string): Date | null {
  if (!value) return null
  const iso = /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value)
    ? `${value.replace(' ', 'T')}Z`
    : value
  const parsed = new Date(iso)
  return Number.isNaN(parsed.getTime()) ? null : parsed
}
