<template>
  <el-card shadow="never" class="trend">
    <div class="trend-heading">
      <h3>{{ network ? '网络速率' : '资源使用率' }}</h3>
      <div v-if="hasData" class="legend">
        <span v-for="item in series" :key="item.key">
          <i :style="{ background: item.color }"></i>{{ item.name }}
          <b>{{ format(points[points.length - 1][item.key]) }}</b>
        </span>
      </div>
    </div>
    <div v-if="hasData" ref="container" class="chart">
      <echarts-new ref="chart" :option-data="options" :styles="{ height: '100%', width: '100%' }" />
    </div>
    <div v-else class="chart placeholder">
      <el-icon :size="34"><DataLine /></el-icon>
      {{ pending ? '等待下一次采样' : unsupported }}
    </div>
  </el-card>
</template>

<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { DataLine } from '@element-plus/icons-vue';
import EchartsNew from '@/components/echartsNew/index.vue';
import { useThemeConfigStore } from '@/store/module/themeConfig';
import { bytes, sampling, unsupported } from './metrics';

const props = defineProps({
  points: { type: Array, required: true },
  network: Boolean,
  pending: Boolean,
});
const chart = ref(null);
const container = ref(null);
const theme = useThemeConfigStore();
const colors = ref({});
watch(
  () => [theme.themeConfig.primary, theme.themeConfig.isIsDark],
  () => {
    const styles = getComputedStyle(document.documentElement);
    const token = (name) => styles.getPropertyValue('--prev-' + name).trim();
    colors.value = {
      primary: token('color-primary'),
      success: token('color-success'),
      text: token('color-text-secondary'),
      border: token('border-color-lighter'),
    };
  },
  { immediate: true, flush: 'post' },
);

const series = computed(() => [
  { name: props.network ? '下行' : 'CPU', key: props.network ? 'received' : 'cpu', color: colors.value.primary },
  { name: props.network ? '上行' : '内存', key: props.network ? 'sent' : 'memory', color: colors.value.success },
]);
const hasData = computed(() => props.points.some((p) => series.value.some((item) => p[item.key] != null)));
function format(value) {
  if (value == null) return props.pending ? sampling : unsupported;
  return props.network ? bytes(value) + '/s' : value + '%';
}

const options = computed(() => ({
  animation: false,
  grid: { left: 0, right: 30, top: 14, bottom: 0, containLabel: true },
  tooltip: { trigger: 'axis', valueFormatter: format },
  xAxis: {
    type: 'category',
    data: props.points.map((p) => p.time),
    boundaryGap: props.points.length === 1,
    axisLabel: { color: colors.value.text, hideOverlap: true, margin: 14 },
    axisLine: { lineStyle: { color: colors.value.border } },
    axisTick: { show: false },
  },
  yAxis: {
    type: 'value',
    min: 0,
    max: props.network ? undefined : 100,
    interval: props.network ? undefined : 25,
    splitNumber: 4,
    axisLabel: { color: colors.value.text, formatter: format },
    splitLine: { lineStyle: { color: colors.value.border, type: 'dashed' } },
  },
  series: series.value.map((item) => ({
    type: 'line',
    name: item.name,
    data: props.points.map((p) => p[item.key]),
    symbol: 'circle',
    symbolSize: 6,
    showSymbol: props.points.length <= 12,
    itemStyle: { color: item.color },
    areaStyle: { opacity: 0.06 },
  })),
}));

// 侧栏收起、标签切回时，画布宽度会在窗口尺寸不变的情况下改变。
const observer = new ResizeObserver(() => chart.value?.wsFunc());
watch(container, (el) => {
  observer.disconnect();
  if (el) observer.observe(el);
});
onBeforeUnmount(() => observer.disconnect());
</script>

<style scoped lang="scss">
.trend-heading,
.legend,
.legend span,
.placeholder {
  display: flex;
  align-items: center;
}
.trend-heading {
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 10px;
  margin-bottom: 14px;
  h3 {
    font-size: 14px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
}
.legend {
  flex-wrap: wrap;
  gap: 12px;
  font-size: 12px;
  color: var(--prev-color-text-primary);
  span {
    gap: 5px;
  }
  i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
  }
  b {
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
}
.chart {
  height: 184px;
  > div {
    height: 100%;
  }
}
.placeholder {
  justify-content: center;
  flex-direction: column;
  gap: 10px;
  color: var(--prev-color-text-secondary);
  .el-icon {
    color: var(--prev-color-text-placeholder);
  }
}
</style>
