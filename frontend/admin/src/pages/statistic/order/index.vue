<template>
  <div v-loading="spinShow">
    <el-card :bordered="false" shadow="never" class="ivu-mb-16">
      <div class="acea-row row-middle">
        <span class="label_text">时间选择：</span>
        <date-range-picker
          width="250px"
          clearable
          v-model="timeVal"
          :editable="false"
          @change="onchangeTime"
          format="YYYY/MM/DD"
          value-format="YYYY/MM/DD"
          class="mr20"
        ></date-range-picker>
      </div>
    </el-card>
    <cards-data :cardLists="cardLists" v-if="cardLists.length >= 0"></cards-data>
    <el-card class="ivu-mb-16" :bordered="false" shadow="never">
      <div class="trend-head">
        <div class="panel-title acea-row row-middle">
          <span class="panel-icon">
            <el-icon :size="16"><DataAnalysis /></el-icon>
          </span>
          <h4>营业趋势</h4>
        </div>
      </div>
      <echarts-new v-if="optionData" :option-data="optionData" :styles="trendChartStyles" />
    </el-card>
    <div class="code-row-bg">
      <el-card :bordered="false" shadow="never" class="ivu-mt">
        <div class="acea-row row-between-wrapper">
          <h4 class="statics-header-title">订单来源分析</h4>
          <div class="change-style" @click="echartLeft = !echartLeft">切换样式</div>
        </div>
        <div v-if="echartLeft" class="analysis-body">
          <div class="analysis-chart">
            <echarts-new v-if="channelOption" :option-data="channelOption" :styles="analysisChartStyles" />
            <div class="analysis-center">
              <div class="analysis-center__num">{{ channelTotal }}</div>
              <div class="analysis-center__label">订单总数</div>
            </div>
          </div>
          <div class="analysis-legend">
            <div v-for="item in channelStats" :key="item.name" class="analysis-legend__item">
              <span class="analysis-legend__dot" :style="{ background: item.color }"></span>
              <div class="analysis-legend__main">
                <div class="analysis-legend__name">{{ item.name }}</div>
                <div class="analysis-legend__meta">
                  <span>{{ item.displayValue }} 单</span>
                  <span>{{ item.percent }}%</span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="ech-box" v-else>
          <el-table
            v-show="!echartLeft"
            ref="selection"
            :data="tabList"
            v-loading="loading"
            empty-text="暂无数据"
            highlight-current-row
          >
            <el-table-column type="index" label="序号" width="80"> </el-table-column>
            <el-table-column label="来源" min-width="80">
              <template #default="scope">
                <span>{{ scope.row.name }}</span>
              </template>
            </el-table-column>
            <el-table-column label="订单数" min-width="130">
              <template #default="scope">
                <span>{{ scope.row.value }}</span>
              </template>
            </el-table-column>
            <el-table-column label="占比率" min-width="130">
              <template #default="scope">
                <div class="percent-box">
                  <div class="line">
                    <div class="bg"></div>
                    <div class="percent" :style="'width:' + scope.row.percent + '%;'"></div>
                  </div>
                  <div class="num">{{ scope.row.percent }}%</div>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </div>
      </el-card>
      <el-card :bordered="false" shadow="never" class="ivu-mt">
        <div class="acea-row row-between-wrapper">
          <h4 class="statics-header-title">订单类型分析</h4>
          <div class="change-style" @click="echartRight = !echartRight">切换样式</div>
        </div>
        <div v-if="echartRight" class="analysis-body">
          <div class="analysis-chart">
            <echarts-new v-if="typeOption" :option-data="typeOption" :styles="analysisChartStyles" />
            <div class="analysis-center">
              <div class="analysis-center__num">{{ typeTotal }}</div>
              <div class="analysis-center__label">订单总额</div>
            </div>
          </div>
          <div class="analysis-legend">
            <div v-for="item in typeStats" :key="item.name" class="analysis-legend__item">
              <span class="analysis-legend__dot" :style="{ background: item.color }"></span>
              <div class="analysis-legend__main">
                <div class="analysis-legend__name">{{ item.name }}</div>
                <div class="analysis-legend__meta">
                  <span>{{ item.displayValue }} 元</span>
                  <span>{{ item.percent }}%</span>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="ech-box" v-else>
          <el-table
            v-show="!echartRight"
            ref="selection"
            :data="tabList2"
            v-loading="loading2"
            empty-text="暂无数据"
            highlight-current-row
          >
            <el-table-column type="index" label="序号" width="80"> </el-table-column>
            <el-table-column label="来源" min-width="80">
              <template #default="scope">
                <span>{{ scope.row.name }}</span>
              </template>
            </el-table-column>
            <el-table-column label="金额" min-width="130">
              <template #default="scope">
                <span>{{ scope.row.value }}</span>
              </template>
            </el-table-column>
            <el-table-column label="占比率" min-width="130">
              <template #default="scope">
                <div class="percent-box">
                  <div class="line">
                    <div class="bg"></div>
                    <div class="percent" :style="'width:' + scope.row.percent + '%;'"></div>
                  </div>
                  <div class="num">{{ scope.row.percent }}%</div>
                </div>
              </template>
            </el-table-column>
          </el-table>
        </div>
      </el-card>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { ElMessage } from 'element-plus';
