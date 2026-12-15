window.filamentChartJsGlobalPlugins ??= []

const resolveFontFamily = (chart) => chart.options?.font?.family || 'sans-serif'

const themeColor = (name, fallback) => {
    const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim()

    return value || fallback
}

const PERSIAN_NUMBER_LOCALE = 'fa-u-nu-latn'

const PERSIAN_DIGITS = '۰۱۲۳۴۵۶۷۸۹'

const isPersianPage = () => document.documentElement.lang === 'fa'

const isRightToLeftPage = () => document.documentElement.dir === 'rtl'

const CARTESIAN_CHART_TYPES = ['bar', 'line', 'scatter', 'bubble']

const LATIN_LETTER = /[A-Za-z]/

const formatPercentage = (chart, percentage) => {
    if (! isPersianPage()) {
        return `${percentage.toFixed(2)}%`
    }

    const formatter = new Intl.NumberFormat(chart.options.locale, { minimumFractionDigits: 2, maximumFractionDigits: 2 })

    return `${formatter.format(percentage)}%`
}

/**
 * A canvas cannot count on the font to turn Latin digits into Persian ones the way the page does: IRANYekanX does it
 * by itself, but Vazirmatn needs a font feature that browsers do not all apply to canvas text. So the digits are
 * swapped at the moment a text is measured or painted. The strings Chart.js holds, and the page's data, stay Latin.
 * A text with a Latin letter in it (a product code «A-1001», «iPhone 15», a year after an English word) keeps its
 * Latin digits, as codes do everywhere else on the page.
 */
const paintPersianDigits = (ctx) => {
    if (ctx.$paintsPersianDigits) {
        return
    }

    ctx.$paintsPersianDigits = true

    const toPersianDigits = (text) => {
        const string = String(text)

        return LATIN_LETTER.test(string) ? string : string.replace(/\d/g, (digit) => PERSIAN_DIGITS[digit])
    }

    for (const method of ['fillText', 'strokeText', 'measureText']) {
        const paint = ctx[method]

        ctx[method] = (text, ...rest) => paint.call(ctx, toPersianDigits(text), ...rest)
    }
}

/**
 * Chart.js writes on a canvas, out of reach of the page's stylesheet: left alone it formats numbers with the
 * browser's locale and draws every tick, legend and tooltip in its own Helvetica stack. In Persian the charts follow
 * the panel instead: grouped Latin digits like every other number (see AppServiceProvider::numberLocale()), the
 * page's typeface, and Persian digit glyphs. Other languages are left exactly as Chart.js draws them.
 */
const dashboardChartPersianLocale = {
    id: 'dashboardChartPersianLocale',
    beforeInit(chart) {
        if (! isPersianPage()) {
            return
        }

        chart.options.locale = PERSIAN_NUMBER_LOCALE

        chart.constructor.defaults.font.family = getComputedStyle(chart.canvas).fontFamily

        paintPersianDigits(chart.ctx)
    },
}

/**
 * Chart.js routes the colour of axis ticks to its global default (#666), not to the chart's own text colour, so a
 * chart that names no tick colour draws its ticks in the same grey on a light and on a dark card. Such ticks take
 * the chart's text colour instead, which Filament refreshes from the theme whenever the theme changes. By the time
 * a plugin runs, Chart.js has already copied its defaults into each scale, so a tick colour equal to the global
 * default counts as not chosen.
 */
const dashboardChartTickColor = {
    id: 'dashboardChartTickColor',
    beforeInit(chart) {
        const scales = chart.config?.options?.scales

        if (! scales) {
            return
        }

        const defaultColor = chart.constructor.defaults?.color

        for (const axis of Object.values(scales)) {
            if (! axis || typeof axis !== 'object') {
                continue
            }

            axis.ticks ??= {}

            if (axis.ticks.color === undefined || axis.ticks.color === defaultColor) {
                axis.ticks.color = (context) => context.chart.options.color
            }
        }
    },
}

