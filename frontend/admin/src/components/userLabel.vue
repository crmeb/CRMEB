<template>
  <div class="label-picker" v-loading="loading">
    <div v-if="is_batch" class="label-picker__batch">
      <div class="label-picker__batch-row">
        <span class="label-picker__batch-label">设置类型</span>
        <el-radio-group v-model="label_type">
          <el-radio :value="0">统一设置</el-radio>
          <el-radio :value="1">增加</el-radio>
          <el-radio :value="2">减少</el-radio>
        </el-radio-group>
      </div>
      <div class="label-picker__batch-tip">{{ batchTip }}</div>
    </div>

    <div class="label-picker__toolbar">
      <el-input v-model="keyword" clearable placeholder="搜索标签名称" class="label-picker__search">
        <template #prefix>
          <el-icon><Search /></el-icon>
        </template>
      </el-input>
      <div class="label-picker__summary">
        已选 <em>{{ dataLabel.length }}</em> 个
        <el-button v-if="dataLabel.length" link type="primary" @click="clearAll">清空</el-button>
      </div>
    </div>

    <div v-if="dataLabel.length" class="label-picker__selected">
      <el-tag
        v-for="item in dataLabel"
        :key="item.id"
        closable
        size="small"
        type="primary"
        effect="plain"
        @close="removeSelected(item)"
      >
        {{ item.label_name }}
      </el-tag>
    </div>

    <div class="label-picker__body">
      <template v-if="filteredGroups.length">
        <div v-for="(item, index) in filteredGroups" :key="index" class="label-group">
          <div class="label-group__title">{{ item.name }}</div>
          <div class="label-group__list">
            <button
              v-for="label in item.label"
              :key="label.id"
              type="button"
              class="label-chip"
              :class="{ 'is-active': isSelected(label.id) }"
              @click="selectLabel(label)"
            >
              {{ label.label_name }}
            </button>
          </div>
        </div>
      </template>
      <el-empty v-else :image-size="72" :description="emptyText" />
    </div>

    <div class="label-picker__footer">
      <el-button @click="cancel">取消</el-button>
      <el-button type="primary" v-db-click :loading="saving" @click="subBtn">确定</el-button>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { ElMessage } from 'element-plus';
import { Search } from '@element-plus/icons-vue';
import { getUserLabel, putUserLabel } from '@/api/user';

defineOptions({ name: 'userLabel' });

