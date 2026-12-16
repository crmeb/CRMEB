import request from '@/libs/request';

export function mapDriverListApi() {
  return request({ url: 'driver/map/list', method: 'get' });
}

export function mapDriverConfigApi(key) {
  return request({ url: `driver/map/config/${encodeURIComponent(key)}`, method: 'get' });
}

export function saveMapDriverConfigApi(key, data) {
  return request({ url: `driver/map/config/${encodeURIComponent(key)}`, method: 'post', data });
}
