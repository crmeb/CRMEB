import request from '@/libs/request';

export function mapDriverListApi() {
  return request({ url: 'driver/map/list', method: 'get' });
}

export function setMapDriverStatusApi(key, enabled) {
  return request({
    url: `driver/map/status/${encodeURIComponent(key)}`,
    method: 'put',
    data: { enabled: enabled ? 1 : 0 },
  });
}

export function mapDriverConfigApi(key) {
  return request({ url: `driver/map/config/${encodeURIComponent(key)}`, method: 'get' });
}

export function saveMapDriverConfigApi(key, data) {
  return request({ url: `driver/map/config/${encodeURIComponent(key)}`, method: 'post', data });
}
