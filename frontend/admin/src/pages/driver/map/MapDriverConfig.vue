<template>
  <el-dialog v-model="visible" :title="name + '配置'" width="470px" :close-on-click-modal="false">
    <el-form v-if="fields.length" ref="form" :model="values" label-width="130px">
      <el-form-item
        v-for="field in fields"
        :key="field.field"
        :label="field.label"
        :prop="field.field"
        :rules="
          field.required ? [{ required: true, whitespace: true, message: '请填写' + field.label, trigger: 'blur' }] : []
        "
      >
        <el-input v-model="values[field.field]" :type="field.type === 'password' ? 'password' : 'text'" />
      </el-form-item>
    </el-form>
    <el-empty v-else description="此驱动无需配置" />
    <template #footer>
      <el-button @click="visible = false">取消</el-button>
      <el-button
        v-if="fields.length"
        v-auth="['driver-map-config-save']"
        v-db-click
        type="primary"
        :loading="saving"
        @click="save"
        >保存</el-button
      >
    </template>
  </el-dialog>
</template>

<script setup>
import { ref } from 'vue';
import { ElMessage } from 'element-plus';
import { mapDriverConfigApi, saveMapDriverConfigApi } from '@/api/driver/map';

const visible = ref(false);
const saving = ref(false);
const form = ref(null);
const name = ref('');
const fields = ref([]);
const values = ref({});
let driverKey = '';

async function open({ key, name: driverName }) {
  try {
    const { data } = await mapDriverConfigApi(key);
    driverKey = key;
    name.value = driverName;
    fields.value = data;
    values.value = Object.fromEntries(data.map((field) => [field.field, field.value ?? field.default ?? '']));
    visible.value = true;
  } catch (error) {
    ElMessage.error(error.msg || '读取地图配置失败');
  }
}

async function save() {
  if (saving.value || !(await form.value.validate().catch(() => false))) return;
  saving.value = true;
  try {
    await saveMapDriverConfigApi(driverKey, values.value);
    ElMessage.success('保存成功');
    visible.value = false;
  } catch (error) {
    ElMessage.error(error.msg || '保存地图配置失败');
  } finally {
    saving.value = false;
  }
}

defineExpose({ open });
</script>
