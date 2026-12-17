<template>
  <div>
    <pages-header class="mb16" :title="$route.meta.title" />
    <el-card shadow="never">
      <el-table v-loading="loading" :data="list" :empty-text="loadError || '暂无已安装的地图驱动'" row-key="key">
        <el-table-column label="驱动名称" prop="name" min-width="180" />
        <el-table-column label="状态" min-width="120">
          <template #default="{ row }">
            <el-tag :type="row.enabled ? 'success' : 'info'">{{ row.enabled ? '已启用' : '已停用' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="启用" width="100">
          <template #default="{ row }">
            <el-switch
              v-auth="['driver-map-status']"
              v-db-click
              :model-value="row.enabled"
              :disabled="statusSaving"
              :aria-label="`${row.name}启用状态`"
              @change="(enabled) => changeStatus(row, enabled)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120">
          <template #default="{ row }">
            <el-button
              v-auth="['driver-map-config-read']"
              class="config-button"
              type="primary"
              link
              @click="configDialog.open(row)"
            >
              配置
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>
    <MapDriverConfig ref="configDialog" />
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { mapDriverListApi, setMapDriverStatusApi } from '@/api/driver/map';
import MapDriverConfig from './MapDriverConfig.vue';

defineOptions({ name: 'driver_map' });

const list = ref([]);
const loading = ref(false);
const statusSaving = ref(false);
const loadError = ref('');
const configDialog = ref(null);

async function changeStatus(row, enabled) {
  if (statusSaving.value) return;
  statusSaving.value = true;
  try {
    const { data } = await setMapDriverStatusApi(row.key, enabled);
    list.value = data;
  } catch (error) {
    ElMessage.error(error.msg || '修改地图驱动状态失败');
  } finally {
    statusSaving.value = false;
  }
}

onMounted(async () => {
  loading.value = true;
  try {
    const { data } = await mapDriverListApi();
    list.value = data;
  } catch (error) {
    loadError.value = error.msg || '读取地图驱动列表失败';
  } finally {
    loading.value = false;
  }
});
</script>

<style scoped>
.config-button {
  padding: 0 !important;
}
</style>