import cardsData from '@/components/cards/cards';
import echartsNew from '@/components/echartsNew/index';
import * as echarts from '@/libs/echarts';
import {
  getBasic as getBasicApi,
  getTrend as getTrendApi,
  getChannel as getChannelApi,
  getType as getTypeApi,
} from '@/api/statistic';
import { formatDate } from '@/utils/validate';

defineOptions({ name: 'index' });

const timeVal = ref([]);
const trendChartStyles = { width: '100%', height: '320px' };
const infoList = ref({});
const infoList2 = ref({});
const channelStats = ref([]);
const typeStats = ref([]);
const channelOption = ref(null);
const typeOption = ref(null);
const analysisChartStyles = { width: '100%', height: '220px' };
const analysisColors = ['#5B8FF9', '#B37FEB', '#5AD8A6', '#F6BD16', '#E8684A'];
const channelTotal = ref(0);
const typeTotal = ref(0);
const echartLeft = ref(true);
const echartRight = ref(true);
const loading = ref(false);
const loading2 = ref(false);
const formValidate = ref({
  time: '',
});
const cardLists = ref([
  {
    col: 6,
    count: 0,
    name: '订单量',
    className: 'icondingdanliang',
  },
  {
    col: 6,
    count: 0,
    name: '订单销售额',
    className: 'icondingdanjine',
  },
  {
    col: 6,
    count: 0,
    name: '退款订单数',
    className: 'icontuikuandingdanliang',
  },
  {
    col: 6,
    count: 0,
    name: '退款金额',
    className: 'icontuikuanjine',
  },
]);
const optionData = ref({});
const spinShow = ref(false);
const tabList = ref([]);
const tabList2 = ref([]);

// created
const end = new Date();
const start = new Date();
start.setTime(start.setTime(new Date(new Date().getFullYear(), new Date().getMonth(), new Date().getDate() - 29)));
timeVal.value = [formatDate(start, 'yyyy/MM/dd'), formatDate(end, 'yyyy/MM/dd')];
formValidate.value.time = timeVal.value.join('-');
onInit();

