<template>
  <div class="monitor" v-loading="loading && !snapshot">
    <el-card shadow="never">
      <div class="toolbar">
        <div class="heading">
          <h2>服务监控</h2>
          <span v-if="snapshot">{{ snapshot.php.os }}{{ snapshot.container ? ' · 容器环境' : '' }}</span>
        </div>
        <div class="actions">
          <span v-if="snapshot">更新于 {{ latest.time }}</span>
          <label>每 10 秒刷新 <el-switch v-model="automatic" size="small" aria-label="自动刷新" /></label>
          <el-button :icon="Refresh" :loading="loading" @click="refresh">刷新</el-button>
        </div>
      </div>
      <el-alert
        v-if="failed"
        type="warning"
        :closable="false"
        show-icon
        class="error"
        :title="snapshot ? '刷新失败，以下保留上次采集的数据' : '服务监控数据获取失败，请检查权限或稍后刷新'"
      />
      <div v-if="snapshot" class="resources">
        <div v-for="item in resources" :key="item.title" class="resource">
          <div>
            <div class="resource-title">{{ item.title }}</div>
            <div class="reading" :class="{ muted: item.value === unsupported || item.value === sampling }">
              {{ item.value }}
            </div>
            <div class="note" :title="item.tip">{{ item.note }}</div>
          </div>
          <div class="indicator" :class="{ inactive: item.ratio == null }">
            <el-progress
              v-if="item.ratio != null"
              type="circle"
              :width="68"
              :stroke-width="6"
              :show-text="false"
              :percentage="item.ratio"
              :color="usageColor(item.ratio)"
            />
            <el-icon :size="22"><component :is="item.icon" /></el-icon>
          </div>
        </div>
      </div>
    </el-card>
    <template v-if="snapshot">
      <div class="charts">
        <trend-chart :points="points" :pending="cpuPending" />
        <trend-chart :points="points" network :pending="!!snapshot.network && latest.received == null" />
      </div>
      <el-card shadow="never">
        <h3>服务状态</h3>
        <el-table :data="services" row-key="name">
          <el-table-column label="服务名称" min-width="100">
            <template #default="{ row }">
              <div class="service-name">
                <el-icon :size="16"><component :is="row.icon" /></el-icon>{{ row.name }}
              </div>
            </template>
          </el-table-column>
          <el-table-column label="运行状态" min-width="120">
            <template #default="{ row }">
              <span class="status" :class="row.state">{{ row.status }}</span>
            </template>
          </el-table-column>
          <el-table-column label="运行信息" min-width="510">
            <template #default="{ row }">
              <div class="details">
                <span v-for="(value, label) in row.details" :key="label">
                  {{ label }} <b>{{ value ?? unsupported }}</b>
                </span>
              </div>
            </template>
          </el-table-column>
        </el-table>
      </el-card>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onActivated, onDeactivated, onBeforeUnmount, watch } from 'vue';
import { Box, Coin, Connection, Cpu, Files, MessageBox, Platform, Refresh, Timer } from '@element-plus/icons-vue';
import dayjs from 'dayjs';
import { getServiceMonitor } from '@/api/system';
import TrendChart from './TrendChart.vue';
import { bytes, duration, percent, sample, sampling, unsupported } from './metrics';

defineOptions({ name: 'system_monitor' });

const snapshot = ref(null);
const points = ref([]);
const latest = computed(() => points.value[points.value.length - 1]);
const automatic = ref(true);
const loading = ref(false);
const failed = ref(false);
const cpuPending = computed(() => snapshot.value.cpu?.total != null && latest.value.cpu == null);

function usageColor(value) {
  const color = value >= 90 ? 'danger' : value >= 80 ? 'warning' : 'primary';
  return 'var(--prev-color-' + color + ')';
}

