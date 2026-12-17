<template>
  <iframe v-if="url" class="location-map" :src="url" :title="$t('查看位置')"></iframe>
  <view v-else class="location-details">
    <view v-if="place.name">{{ place.name }}</view>
    <view v-if="place.address">{{ place.address }}</view>
    <view v-if="loading">{{ $t('加载中') }}</view>
    <view v-else>{{ $t('地图暂不可用') }}</view>
  </view>
</template>

<script setup>
import { ref } from 'vue';
import { onLoad } from '@dcloudio/uni-app';
import { getMapLocation } from '@/api/map.js';

const place = ref({});
const url = ref('');
const loading = ref(true);

onLoad(async (options) => {
  place.value = {
    latitude: options.latitude,
    longitude: options.longitude,
    name: options.name || '',
    address: options.address || '',
  };
  try {
    const { data } = await getMapLocation(place.value);
    if (data.url) {
      const mapUrl = new URL(data.url);
      const allowHttp = window.location.protocol === 'http:';
      if (mapUrl.protocol === 'https:' || (allowHttp && mapUrl.protocol === 'http:')) {
        url.value = mapUrl.href;
      }
    }
  } catch {
    // 地图请求失败时继续展示名称和地址。
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.location-map {
  display: block;
  width: 100%;
  height: calc(100vh - var(--window-top, 0px));
  border: 0;
}

.location-details {
  display: grid;
  gap: 16rpx;
  padding: 32rpx;
}
</style>
