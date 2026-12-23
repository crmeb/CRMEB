import { watch } from 'vue';
import { useMobildConfigStore } from '@diy/store/mobildConfig';

// 排序会改变 num，切换到新编号时只跟踪当前组件的配置，避免每个预览都深度遍历整张画布。
export function usePreviewConfig(props, setConfig) {
  const store = useMobildConfigStore();
  watch(() => store.defaultArray[props.num], setConfig, { immediate: true, deep: true });
}
