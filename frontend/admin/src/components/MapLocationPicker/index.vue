<template>
  <el-dialog
    v-model="visible"
    title="查找位置"
    width="900px"
    append-to-body
    :close-on-click-modal="false"
    destroy-on-close
  >
    <iframe ref="frame" :src="picker?.url" title="地图选点" width="100%" height="600" frameborder="0"></iframe>
  </el-dialog>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { mapPickerApi } from '@/api/setting';

const emit = defineEmits(['select']);
const visible = ref(false);
const frame = ref(null);
const picker = ref(null);
const loading = ref(false);

async function open() {
  if (loading.value) return;
  loading.value = true;
  try {
    const { data } = await mapPickerApi();
    const url = new URL(data.url);
    const allowHttp = window.location.protocol === 'http:';
    if (url.protocol !== 'https:' && !(allowHttp && url.protocol === 'http:')) {
      throw new Error('地图地址与当前页面的访问协议不兼容，请检查系统站点地址');
    }
    picker.value = { ...data, messageOrigins: [url.origin, ...(data.message_origins ?? [])] };
    visible.value = true;
  } catch (error) {
    ElMessage.warning(error.msg || error.message || '地图选点暂不可用，可手动输入经纬度');
  } finally {
    loading.value = false;
  }
}

function onLocationMessage(event) {
  const source = frame.value?.contentWindow;
  if (!visible.value || !source || event.source !== source || !picker.value?.messageOrigins.includes(event.origin))
    return;
  const data = event.data;
  if (data?.module !== picker.value.message_type) return;
  const { lat, lng } = data.latlng || {};
  if (!Number.isFinite(lat) || !Number.isFinite(lng) || Math.abs(lat) > 90 || Math.abs(lng) > 180) return;
  emit('select', `${lat},${lng}`);
  visible.value = false;
}

onMounted(() => window.addEventListener('message', onLocationMessage));
onBeforeUnmount(() => window.removeEventListener('message', onLocationMessage));
defineExpose({ open });
</script>
