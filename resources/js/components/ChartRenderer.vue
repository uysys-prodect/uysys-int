<template>
    <div ref="chart" class="chart"></div>
</template>

<script>
import * as echarts from "echarts";

export default {
    props: ["chartSpec"],
    mounted() {
        this.renderChart();
    },
    watch: {
        chartSpec() {
            this.renderChart();
        },
    },
    methods: {
        renderChart() {
            const el = this.$refs.chart;
            if (!el || !this.chartSpec) return;

            const chart = echarts.init(el);
            chart.setOption(this.chartSpec);
        },
    },
};
</script>

<style>
.chart {
    width: 100%;
    height: 400px;
    margin-top: 20px;
    border: 1px solid #eee;
}
</style>