function storage(title, icon, data) {
  const ratio = percent(data?.used, data?.total);
  const value = ratio != null ? ratio + '%' : bytes(data?.used);
  let note = '';
  if (ratio != null) {
    note = '可用 ' + bytes(Math.max(0, data.total - data.used)) + ' / 共 ' + bytes(data.total);
  } else if (data?.used != null) {
    note = data.total === 0 ? '未设置内存上限' : '已用内存';
  }
  const tip = ratio != null ? '已用 ' + bytes(data.used) + '，' + note : '';
  return { title, icon, ratio, value, note, tip };
}

const resources = computed(() => {
  const { cpu, memory, disk, redis, container } = snapshot.value;
  const ratio = latest.value.cpu;
  const load = cpu?.load?.map((v) => v.toFixed(2)).join(' / ');
  return [
    {
      title: 'CPU 使用率' + (cpu?.cores ? ' · ' + Number(cpu.cores.toFixed(2)) + ' 核' : ''),
      icon: Cpu,
      ratio,
      value: ratio != null ? ratio + '%' : cpuPending.value ? sampling : unsupported,
      note: load ? '负载 ' + load : '',
      tip: load ? '最近 1、5、15 分钟的平均负载' : '',
    },
    storage(container ? '容器内存' : '服务器内存', Files, memory),
    storage('站点磁盘', Coin, disk),
    storage('Redis 内存', Box, redis),
  ];
});

function service(name, icon, data, details) {
  return { name, icon, status: data ? '正常' : unsupported, state: data ? 'ok' : '', details: data ? details : {} };
}

function heartbeat(name, icon, beat, ttl, enabled = true) {
  if (!enabled) return { name, icon, state: '', status: '未开启', details: {} };
  if (beat === 0) return { name, icon, state: 'idle', status: '未启动', details: { 最近心跳: '暂无记录' } };
  if (beat == null) return service(name, icon, null);
  const age = snapshot.value.timestamp - beat;
  return {
    name,
    icon,
    state: age > ttl ? 'timeout' : 'ok',
    status: age > ttl ? '心跳超时' : '正常',
    details: { 最近心跳: dayjs(beat * 1000).format('YYYY-MM-DD HH:mm:ss'), 距采集时间: duration(age) },
  };
}

const services = computed(() => {
  const { php, mysql, redis, heartbeat: beats } = snapshot.value;
  return [
    service('MySQL', Coin, mysql, {
      版本: mysql?.version,
      当前连接: mysql?.connections,
      慢查询次数: mysql?.slow_queries,
      运行时长: duration(mysql?.uptime),
    }),
    service('Redis', Box, redis, {
      已用内存: bytes(redis?.used),
      连接数: redis?.clients,
      每秒操作数: redis?.ops,
      命中率: redis?.hit_rate != null ? redis.hit_rate + '%' : unsupported,
    }),
    service('PHP', Platform, php, {
      版本: php.version,
      内存限制: php.memory_limit === '-1' ? '无限制' : php.memory_limit,
      上传限制: php.upload_limit,
      已加载扩展: php.extensions.join('、') || unsupported,
    }),
    heartbeat('消息队列', MessageBox, beats.queue, 180, snapshot.value.queue_open !== 0),
    heartbeat('定时任务', Timer, beats.timer, 90),
    heartbeat('长连接', Connection, beats.workerman, 90),
  ];
});

let timer;
let active = false;
async function refresh() {
  if (!active || document.hidden || loading.value) return;
  loading.value = true;
  try {
    const { data } = await getServiceMonitor();
    if (!active) return;
    failed.value = false;
    if (data.timestamp === snapshot.value?.timestamp) return;
    points.value = [...points.value.slice(-59), sample(data, snapshot.value)];
    snapshot.value = data;
  } catch {
    failed.value = true;
  } finally {
    loading.value = false;
  }
}