function onInit() {
  getBasic();
  getTrend();
  getChannel();
  getType();
}
function onSelectDate(e) {
  formValidate.value.time = e;
  onInit();
}
function timeG(dd) {
  var d = new Date(dd);
  var datetime =
    d.getFullYear() +
    '-' +
    (d.getMonth() + 1) +
    '-' +
    d.getDate() +
    ' ' +
    d.getHours() +
    ':' +
    d.getMinutes() +
    ':' +
    d.getSeconds();
  return datetime;
}
function getBasic() {
  getBasicApi(formValidate.value).then((res) => {
    let arr = ['pay_count', 'pay_price', 'refund_count', 'refund_price'];
    cardLists.value.map((i, index) => {
      i.count = res.data[arr[index]];
    });
  });
}
function getChannel() {
  loading.value = true;
  getChannelApi(formValidate.value).then((res) => {
    infoList.value = res.data;
    tabList.value = res.data.list;
    channelStats.value = buildAnalysisStats(res.data.bing_data || tabList.value);
    channelTotal.value = channelStats.value.reduce((sum, item) => sum + item.value, 0);
    channelOption.value = buildAnalysisOption(channelStats.value, '单');
    loading.value = false;
  });
}
function getType() {
  loading2.value = true;
  getTypeApi(formValidate.value).then((res) => {
    infoList2.value = res.data;
    tabList2.value = res.data.list;
    typeStats.value = buildAnalysisStats(res.data.bing_data || tabList2.value);
    typeTotal.value = typeStats.value.reduce((sum, item) => sum + item.value, 0);
    typeOption.value = buildAnalysisOption(typeStats.value, '元');
    loading2.value = false;
  });
}
function buildAnalysisStats(rows) {
  const stats = (rows || []).map((item, index) => ({
    name: item.name,
    value: Number(item.value) || 0,
    displayValue: item.value,
    color: item.itemStyle?.color || analysisColors[index % analysisColors.length],
  }));
  const total = stats.reduce((sum, item) => sum + item.value, 0);
  return stats.map((item) => ({
    ...item,
    percent: total ? Math.round((item.value / total) * 1000) / 10 : 0,
  }));
}
function buildAnalysisOption(stats, unit) {
  const hasValue = stats.some((item) => item.value > 0);
  const data = hasValue ? stats.filter((item) => item.value > 0) : stats;
  const borderColor = getComputedStyle(document.documentElement).getPropertyValue('--prev-bg-white').trim() || '#fff';
  const ringColor =
    getComputedStyle(document.documentElement).getPropertyValue('--prev-border-color-extra-light').trim() || '#f2f6fc';

  return {
    color: data.map((item) => item.color),
    tooltip: {
      trigger: 'item',
      formatter: (params) => {
        if (!hasValue) return `${params.name}<br/>0 ${unit}（0%）`;
        return `${params.name}<br/>${params.value} ${unit}（${params.percent}%）`;
      },
    },
    series: [
      {
        type: 'pie',
        radius: ['58%', '78%'],
        center: ['50%', '50%'],
        avoidLabelOverlap: true,
        padAngle: 3,
        itemStyle: {
          borderRadius: 6,
          borderColor,
          borderWidth: 2,
        },
        label: { show: false },
        labelLine: { show: false },
        emphasis: {
          scale: true,
          scaleSize: 6,
          itemStyle: {
            shadowBlur: 12,
            shadowColor: 'rgba(0, 0, 0, 0.08)',
          },
        },
        data: data.map((item) => ({
          name: item.name,
          value: hasValue ? item.value : 1,
          itemStyle: {
            color: hasValue ? item.color : 'rgba(192, 196, 204, 0.35)',
          },
        })),
        silent: !hasValue,
      },
      {
        type: 'pie',
        radius: ['50%', '51%'],
        center: ['50%', '50%'],
        silent: true,
        label: { show: false },
        labelLine: { show: false },
        data: [{ value: 1, itemStyle: { color: ringColor } }],
      },
    ],
  };
}
function selectChange(e) {}
// 具体日期
function onchangeTime(e) {
  timeVal.value = e;
  formValidate.value.time = timeVal.value ? timeVal.value.join('-') : '';
  getBasic();
  getTrend();
  getChannel();
  getType();
}
// 统计图
function getTrend() {
  spinShow.value = true;
  getTrendApi(formValidate.value)
    .then((res) => {
      optionData.value = buildTrendOption(res.data || {});
      spinShow.value = false;
    })
    .catch((res) => {
      ElMessage.error(res.msg);
      spinShow.value = false;
    });
}

