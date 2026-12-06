/*
|--------------------------------------------------------------------------
| date.js
|--------------------------------------------------------------------------
| Versione: 1.1.0
| Data: 2026-06-17
| Scopo:
|   Utility centralizzate per la gestione delle date.
|--------------------------------------------------------------------------
*/

export function formatDate(value) {

    if (!value) return ''

    const date = parseDate(value)

    if (!date) return ''

    const day = String(date.getDate()).padStart(2, '0')
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const year = date.getFullYear()

    return `${day}/${month}/${year}`
}

export function formatDateTime(value) {

    if (!value) return ''

    const date = parseDate(value)

    if (!date) return ''

    const day = String(date.getDate()).padStart(2, '0')
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const year = date.getFullYear()

    const hours = String(date.getHours()).padStart(2, '0')
    const minutes = String(date.getMinutes()).padStart(2, '0')

    return `${day}/${month}/${year} ${hours}:${minutes}`
}

export function mysqlToday() {

    return toMysqlDate(new Date())
}

export function addDaysMysqlDate(value, days = 0) {

    const date = parseMysqlDate(value) ?? new Date()

    date.setDate(date.getDate() + days)

    return toMysqlDate(date)
}

export function isToday(value) {

    return value === mysqlToday()
}

export function toMysqlDate(value) {

    const date = parseDate(value)

    if (!date) return ''

    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')

    return `${year}-${month}-${day}`
}

export function parseDate(value) {

    if (!value) return null

    if (value instanceof Date) {
        return isNaN(value.getTime()) ? null : value
    }

    if (typeof value !== 'string') return null

    if (/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return parseMysqlDate(value)
    }

    if (/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(value)) {
        return new Date(value.replace(' ', 'T'))
    }

    const date = new Date(value)

    return isNaN(date.getTime()) ? null : date
}

export function parseMysqlDate(value) {

    if (!value || typeof value !== 'string') return null

    const [year, month, day] = value.split('-').map(Number)

    if (!year || !month || !day) return null

    const date = new Date(year, month - 1, day)

    return isNaN(date.getTime()) ? null : date
}