function schedule() {
  clearInterval(timer);
  if (active && automatic.value && !document.hidden) {
    refresh();
    timer = setInterval(refresh, 10000);
  }
}
function start() {
  if (active) return;
  active = true;
  document.addEventListener('visibilitychange', schedule);
  schedule();
}
function stop() {
  active = false;
  clearInterval(timer);
  document.removeEventListener('visibilitychange', schedule);
}
watch(automatic, schedule);
onMounted(start);
onActivated(start);
onDeactivated(stop);
onBeforeUnmount(stop);
</script>

<style scoped lang="scss">
.monitor {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 16px;
  min-height: 120px;
  font-size: 12px;
  font-variant-numeric: tabular-nums;
  color: var(--prev-color-text-regular);
  container-type: inline-size;
  h2,
  h3 {
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
  h2 {
    font-size: 18px;
  }
  h3 {
    font-size: 14px;
    margin-bottom: 16px;
  }
}
.toolbar,
.heading,
.actions,
.actions label,
.resource,
.service-name,
.status {
  display: flex;
  align-items: center;
  gap: 10px;
}
.toolbar,
.resource {
  justify-content: space-between;
}
.toolbar,
.actions {
  flex-wrap: wrap;
}
.actions,
.heading span,
.note,
.status {
  color: var(--prev-color-text-secondary);
}
.actions {
  gap: 16px;
}
.error {
  margin-top: 14px;
}
.resources,
.charts {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}
.resources {
  margin-top: 20px;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 0;
}
.resource {
  padding: 0 20px;
  border-left: 1px solid var(--prev-border-color-lighter);
  &:first-child {
    padding-left: 0;
    border: 0;
  }
  &:last-child {
    padding-right: 0;
  }
}
.resource-title {
  color: var(--prev-color-text-primary);
  font-size: 14px;
}
.reading {
  color: var(--prev-color-text-regular);
  font-size: 26px;
  font-weight: 600;
  line-height: 38px;
  margin: 4px 0;
  &.muted {
    color: var(--prev-color-text-secondary);
    font-size: 14px;
    font-weight: 400;
  }
}
.note {
  min-height: 18px;
  line-height: 18px;
}
.indicator {
  flex: none;
  display: grid;
  place-items: center;
  width: 68px;
  height: 68px;
  position: relative;
  color: var(--prev-color-text-primary);
  .el-icon {
    position: absolute;
  }
  &.inactive {
    background: var(--prev-bg-color);
    color: var(--prev-color-text-secondary);
    border-radius: 50%;
  }
}
.service-name .el-icon {
  color: var(--prev-color-primary);
}
.status {
  gap: 7px;
  &::before {
    content: '';
    height: 7px;
    width: 7px;
    background: currentColor;
    border-radius: 50%;
  }
  &.ok {
    color: var(--prev-color-success);
  }
  &.idle {
    color: var(--prev-color-warning);
  }
  &.timeout {
    color: var(--prev-color-danger);
  }
}
.details {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  align-items: center;
  width: 86%;
  gap: 6px 8px;
  padding: 6px 0;
  color: var(--prev-color-text-primary);
  span {
    text-wrap: balance;
  }
  b {
    margin-left: 4px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
}
@container (min-width: 1060px) {
  .details {
    min-width: min(100%, 680px);
    grid-template-columns: minmax(120px, 1fr) repeat(2, minmax(0, 1fr)) minmax(350px, 1fr);
    &:has(> span:nth-child(2):last-child) > span {
      grid-column: span 2;
    }
  }
}
@container (max-width: 1120px) {
  .resources {
    grid-template-columns: repeat(2, minmax(0, 1fr));
    row-gap: 20px;
  }
  .resource:nth-child(odd) {
    padding-left: 0;
    border: 0;
  }
  .resource:nth-child(even) {
    padding-right: 0;
  }
}
@container (max-width: 820px) {
  .charts {
    grid-template-columns: minmax(0, 1fr);
  }
}
@container (max-width: 560px) {
  .resources {
    grid-template-columns: minmax(0, 1fr);
  }
  .resources .resource {
    border: 0;
    padding: 0;
  }
}
</style>
