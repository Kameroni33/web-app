import { describe, expect, it } from 'vitest'
import { describeSchedule, money, parseMoney, perPeriod } from '@/apps/money/format'

describe('money format helpers', () => {
  it('parses typed amounts into cents', () => {
    expect(parseMoney('12.5')).toBe(1250)
    expect(parseMoney('$1,200')).toBe(120000)
    expect(parseMoney('0.1')).toBe(10)
    expect(parseMoney('')).toBeNull()
    expect(parseMoney('abc')).toBeNull()
  })

  it('formats cents', () => {
    expect(money(123456)).toBe('$1,234.56')
    expect(money(123456, 'CAD', true)).toBe('$1,235')
    expect(money(null)).toBe('—')
  })

  it('spreads a bill evenly over budget periods', () => {
    expect(perPeriod(150000, 'monthly', 'biweekly')).toBe(69231)
    expect(perPeriod(120000, 'yearly', 'monthly')).toBe(10000)
    expect(perPeriod(5000, 'biweekly', 'biweekly')).toBe(5000)
    // Every 4 weeks is 13 times a year, so it isn't the same as monthly.
    expect(perPeriod(150000, 'fourweekly', 'biweekly')).toBe(75000)
    expect(perPeriod(150000, 'monthly', 'fourweekly')).toBe(138462)
  })

  it('describes schedules', () => {
    expect(
      describeSchedule({ frequency: 'biweekly', first_on: '2026-11-20', rule: 'day', days: [] }),
    ).toBe('Every 2 weeks, Fridays')
    expect(
      describeSchedule({
        frequency: 'monthly',
        first_on: '2026-11-10',
        rule: 'nth_weekday',
        days: [],
      }),
    ).toBe('Monthly, on the 2nd Tuesday')
    expect(
      describeSchedule({ frequency: 'semimonthly', first_on: null, rule: 'day', days: [15, 31] }),
    ).toBe('Twice a month, 15th and last day')
    expect(describeSchedule({ frequency: 'monthly', first_on: null, rule: 'day', days: [] })).toBe(
      'Monthly, dates unknown',
    )
  })
})