function token(name, fallback) {
  const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  return value || fallback;
}

function hexToRgba(hex, alpha) {
  const raw = String(hex || '').replace('#', '');
  const full =
    raw.length === 3
      ? raw
          .split('')
          .map((item) => item + item)
          .join('')
      : raw;
  if (full.length !== 6) return `rgba(2, 86, 255, ${alpha})`;
  const num = parseInt(full, 16);
  return `rgba(${(num >> 16) & 255}, ${(num >> 8) & 255}, ${num & 255}, ${alpha})`;
}

function seriesMax(list, type) {
  return (list || [])
    .filter((item) => item.type === type)
    .reduce((max, item) => Math.max(max, ...(item.data || []).map((value) => Number(value) || 0)), 0);
}

function buildTrendSeries(list, colors) {
  const colorMap = {
    订单金额: colors.primary,
    订单量: colors.count,
    退款金额: colors.refund,
    退款订单量: colors.refundCount,
  };
  return (list || []).map((item) => {
    const isAmount = item.name === '订单金额' || item.name === '退款金额';
    const color = colorMap[item.name] || colors.primary;
    if (isAmount) {
      return {
        ...item,
        type: 'bar',
        yAxisIndex: 0,
        barMaxWidth: 22,
        barGap: '40%',
        itemStyle: {
          borderRadius: [4, 4, 0, 0],
          color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
            { offset: 0, color },
            { offset: 1, color: hexToRgba(color, 0.35) },
          ]),
        },
        emphasis: { focus: 'series' },
      };
    }
    return {
      ...item,
      type: 'line',
      yAxisIndex: 1,
      smooth: true,
      showSymbol: false,
      symbol: 'circle',
      symbolSize: 6,
      lineStyle: {
        width: 2.5,
        color,
      },
      itemStyle: {
        color,
      },
      areaStyle: {
        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
          { offset: 0, color: hexToRgba(color, 0.18) },
          { offset: 1, color: hexToRgba(color, 0.02) },
        ]),
      },
      emphasis: { focus: 'series' },
    };
  });
}

function buildTrendOption(data) {
  const primary = token('--prev-color-primary', '#0256FF');
  const success = token('--el-color-success', '#67c23a');
  const warning = token('--el-color-warning', '#e6a23c');
  const danger = token('--el-color-danger', '#f56c6c');
  const textSecondary = token('--prev-color-text-secondary', '#909399');
  const border = token('--prev-border-color-extra-light', '#f2f6fc');
  const list = data.series || [];
  const xAxis = data.xAxis || [];
  const interval = xAxis.length > 14 ? Math.ceil(xAxis.length / 7) - 1 : 0;
  const series = buildTrendSeries(list, {
    primary,
    refund: warning,
    count: success,
    refundCount: danger,
  });
  const amountMax = seriesMax(series, 'bar');
  const countMax = seriesMax(series, 'line');

  return {
    color: [primary, success, warning, danger],
    tooltip: {
      trigger: 'axis',
      axisPointer: {
        type: 'shadow',
        shadowStyle: { color: hexToRgba(primary, 0.06) },
      },
    },
    legend: {
      top: 0,
      left: 'center',
      itemWidth: 10,
      itemHeight: 10,
      icon: 'roundRect',
      textStyle: {
        color: textSecondary,
        fontSize: 12,
      },
      data: list.map((item) => item.name),
    },
    grid: {
      left: 8,
      right: 12,
      top: 48,
      bottom: 4,
      containLabel: true,
    },
    xAxis: {
      type: 'category',
      boundaryGap: true,
      data: xAxis,
      axisLine: {
        lineStyle: { color: border },
      },
      axisTick: { show: false },
      axisLabel: {
        color: textSecondary,
        fontSize: 11,
        interval,
        rotate: 0,
        hideOverlap: true,
        margin: 12,
      },
    },
    yAxis: [
      {
        type: 'value',
        name: '金额',
        min: 0,
        max: amountMax > 0 ? undefined : 5,
        splitNumber: 5,
        nameTextStyle: { color: textSecondary, fontSize: 11, padding: [0, 0, 4, 0] },
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: { color: textSecondary, fontSize: 11 },
        splitLine: {
          lineStyle: {
            color: border,
            type: 'dashed',
          },
        },
      },
      {
        type: 'value',
        name: '数量',
        min: 0,
        max: countMax > 0 ? undefined : 5,
        minInterval: 1,
        splitNumber: 5,
        nameTextStyle: { color: textSecondary, fontSize: 11, padding: [0, 0, 4, 0] },
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: { color: textSecondary, fontSize: 11 },
        splitLine: { show: false },
      },
    ],
    series,
  };
}
</script>