/**
 * Chart.js makes room for slanted axis labels by measuring the label of the first tick on the left and the last
 * one on the right. On a reversed axis those two sit on the opposite sides, so the long label at the left end runs
 * off the card. After the axis has measured itself, the left side is widened to fit the label that really stands
 * there, with the same sum Chart.js uses for an axis that is not reversed.
 */
const fitReversedAxisLabels = (scale) => {
    if (! scale.isHorizontal() || ! scale.options.reverse || scale.options.position === 'top') {
        return
    }

    if (! scale.labelRotation || ! scale.ticks?.length || ! scale.width) {
        return
    }

    const lastIndex = scale.ticks.length - 1
    const label = scale.ticks[lastIndex].label
    const lines = Array.isArray(label) ? label : [label]
    const font = scale.options.ticks.font ?? {}

    scale.ctx.save()
    scale.ctx.font = `${font.style ?? 'normal'} ${font.weight ?? 'normal'} ${font.size ?? 12}px ${font.family ?? 'sans-serif'}`

    const labelWidth = Math.max(...lines.map((line) => scale.ctx.measureText(String(line ?? '')).width))

    scale.ctx.restore()

    const offset = scale.getPixelForTick(lastIndex) - scale.left

    if (offset >= scale.width) {
        return
    }

    const needed = Math.cos((scale.labelRotation * Math.PI) / 180) * labelWidth
    const padding = scale.options.ticks.padding ?? 0

    scale.paddingLeft = Math.max(scale.paddingLeft ?? 0, ((needed - offset + padding) * scale.width) / (scale.width - offset), 0)
}

/**
 * In a right-to-left language a chart reads from the right like the page around it: the horizontal axis runs from
 * the right (the earliest or first item on the right), the vertical axis stands on the right, and legends and
 * tooltips put their colour box on the right of the text. Chart.js has already filled every scale with its
 * defaults when a plugin runs, so the horizontal axis is always reversed; no chart in the panel reverses it itself.
 */
const dashboardChartRightToLeft = {
    id: 'dashboardChartRightToLeft',
    beforeInit(chart) {
        if (! isRightToLeftPage()) {
            return
        }

        const options = chart.config?.options

        if (! options) {
            return
        }

        if (CARTESIAN_CHART_TYPES.includes(chart.config.type)) {
            options.scales ??= {}
            options.scales.x ??= {}
            options.scales.y ??= {}
            options.scales.x.reverse = true

            const ownAfterFit = options.scales.x.afterFit

            options.scales.x.afterFit = (scale) => {
                ownAfterFit?.(scale)
                fitReversedAxisLabels(scale)
            }

            if (options.scales.y.position === undefined || options.scales.y.position === 'left') {
                options.scales.y.position = 'right'
            }
        }

        options.plugins ??= {}

        for (const plugin of ['legend', 'tooltip']) {
            options.plugins[plugin] ??= {}
            options.plugins[plugin].rtl ??= true
            options.plugins[plugin].textDirection ??= 'rtl'
        }
    },
}

const dashboardChartCenterText = {
    id: 'dashboardChartCenterText',
    afterDraw(chart) {
        const config = chart.config?.options?.plugins?.centerText

        if (! config || ! config.text) {
            return
        }

        const { ctx, chartArea } = chart

        if (! chartArea) {
            return
        }

        const centerX = (chartArea.left + chartArea.right) / 2
        const centerY = (chartArea.top + chartArea.bottom) / 2
        const fontFamily = resolveFontFamily(chart)

        ctx.save()
        ctx.textAlign = 'center'
        ctx.textBaseline = 'middle'

        ctx.fillStyle = getComputedStyle(chart.canvas).color || themeColor('--gray-950', 'oklch(0.21 0.03 264)')
        ctx.font = `700 22px ${fontFamily}`
        ctx.fillText(config.text, centerX, centerY - 9)

        if (config.label) {
            ctx.fillStyle = config.labelColor || themeColor('--gray-500', 'oklch(0.55 0.02 264)')
            ctx.font = `500 12px ${fontFamily}`
            ctx.fillText(config.label, centerX, centerY + 14)
        }

        ctx.restore()
    },
}

