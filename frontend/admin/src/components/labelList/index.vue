<template>
  <div class="label-picker" v-loading="loading">
    <div class="label-picker__toolbar">
      <el-input
        v-model="keyword"
        clearable
        placeholder="搜索标签名称"
        class="label-picker__search"
      >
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
          <div class="label-group__title">{{ item.label_name }}</div>
          <div class="label-group__list">
            <button
              v-for="label in item.children"
              :key="label.id"
              type="button"
              class="label-chip"
              :class="{ 'is-active': label.disabled }"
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
      <el-button type="primary" v-db-click @click="subBtn">确定</el-button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import { ElMessage } from 'element-plus';
import { Search } from '@element-plus/icons-vue';
import { productUserLabel } from '@/api/product';

defineOptions({ name: 'userLabel' });

const emit = defineEmits(['activeData', 'close']);

const labelList = ref([]);
const dataLabel = ref([]);
const loading = ref(false);
const keyword = ref('');

const filteredGroups = computed(() => {
  const key = keyword.value.trim().toLowerCase();
  return labelList.value
    .map((group) => {
      const children = (group.children || []).filter((label) => {
        if (!key) return true;
        return String(label.label_name || '')
          .toLowerCase()
          .includes(key);
      });
      return { ...group, children };
    })
    .filter((group) => group.children.length);
});

const emptyText = computed(() => {
  if (!labelList.value.length) return '暂无标签';
  if (keyword.value.trim()) return '未找到匹配标签';
  return '暂无标签';
});

function inArray(search, array) {
  return array.some((item) => item.id == search);
}

function syncDisabled() {
  labelList.value.forEach((group) => {
    (group.children || []).forEach((label) => {
      label.disabled = inArray(label.id, dataLabel.value);
    });
  });
}

function setLabel() {
  loading.value = true;
  productUserLabel()
    .then((res) => {
      const list = Array.isArray(res.data) ? res.data : [];
      list.forEach((el) => {
        (el.children || []).forEach((label) => {
          label.disabled = inArray(label.id, dataLabel.value);
        });
      });
      labelList.value = list;
    })
    .catch((res) => {
      ElMessage.error(res.msg);
    })
    .finally(() => {
      loading.value = false;
    });
}

function userLabel(data = []) {
  dataLabel.value = Array.isArray(data) ? JSON.parse(JSON.stringify(data)) : [];
  if (labelList.value.length) {
    syncDisabled();
  } else {
    setLabel();
  }
}

function selectLabel(label) {
  if (label.disabled) {
    removeSelected(label);
    return;
  }
  dataLabel.value.push({ label_name: label.label_name, id: label.id });
  label.disabled = true;
}

function removeSelected(label) {
  const index = dataLabel.value.findIndex((d) => d.id == label.id);
  if (index > -1) dataLabel.value.splice(index, 1);
  labelList.value.forEach((group) => {
    (group.children || []).forEach((item) => {
      if (item.id == label.id) item.disabled = false;
    });
  });
}

function clearAll() {
  dataLabel.value = [];
  syncDisabled();
}

function subBtn() {
  emit('activeData', JSON.parse(JSON.stringify(dataLabel.value)));
}

function cancel() {
  emit('close');
}

defineExpose({ userLabel });

setLabel();
</script>

<style lang="scss" scoped>
.label-picker {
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