<style scoped>
.cl {
  margin-right: 20px;
}
.code-row-bg {
  display: flex;
  align-items: stretch;
  gap: 16px;
}
.trend-head {
  margin-bottom: 14px;
}
.panel-title {
  h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
}
.panel-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  margin-right: 8px;
  border-radius: 6px;
  color: var(--prev-color-primary);
  background: var(--prev-color-primary-light-9);
}
.code-row-bg .ivu-mt {
  flex: 1;
  min-width: 0;
  width: auto;
  /* .ivu-mt 的全局 margin-top 只作用于第二张卡，导致左右卡片顶部错位 */
  margin-top: 0 !important;
}
.ech-box {
  margin-top: 10px;
}
.analysis-body {
  display: grid;
  grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
  gap: 8px 12px;
  align-items: center;
  min-height: 240px;
  margin-top: 10px;
}
.analysis-chart {
  position: relative;
  min-width: 0;
}
.analysis-center {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  text-align: center;
  pointer-events: none;
}
.analysis-center__num {
  font-size: 28px;
  font-weight: 600;
  line-height: 34px;
  color: var(--prev-color-text-regular);
}
.analysis-center__label {
  margin-top: 2px;
  font-size: 12px;
  color: var(--prev-color-text-secondary);
}
.analysis-legend {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
}
.analysis-legend__item {
  display: flex;
  align-items: flex-start;
  gap: 8px;
}
.analysis-legend__dot {
  flex: none;
  width: 8px;
  height: 8px;
  margin-top: 5px;
  border-radius: 50%;
}
.analysis-legend__main {
  flex: 1;
  min-width: 0;
}
.analysis-legend__name {
  font-size: 13px;
  line-height: 18px;
  color: var(--prev-color-text-regular);
}
.analysis-legend__meta {
  display: flex;
  justify-content: space-between;
  gap: 8px;
  margin-top: 2px;
  font-size: 12px;
  color: var(--prev-color-text-secondary);
}
.change-style {
  border: 1px solid var(--prev-border-color-base, #dcdfe6);
  border-radius: 15px;
  padding: 0 10px;
  cursor: pointer;
  color: var(--prev-color-text-regular, #606266);
}
.percent-box {
  display: flex;
  align-items: center;
  gap: 8px;
}
.line {
  flex: 1;
  min-width: 40px;
  height: 8px;
  border-radius: 8px;
  background-color: #f2f2f2;
  overflow: hidden;
}
.bg {
  display: none;
}
.percent {
  height: 100%;
  border-radius: 8px;
  background-color: var(--prev-color-primary);
}
.num {
  flex: 0 0 52px;
  width: 52px;
  margin: 0;
  text-align: right;
  white-space: nowrap;
  color: var(--prev-color-text-regular, #606266);
  font-size: 12px;
}
@media (max-width: 1200px) {
  .code-row-bg {
    flex-wrap: wrap;
  }
  .code-row-bg .ivu-mt {
    flex-basis: 100%;
  }
}
@media (max-width: 576px) {
  .analysis-body {
    grid-template-columns: 1fr;
  }
}
</style>
