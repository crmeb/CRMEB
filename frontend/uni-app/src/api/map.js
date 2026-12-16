import request from '@/utils/request.js';

/** 获取当前地图插件提供的 H5 位置页。 */
export function getMapLocation(params) {
  return request.get('map/location', params, { noAuth: true });
}
