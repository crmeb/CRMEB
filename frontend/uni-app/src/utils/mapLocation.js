// #ifdef H5
import ROUTES from '@/dynamic-pages/api/routes.js';
// #endif

/** H5 从已启用地图插件打开位置，小程序和 App 使用各端的原生地图。 */
export function openMapLocation(options) {
  // #ifdef H5
  const { latitude, longitude, name, address } = options;
  const query = Object.entries({ latitude, longitude, name, address })
    .map(([key, value]) => key + '=' + encodeURIComponent(value ?? ''))
    .join('&');
  return uni.navigateTo({ url: ROUTES.mapLocation + '?' + query });
  // #endif
  // #ifndef H5
  return uni.openLocation(options);
  // #endif
}