const dashboardChartTooltipPercentage = {
    id: 'dashboardChartTooltipPercentage',
    beforeInit(chart) {
        const tooltip = chart.config?.options?.plugins?.tooltip

        if (! tooltip || ! tooltip.percentage) {
            return
        }

        tooltip.callbacks = tooltip.callbacks || {}

        tooltip.callbacks.label = (context) => {
            const values = context.dataset?.data || []
            const total = values.reduce((carry, value) => carry + (Number(value) || 0), 0)
            const current = Number(context.parsed) || 0
            const percentage = total > 0 ? (current / total) * 100 : 0

            return formatPercentage(context.chart, percentage)
        }
    },
}

const dashboardChartHoverGrow = {
    id: 'dashboardChartHoverGrow',
    afterUpdate(chart) {
        if (! chart.config?.options?.plugins?.hoverGrow) {
            return
        }

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            const meta = chart.getDatasetMeta(datasetIndex)

            if (! meta || ! meta.data) {
                return
            }

            meta.data.forEach((arc) => {
                if (arc && typeof arc.outerRadius === 'number') {
                    arc.$baseOuterRadius = arc.outerRadius
                }
            })
        })
    },
    beforeDraw(chart) {
        const config = chart.config?.options?.plugins?.hoverGrow

        if (! config) {
            return
        }

        const grow = (typeof config === 'object' && config.grow) ? config.grow : 12
        const speed = (typeof config === 'object' && config.speed) ? config.speed : 0.16
        const active = chart.getActiveElements ? chart.getActiveElements() : []
        const activeKeys = new Set(active.map((item) => `${item.datasetIndex}:${item.index}`))

        let animating = false

        chart.data.datasets.forEach((dataset, datasetIndex) => {
            const meta = chart.getDatasetMeta(datasetIndex)

            if (! meta || ! meta.data) {
                return
            }

            meta.data.forEach((arc, index) => {
                if (! arc || typeof arc.outerRadius !== 'number') {
                    return
                }

                if (arc.$baseOuterRadius == null) {
                    arc.$baseOuterRadius = arc.outerRadius
                }

                const target = activeKeys.has(`${datasetIndex}:${index}`) ? grow : 0
                const current = arc.$growCurrent ?? 0
                let next = current + (target - current) * speed

                if (Math.abs(target - next) < 0.15) {
                    next = target
                } else {
                    animating = true
                }

                arc.$growCurrent = next
                arc.outerRadius = arc.$baseOuterRadius + next
            })
        })

        if (animating && ! chart.$growRaf) {
            chart.$growRaf = requestAnimationFrame(() => {
                chart.$growRaf = null

                if (chart.canvas && chart.ctx) {
                    chart.draw()
                }
            })
        }
    },
}

