import type { BudgetPeriod, Currency, Frequency, Schedule } from './api'

const formatters = new Map<string, Intl.NumberFormat>()

/** 123456 cents → "$1,234.56" (US dollars show as "US$"). */
export function money(
  cents: number | null | undefined,
  currency: Currency = 'CAD',
  whole = false,
): string {
  if (cents === null || cents === undefined) return '—'
  const key = `${currency}-${whole}`
  let format = formatters.get(key)
  if (!format) {
    format = new Intl.NumberFormat('en-CA', {
      style: 'currency',
      currency,
      maximumFractionDigits: whole ? 0 : 2,
      minimumFractionDigits: whole ? 0 : 2,
    })
    formatters.set(key, format)
  }
  return format.format(cents / 100)
}

/** "12.5", "$1,200", "12" → cents; empty or nonsense → null. */
export function parseMoney(text: string): number | null {
  const cleaned = text.replace(/[$,\s]/g, '')
  if (cleaned === '' || !/^-?\d*\.?\d*$/.test(cleaned) || cleaned === '.' || cleaned === '-')
    return null
  return Math.round(parseFloat(cleaned) * 100)
}

/** Cents → "12.50" for an input box. */
export function moneyInput(cents: number | null | undefined): string {
  return cents === null || cents === undefined ? '' : (cents / 100).toFixed(2)
}

/** Today in the browser's time zone, as Y-m-d. */
export function today(): string {
  const now = new Date()
  return localDate(now)
}

export function localDate(date: Date): string {
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** Y-m-d → a Date at local midnight. */
export function parseDate(ymd: string): Date {
  const [y, m, d] = ymd.split('-').map(Number)
  return new Date(y!, m! - 1, d)
}

export function addDays(ymd: string, days: number): string {
  const date = parseDate(ymd)
  date.setDate(date.getDate() + days)
  return localDate(date)
}

/** "Today", "Tomorrow", "Yesterday", "Fri, Dec 4" (with the year when it isn't this year). */
export function dayLabel(ymd: string): string {
  const now = today()
  if (ymd === now) return 'Today'
  if (ymd === addDays(now, 1)) return 'Tomorrow'
  if (ymd === addDays(now, -1)) return 'Yesterday'
  const date = parseDate(ymd)
  return date.toLocaleDateString('en-CA', {
    weekday: 'short',
    month: 'short',
    day: 'numeric',
    year: date.getFullYear() === new Date().getFullYear() ? undefined : 'numeric',
  })
}

/** "Nov 20 – Dec 3". */
export function rangeLabel(start: string, end: string): string {
  const fmt = (ymd: string) =>
    parseDate(ymd).toLocaleDateString('en-CA', { month: 'short', day: 'numeric' })
  return `${fmt(start)} – ${fmt(end)}`
}

/** Days from today until $ymd (negative when past). */
export function daysUntil(ymd: string): number {
  return Math.round((parseDate(ymd).getTime() - parseDate(today()).getTime()) / 86_400_000)
}

export const FREQUENCIES: { value: Frequency; label: string }[] = [
  { value: 'weekly', label: 'Weekly' },
  { value: 'biweekly', label: 'Every 2 weeks' },
  { value: 'fourweekly', label: 'Every 4 weeks' },
  { value: 'semimonthly', label: 'Twice a month' },
  { value: 'monthly', label: 'Monthly' },
  { value: 'quarterly', label: 'Every 3 months' },
  { value: 'semiannual', label: 'Every 6 months' },
  { value: 'yearly', label: 'Yearly' },
]

export const PERIODS: { value: BudgetPeriod; label: string }[] = [
  { value: 'weekly', label: 'Weekly' },
  { value: 'biweekly', label: 'Every 2 weeks' },
  { value: 'fourweekly', label: 'Every 4 weeks' },
  { value: 'semimonthly', label: 'Twice a month' },
  { value: 'monthly', label: 'Monthly' },
]

const PER_YEAR: Record<Frequency, number> = {
  weekly: 52,
  biweekly: 26,
  fourweekly: 13,
  semimonthly: 24,
  monthly: 12,
  quarterly: 4,
  semiannual: 2,
  yearly: 1,
}

/** An amount's evened-out share of one budget period. */
export function perPeriod(amount: number, frequency: Frequency, period: BudgetPeriod): number {
  return Math.round((amount * PER_YEAR[frequency]) / PER_YEAR[period])
}

export function ordinal(n: number): string {
  const suffix =
    n % 100 >= 11 && n % 100 <= 13 ? 'th' : ({ 1: 'st', 2: 'nd', 3: 'rd' }[n % 10] ?? 'th')
  return `${n}${suffix}`
}

const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']

/** Labels for the monthly rules, worked out from the first date. */
export function ruleLabels(firstOn: string): Record<Schedule['rule'], string> {
  const date = parseDate(firstOn)
  const weekday = WEEKDAYS[date.getDay()]
  const nth = Math.floor((date.getDate() - 1) / 7) + 1
  return {
    day: `On the ${ordinal(date.getDate())}`,
    last_day: 'On the last day',
    nth_weekday: nth >= 5 ? `On the last ${weekday}` : `On the ${ordinal(nth)} ${weekday}`,
    last_weekday: `On the last ${weekday}`,
  }
}

/** "Every 2 weeks, Fridays", "Monthly, on the 1st", "Twice a month, 15th and last day". */
export function describeSchedule(schedule: Schedule): string {
  const frequency = FREQUENCIES.find((f) => f.value === schedule.frequency)?.label ?? ''
  if (schedule.frequency === 'semimonthly') {
    const days = schedule.days.map((d) => (d >= 31 ? 'last day' : ordinal(d)))
    return `${frequency}, ${days.join(' and ')}`
  }
  if (!schedule.first_on) return `${frequency}, dates unknown`
  if (['weekly', 'biweekly', 'fourweekly'].includes(schedule.frequency)) {
    return `${frequency}, ${WEEKDAYS[parseDate(schedule.first_on).getDay()]}s`
  }
  const label = ruleLabels(schedule.first_on)[schedule.rule]
  const rule = label.charAt(0).toLowerCase() + label.slice(1)
  if (schedule.frequency === 'monthly') return `${frequency}, ${rule}`
  const month = parseDate(schedule.first_on).toLocaleDateString('en-CA', { month: 'short' })
  return `${frequency} from ${month}, ${rule}`
}

/**
 * Shrink a photo in the browser before upload (phone photos are several MB).
 * Falls back to the original file if the browser can't decode it.
 */
export async function shrinkImage(file: Blob, maxSide = 2000): Promise<Blob> {
  try {
    const bitmap = await createImageBitmap(file)
    const scale = Math.min(1, maxSide / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.round(bitmap.width * scale)
    canvas.height = Math.round(bitmap.height * scale)
    canvas.getContext('2d')!.drawImage(bitmap, 0, 0, canvas.width, canvas.height)
    bitmap.close()
    const blob = await new Promise<Blob | null>((resolve) =>
      canvas.toBlob(resolve, 'image/jpeg', 0.85),
    )
    return blob ?? file
  } catch {
    return file
  }
}
