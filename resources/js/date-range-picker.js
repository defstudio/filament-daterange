const dateAt = (year, month, day) => {
    const date = new Date(0)
    date.setUTCFullYear(year, month, day)
    return date
}

const dateKey = (date) => date.toISOString().slice(0, 10)
const dateFromKey = (key) => new Date(key + 'T00:00:00Z')

function validDate(key) {
    if (typeof key !== 'string' || !/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(key) || key.startsWith('0000-')) {
        return null
    }

    const date = dateFromKey(key)

    return !Number.isNaN(date.getTime()) && dateKey(date) === key ? key : null
}

function calendarLocale(locale) {
    try {
        return new Intl.Locale(locale.replaceAll('_', '-'))
    } catch {
        return new Intl.Locale('en')
    }
}

export default function dateRangePicker({ state, locale, labels, autoFocus, presetRanges = [], clearDisabled = false }) {
    const language = calendarLocale(locale)
    const format = (options) => new Intl.DateTimeFormat(language, {
        calendar: 'gregory',
        timeZone: 'UTC',
        ...options,
    })
    const summaryFormat = format({ dateStyle: 'medium' })
    const dayFormat = format({ dateStyle: 'full' })
    const monthFormat = format({ month: 'long' })
    const monthYearFormat = format({ month: 'long', year: 'numeric' })
    const shortWeekday = format({ weekday: 'short' })
    const longWeekday = format({ weekday: 'long' })
    const firstDay = ((language.getWeekInfo?.() ?? language.weekInfo)?.firstDay ?? 1) % 7
    const today = new Date()
    const todayKey = dateKey(dateAt(today.getFullYear(), today.getMonth(), today.getDate()))
    let panelObserver

    return {
        state,
        endpoint: 'from',
        focusedDate: todayKey,
        today: todayKey,

        init() {
            this.$nextTick(() => {
                const { panel, trigger } = this.$refs

                if (!panel || !trigger) {
                    return
                }

                // Livewire can re-render the trigger while an immediate filter's calendar is open.
                panelObserver = new MutationObserver(() => {
                    const expanded = String(this.isOpen())

                    if (trigger.getAttribute('aria-expanded') !== expanded) {
                        trigger.setAttribute('aria-expanded', expanded)
                    }
                })
                panelObserver.observe(panel, { attributeFilter: ['style'] })
                panelObserver.observe(trigger, { attributeFilter: ['aria-expanded'] })

                if (autoFocus) {
                    trigger.focus()
                }
            })
        },

        destroy() {
            panelObserver?.disconnect()
        },

        get from() {
            return validDate(this.state?.from)
        },

        get to() {
            return validDate(this.state?.to)
        },

        get summary() {
            if (this.from && this.to) {
                return this.from === this.to
                    ? this.formatDate(this.from)
                    : this.formatDate(this.from) + ' – ' + this.formatDate(this.to)
            }

            return this.from
                ? labels.since.replace(':date', this.formatDate(this.from))
                : this.to
                    ? labels.until.replace(':date', this.formatDate(this.to))
                    : labels.placeholder
        },

        formatDate(key) {
            return key ? summaryFormat.format(dateFromKey(key)) : ''
        },

        get year() {
            return dateFromKey(this.focusedDate).getUTCFullYear()
        },

        get month() {
            return dateFromKey(this.focusedDate).getUTCMonth()
        },

        get monthLabel() {
            return monthYearFormat.format(dateFromKey(this.focusedDate))
        },

        months: Array.from({ length: 12 }, (_, index) => monthFormat.format(dateAt(2024, index, 1))),

        weekdays: Array.from({ length: 7 }, (_, index) => {
            const day = dateAt(2024, 0, 7 + ((firstDay + index) % 7))
            return { short: shortWeekday.format(day), long: longWeekday.format(day) }
        }),

        get weeks() {
            const start = dateAt(this.year, this.month, 1)
            const inset = (start.getUTCDay() - firstDay + 7) % 7
            const days = dateAt(this.year, this.month + 1, 0).getUTCDate()

            return Array.from({ length: Math.ceil((inset + days) / 7) }, (_, week) =>
                Array.from({ length: 7 }, (_, column) => {
                    const number = week * 7 + column - inset + 1

                    if (number < 1 || number > days) {
                        return null
                    }

                    const date = dateAt(this.year, this.month, number)
                    return { key: dateKey(date), number, label: dayFormat.format(date) }
                }),
            )
        },

        toggle() {
            if (this.isOpen()) {
                this.close()
                return
            }

            this.endpoint = this.from && !this.to ? 'to' : 'from'
            this.focusedDate = this[this.endpoint] ?? this.from ?? this.to ?? this.today
            this.$refs.panel.open(this.$refs.trigger)
            this.focusDay()
        },

        isOpen() {
            return this.$refs.panel.style.display === 'block'
        },

        close(restoreFocus = true) {
            this.$refs.panel.close()

            if (restoreFocus) {
                this.$refs.trigger.focus()
            }
        },

        escape(event) {
            // Filament's floating panel can already be hidden by its Escape listener.
            if (this.$refs.panel.contains(event.target) || this.isOpen()) {
                event.preventDefault()
                event.stopPropagation()
                this.close()
            }
        },

        focusDay() {
            this.$nextTick(() => requestAnimationFrame(() => {
                if (this.isOpen()) {
                    this.$refs.panel.querySelector('[data-date="' + this.focusedDate + '"]')?.focus()
                }
            }))
        },

        selectEndpoint(endpoint) {
            this.endpoint = endpoint
            this.focusedDate = this[endpoint] ?? this.focusedDate
            this.focusDay()
        },

        isUnavailable(key) {
            return this.endpoint === 'from'
                ? Boolean(this.to && key > this.to)
                : Boolean(this.from && key < this.from)
        },

        isInRange(key) {
            return Boolean(this.from && this.to && key >= this.from && key <= this.to)
        },

        selectDay(key) {
            if (this.isUnavailable(key)) {
                return
            }

            const other = this.endpoint === 'from' ? 'to' : 'from'

            this.state = { from: this.from, to: this.to, [this.endpoint]: key }

            if (!this[other]) {
                this.endpoint = other
            }

            this.focusedDate = key
            this.focusDay()
        },

        selectPreset(index) {
            const range = presetRanges[index]

            if (!range) {
                return
            }

            this.state = { from: range.from, to: range.to }
            this.close()
        },

        clearEndpoint(endpoint) {
            if (clearDisabled) {
                return
            }

            const range = { from: this.from, to: this.to, [endpoint]: null }
            this.state = range.from || range.to ? range : null
            this.selectEndpoint(endpoint)
        },

        clearRange() {
            if (clearDisabled) {
                return
            }

            this.state = null

            if (this.isOpen()) {
                this.close()
            } else {
                this.$refs.trigger.focus()
            }
        },

        setMonth(year, month) {
            const start = dateAt(year, month, 1)
            const targetYear = start.getUTCFullYear()

            if (targetYear < 1 || targetYear > 9999) {
                return
            }

            const day = dateFromKey(this.focusedDate).getUTCDate()
            const lastDay = dateAt(targetYear, start.getUTCMonth() + 1, 0).getUTCDate()
            start.setUTCDate(Math.min(day, lastDay))
            this.focusedDate = dateKey(start)
        },

        changeYear(event) {
            const year = event.target.valueAsNumber

            if (Number.isInteger(year) && year >= 1 && year <= 9999) {
                this.setMonth(year, this.month)
            }

            event.target.value = this.year
        },

        handleDayKey(event) {
            const date = dateFromKey(this.focusedDate)
            const rtl = getComputedStyle(this.$el).direction === 'rtl'
            const weekday = (date.getUTCDay() - firstDay + 7) % 7
            const offsets = {
                ArrowLeft: rtl ? 1 : -1,
                ArrowRight: rtl ? -1 : 1,
                ArrowUp: -7,
                ArrowDown: 7,
                Home: -weekday,
                End: 6 - weekday,
            }

            if (Object.prototype.hasOwnProperty.call(offsets, event.key)) {
                date.setUTCDate(date.getUTCDate() + offsets[event.key])

                if (date.getUTCFullYear() >= 1 && date.getUTCFullYear() <= 9999) {
                    this.focusedDate = dateKey(date)
                }
            } else if (event.key === 'PageUp' || event.key === 'PageDown') {
                const direction = event.key === 'PageUp' ? -1 : 1
                this.setMonth(this.year, this.month + direction * (event.shiftKey ? 12 : 1))
            } else {
                return
            }

            event.preventDefault()
            event.stopPropagation()
            this.focusDay()
        },
    }
}
