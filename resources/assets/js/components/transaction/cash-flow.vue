<template>
    <section class="card mb-3">
        <h2 class="card-header h6 mb-0">Buchungen im Monatsverlauf</h2>
        <div class="card-body">
            <p v-if="!flow.months.length" class="mb-0 text-muted">Keine Buchungen für die Auswertung vorhanden.</p>
            <div v-else class="row">
                <div class="col-lg-8">
                    <div ref="chart"></div>
                </div>
                <div class="col-lg-4">
                    <p class="text-muted">{{ period }}</p>
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th scope="col">Buchungen</th>
                                <th scope="col" class="text-right">Gesamt</th>
                                <th scope="col" class="text-right">Ø pro Monat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="row in totals" :key="row.label">
                                <th scope="row">{{ row.label }}</th>
                                <td class="text-right text-nowrap">{{ money(row.amount) }}</td>
                                <td class="text-right text-nowrap">{{ money(row.average) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="current" class="small text-muted mb-0">
                        Laufender Monat: {{ money(current.inflow) }} Zuflüsse, {{ money(current.outflow) }} Abflüsse.
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>

<script>
    import Highcharts from 'highcharts';
    import stock from 'highcharts/modules/stock';

    const monthFormat = new Intl.DateTimeFormat('de-DE', { month: 'short', year: 'numeric', timeZone: 'UTC' });
    const euro = new Intl.NumberFormat('de-DE', { style: 'currency', currency: 'EUR' });
    const timestamp = month => Date.parse(month + '-01T00:00:00Z');
    const chartPadding = 12 * 24 * 60 * 60 * 1000;
    const averageLines = [
        { key: 'inflow', label: 'Ø Zuflüsse', color: '#237db2', sign: 1 },
        { key: 'outflow', label: 'Ø Abflüsse', color: '#6750a4', sign: -1 },
    ];

    if (!Highcharts.stockChart) {
        stock(Highcharts);
    }

    export default {
        props: ['flow'],
        data() {
            return { range: null };
        },
        computed: {
            current() {
                return this.flow.months.find(month => month.month === this.flow.current_month);
            },
            selected() {
                if (!this.range) return [];
                return this.flow.months.filter(month => {
                    const time = timestamp(month.month);
                    return time >= this.range.min && time <= this.range.max;
                });
            },
            period() {
                const count = this.selected.length;
                if (!count) return 'Kein Monat ausgewählt.';
                const first = monthFormat.format(timestamp(this.selected[0].month));
                const last = monthFormat.format(timestamp(this.selected[count - 1].month));
                return count === 1 ? first : first + ' – ' + last + ' · ' + count + ' Monate';
            },
            totals() {
                const sum = this.selected.reduce((total, month) => ({
                    inflow: total.inflow + month.inflow,
                    outflow: total.outflow + month.outflow,
                    dividends: total.dividends + month.dividends,
                }), { inflow: 0, outflow: 0, dividends: 0 });
                const rows = [
                    ['Zuflüsse', sum.inflow],
                    ['Davon Dividenden (netto)', sum.dividends],
                    ['Abflüsse', sum.outflow],
                    ['Bilanz', sum.inflow - sum.outflow],
                ];
                return rows.map(([label, amount]) => ({
                    label,
                    amount,
                    average: this.selected.length ? amount / this.selected.length : null,
                }));
            },
        },
        mounted() {
            this.renderChart();
        },
        beforeDestroy() {
            if (this.chart) this.chart.destroy();
        },
        watch: {
            flow() {
                this.$nextTick(this.renderChart);
            },
        },
        methods: {
            money(cents) {
                return cents === null ? '–' : euro.format(cents / 100);
            },
            showRange(min, max) {
                this.range = { min, max };
                if (!this.chart) return;

                const axis = this.chart.yAxis[0];
                averageLines.forEach(series => {
                    axis.removePlotLine(series.key);
                    if (!this.selected.length) return;
                    const average = this.selected.reduce((sum, month) => sum + month[series.key], 0) / this.selected.length;
                    axis.addPlotLine({
                        id: series.key,
                        value: series.sign * average / 100,
                        color: series.color,
                        dashStyle: 'Dash',
                        width: 1,
                        zIndex: 4,
                        label: { text: series.label },
                    });
                });
            },
            renderChart() {
                if (this.chart) this.chart.destroy();
                this.chart = null;
                if (!this.flow.months.length) return;

                const complete = this.flow.months.filter(month => month.month >= this.flow.default_from && month.month < this.flow.current_month);
                const initial = complete.length ? complete : this.flow.months.slice(-1);
                const min = timestamp(initial[0].month) - chartPadding;
                const max = timestamp(initial[initial.length - 1].month) + chartPadding;
                const points = value => this.flow.months.map(month => [timestamp(month.month), value(month) / 100]);
                const component = this;
                this.chart = Highcharts.stockChart(this.$refs.chart, {
                    chart: { height: 360, style: { fontFamily: 'inherit' }, zoomType: 'x' },
                    title: { text: null },
                    rangeSelector: { enabled: false },
                    legend: { enabled: true },
                    xAxis: {
                        ordinal: false, min, max, minRange: 1,
                        labels: { formatter() { return monthFormat.format(this.value); } },
                        events: { afterSetExtremes(event) { component.showRange(event.min, event.max); } },
                    },
                    yAxis: { opposite: false, title: { text: 'Euro' } },
                    navigator: {
                        height: 38,
                        adaptToUpdatedData: false,
                        xAxis: { ordinal: false },
                        yAxis: {
                            plotLines: [{ value: 0, color: '#adb5bd', width: 1, zIndex: 2 }],
                        },
                        series: {
                            type: 'column',
                            data: points(month => month.inflow - month.outflow),
                            threshold: 0,
                            color: '#16966b',
                            negativeColor: '#cb5348',
                            dataGrouping: { enabled: false },
                        },
                    },
                    scrollbar: { liveRedraw: false },
                    plotOptions: { series: { dataGrouping: { enabled: false }, marker: { enabled: true } } },
                    tooltip: { shared: true, xDateFormat: '%m.%Y', valueDecimals: 2, valueSuffix: ' €' },
                    series: [
                        { name: 'Bilanz', type: 'column', data: points(month => month.inflow - month.outflow), color: '#16966b', negativeColor: '#cb5348', showInNavigator: false },
                        {
                            name: 'Zuflüsse',
                            type: 'line',
                            data: this.flow.months.map(month => ({
                                x: timestamp(month.month),
                                y: month.inflow / 100,
                                dividendInflow: month.dividend_inflow,
                                otherInflow: month.inflow - month.dividend_inflow,
                            })),
                            color: '#237db2',
                            showInNavigator: false,
                            tooltip: {
                                pointFormatter() {
                                    return '<span style="color:' + this.color + '">●</span> Zuflüsse: <b>'
                                        + euro.format(this.y) + '</b><br/>'
                                        + 'Davon Dividenden: <b>' + euro.format(this.options.dividendInflow / 100) + '</b><br/>'
                                        + 'Übrige Zuflüsse: <b>' + euro.format(this.options.otherInflow / 100) + '</b><br/>';
                                },
                            },
                        },
                        { name: 'Abflüsse', type: 'line', data: points(month => -month.outflow), color: '#6750a4', showInNavigator: false },
                    ],
                });
                const range = this.chart.xAxis[0].getExtremes();
                this.showRange(range.min, range.max);
            },
        },
    };
</script>