const dashboardChartEntrance = {
    id: 'dashboardChartEntrance',
    beforeInit(chart) {
        const config = chart.config?.options?.plugins?.entrance

        if (! config) {
            return
        }

        if (window.matchMedia?.('(prefers-reduced-motion: reduce)').matches) {
            chart.options.animation = false

            return
        }

        const type = typeof config === 'string' ? config : config.type
        const easing = (typeof config === 'object' && config.easing) ? config.easing : 'easeOutQuart'
        const duration = (typeof config === 'object' && config.duration) ? config.duration : 800
        const pointCount = Math.max(
            1,
            chart.data?.labels?.length ?? 0,
            ...(chart.data?.datasets ?? []).map((dataset) => dataset.data?.length ?? 0),
        )

        /**
         * The points start one after another, but the whole entrance never takes more than
         * twice the duration: a year of daily points would otherwise take eight seconds.
         */
        const stagger = Math.min(
            (typeof config === 'object' && config.stagger) ? config.stagger : 60,
            duration / pointCount,
        )

        if (type === 'progressive-line') {
            chart.options.animation = { duration, easing }

            chart.options.animations = Object.assign({}, chart.options.animations, {
                x: {
                    type: 'number',
                    easing,
                    duration,
                    from: NaN,
                    delay(ctx) {
                        if (ctx.type !== 'data' || ctx.xStarted) {
                            return 0
                        }

                        ctx.xStarted = true

                        return ctx.index * stagger
                    },
                },
                y: {
                    type: 'number',
                    easing,
                    duration,
                    from: (ctx) => ctx.chart.scales.y?.getPixelForValue(0),
                    delay(ctx) {
                        if (ctx.type !== 'data' || ctx.yStarted) {
                            return 0
                        }

                        ctx.yStarted = true

                        return ctx.index * stagger
                    },
                },
            })

            return
        }

        if (type === 'rising-bars') {
            chart.options.animation = {
                duration,
                easing,
                delay(ctx) {
                    if (ctx.type === 'data' && ctx.mode === 'default') {
                        return ctx.dataIndex * stagger
                    }

                    return 0
                },
            }

            return
        }

        if (type === 'sweep') {
            chart.options.animation = {
                duration,
                easing,
                animateRotate: true,
                animateScale: false,
            }
        }
    },
}

const dashboardChartLineGradient = {
    id: 'dashboardChartLineGradient',
    afterLayout(chart) {
        if (! chart.config?.options?.plugins?.lineGradient) {
            return
        }

        chart.data.datasets.forEach((dataset) => {
            dataset.$borderKey = null
            dataset.$fillKey = null
        })
    },
    beforeDatasetsDraw(chart) {
        const config = chart.config?.options?.plugins?.lineGradient

        if (! config) {
            return
        }

        const { ctx, chartArea } = chart

        if (! chartArea) {
            return
        }

        const clamp = (value) => Math.min(Math.max(value, 0), 1)
        const width = Math.round(chartArea.right - chartArea.left)
        const height = Math.round(chartArea.bottom - chartArea.top)

        if (width <= 0 || height <= 0) {
            return
        }

        const vertical = config.borderDirection === 'vertical'

        chart.data.datasets.forEach((dataset) => {
            if (Array.isArray(config.border) && config.border.length) {
                const borderKey = vertical ? `v:${height}:${chartArea.top}` : `h:${width}:${chartArea.left}`

                if (! dataset.$borderGradient || dataset.$borderKey !== borderKey) {
                    const gradient = vertical
                        ? ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom)
                        : ctx.createLinearGradient(chartArea.left, 0, chartArea.right, 0)

                    config.border.forEach((stop) => gradient.addColorStop(clamp(stop.stop), stop.color))

                    dataset.$borderGradient = gradient
                    dataset.$borderKey = borderKey
                }

                dataset.borderColor = dataset.$borderGradient
            }

            if (Array.isArray(config.fill) && config.fill.length) {
                if (! dataset.$fillGradient || dataset.$fillKey !== `${height}:${chartArea.top}`) {
                    const gradient = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom)

                    config.fill.forEach((stop) => gradient.addColorStop(clamp(stop.stop), stop.color))

                    dataset.$fillGradient = gradient
                    dataset.$fillKey = `${height}:${chartArea.top}`
                }

                dataset.backgroundColor = dataset.$fillGradient
            }
        })
    },
}

window.filamentChartJsGlobalPlugins.push(
    dashboardChartPersianLocale,
    dashboardChartTickColor,
    dashboardChartRightToLeft,
    dashboardChartCenterText,
    dashboardChartTooltipPercentage,
    dashboardChartHoverGrow,
    dashboardChartEntrance,
    dashboardChartLineGradient,
)
