import dayjs from 'dayjs';

export const unsupported = '当前环境不支持';
export const sampling = '采集中';

export function bytes(value) {
  if (value == null) return unsupported;
  const units = ['B', 'KB', 'MB', 'GB', 'TB', 'PB'];
  let unit = 0;
  while (value >= 1024 && unit < units.length - 1) {
    value /= 1024;
    unit++;
  }
  return Number(value.toFixed(2)) + ' ' + units[unit];
}

export function percent(used, total) {
  return used != null && total > 0 ? Math.min(100, Math.max(0, Math.round((used / total) * 1000) / 10)) : null;
}

function delta(value, previous) {
  return value != null && previous != null && value >= previous ? value - previous : null;
}

// 读取累计值的差量，不把首个采样、计数器重置或缓存命中当成负载为零。
export function sample(current, previous) {
  const seconds = current.timestamp - previous?.timestamp;
  const cpu = current.cpu;
  const busy = delta(cpu?.busy, previous?.cpu?.busy);
  const total = delta(cpu?.total, previous?.cpu?.total);
  const rate = (key) => {
    const change = delta(current.network?.[key], previous?.network?.[key]);
    return change != null && seconds > 0 ? change / seconds : null;
  };
  return {
    time: dayjs(current.timestamp * 1000).format('HH:mm:ss'),
    cpu: percent(busy, total),
    memory: percent(current.memory?.used, current.memory?.total),
    received: rate('received'),
    sent: rate('sent'),
  };
}

export function duration(seconds) {
  if (seconds == null) return unsupported;
  if (seconds >= 86400) return Math.floor(seconds / 86400) + ' 天 ' + Math.floor((seconds % 86400) / 3600) + ' 小时';
  if (seconds >= 3600) return Math.floor(seconds / 3600) + ' 小时 ' + Math.floor((seconds % 3600) / 60) + ' 分钟';
  return seconds >= 60 ? Math.floor(seconds / 60) + ' 分钟' : seconds + ' 秒';
}