const props = defineProps({
  uid: {
    type: [String, Number],
    default: 0,
  },
  only_get: {
    type: Boolean,
    default: false,
  },
  selectDataLabel: {
    type: Array,
    default: () => [],
  },
  is_batch: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['activeData', 'close', 'onceGetList']);

const labelList = ref([]);
const dataLabel = ref([]);
const loading = ref(false);
const saving = ref(false);
const keyword = ref('');
const label_type = ref(0);

const batchTip = computed(() => {
  if (label_type.value === 1) return '在原有标签基础上增加所选标签';
  if (label_type.value === 2) return '从原有标签中移除所选标签';
  return '用所选标签覆盖用户当前标签';
});

const filteredGroups = computed(() => {
  const key = keyword.value.trim().toLowerCase();
  return labelList.value
    .map((group) => {
      const label = (group.label || []).filter((item) => {
        if (!key) return true;
        return String(item.label_name || '')
          .toLowerCase()
          .includes(key);
      });
      return { ...group, label };
    })
    .filter((group) => group.label.length);
});

const emptyText = computed(() => {
  if (!labelList.value.length) return '暂无标签';
  if (keyword.value.trim()) return '未找到匹配标签';
  return '暂无标签';
});

watch(
  () => props.uid,
  (nVal, oVal) => {
    if (nVal != oVal) getList();
  },
);

onMounted(() => {
  getList();
});

function isSelected(id) {
  return dataLabel.value.some((item) => item.id == id);
}

function syncFromList(list) {
  const selected = [];
  list.forEach((group) => {
    (group.label || []).forEach((label) => {
      if (label.disabled) {
        selected.push({ id: label.id, label_name: label.label_name });
      }
    });
  });
  dataLabel.value = selected;
}

function applySelectData(list) {
  if (!props.selectDataLabel?.length) return;
  const ids = props.selectDataLabel.map((el) => el.id);
  list.forEach((group) => {
    (group.label || []).forEach((label) => {
      if (ids.some((id) => id == label.id)) label.disabled = true;
    });
  });
}

function getList() {
  loading.value = true;
  getUserLabel(props.uid || 0)
    .then((res) => {
      const list = Array.isArray(res.data) ? res.data : [];
      applySelectData(list);
      syncFromList(list);
      labelList.value = list;
    })
    .catch((err) => {
      ElMessage.error(err.msg || '获取标签失败');
    })
    .finally(() => {
      loading.value = false;
    });
}

function userLabel(data = []) {
  const next = Array.isArray(data) ? JSON.parse(JSON.stringify(data)) : [];
  dataLabel.value = next.map((item) => ({
    id: item.id,
    label_name: item.label_name || item.name || '',
  }));
  if (labelList.value.length) {
    labelList.value.forEach((group) => {
      (group.label || []).forEach((label) => {
        label.disabled = isSelected(label.id);
      });
    });
  } else {
    getList();
  }
}

function selectLabel(label) {
  if (isSelected(label.id)) {
    removeSelected(label);
    return;
  }
  dataLabel.value.push({ id: label.id, label_name: label.label_name });
  label.disabled = true;
}

function removeSelected(label) {
  const index = dataLabel.value.findIndex((item) => item.id == label.id);
  if (index > -1) dataLabel.value.splice(index, 1);
  labelList.value.forEach((group) => {
    (group.label || []).forEach((item) => {
      if (item.id == label.id) item.disabled = false;
    });
  });
}

function clearAll() {
  dataLabel.value = [];
  labelList.value.forEach((group) => {
    (group.label || []).forEach((label) => {
      label.disabled = false;
    });
  });
}

function subBtn() {
  if (props.only_get) {
    emit('activeData', JSON.parse(JSON.stringify(dataLabel.value)), label_type.value);
    return;
  }
  const labelIds = dataLabel.value.map((item) => item.id);
  const unLabelIds = [];
  labelList.value.forEach((group) => {
    (group.label || []).forEach((item) => {
      if (!isSelected(item.id)) unLabelIds.push(item.id);
    });
  });
  saving.value = true;
  putUserLabel(props.uid, {
    label_ids: labelIds,
    un_label_ids: unLabelIds,
  })
    .then((res) => {
      emit('onceGetList');
      ElMessage.success(res.msg);
      emit('close');
    })
    .catch((error) => {
      ElMessage.error(error.msg);
    })
    .finally(() => {
      saving.value = false;
    });
}

function cancel() {
  emit('close');
}

defineExpose({ userLabel });
</script>

<style lang="scss" scoped>
.label-picker {
  &__batch {
    margin-bottom: 16px;
    padding: 12px 14px;
    border-radius: 6px;
    background: var(--prev-bg-color);
  }

  &__batch-row {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px 14px;
  }

  &__batch-label {
    font-size: 13px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }

  &__batch-tip {
    margin-top: 8px;
    font-size: 12px;
    line-height: 1.5;
    color: var(--prev-color-text-secondary);
  }

  &__toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 12px;
  }

  &__search {
    width: 240px;
    max-width: 100%;
  }

  &__summary {
    flex-shrink: 0;
    font-size: 12px;
    color: var(--prev-color-text-secondary);
    white-space: nowrap;

    em {
      font-style: normal;
      font-weight: 500;
      color: var(--prev-color-primary);
      margin: 0 2px;
    }
  }

  &__selected {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
    padding: 10px 12px;
    border-radius: 6px;
    background: var(--prev-bg-color);
  }

  &__body {
    max-height: 360px;
    overflow-y: auto;
    overflow-x: hidden;
    padding-right: 4px;
  }

  &__footer {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid var(--prev-border-color-lighter);
  }
}

.label-group {
  margin-bottom: 16px;

  &:last-child {
    margin-bottom: 0;
  }

  &__title {
    margin-bottom: 10px;
    font-size: 13px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
    line-height: 1.4;
  }

  &__list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }
}

.label-chip {
  margin: 0;
  padding: 5px 12px;
  border: 1px solid transparent;
  border-radius: 4px;
  background: var(--prev-bg-color);
  color: var(--prev-color-text-regular);
  font-size: 12px;
  line-height: 1.4;
  cursor: pointer;
  transition: all 0.2s;

  &:hover {
    color: var(--prev-color-primary);
    border-color: var(--prev-color-primary-light-5, var(--prev-color-primary));
    background: var(--prev-color-primary-light-9);
  }

  &.is-active {
    color: var(--prev-bg-white);
    background: var(--prev-color-primary);
    border-color: var(--prev-color-primary);
  }
}
</style>
