<template>
  <div class="grid-item-style-config">
    <div class="config-title">{{ configData.title }}</div>

    <!-- 左右间距 -->
    <div class="config-item">
      <span class="item-label">左右间距</span>
      <div class="slider-container">
        <c_slider_deferred v-model="configData.itemPadding" show-input :min="0" />
      </div>
    </div>
    <!-- 上下间距 -->
    <div class="config-item">
      <span class="item-label">上下间/边距</span>
      <div class="slider-container">
        <c_slider_deferred v-model="configData.itemPaddingTop" show-input :min="0" />
      </div>
    </div>
    <!-- 背景色 -->
    <div class="config-item">
      <span class="item-label">背景色</span>
      <!-- <el-color-picker v-model="configData.itemBgColor" @change="handleChange"></el-color-picker> -->
      <div class="row slider-container">
        <el-color-picker v-model="configData.itemBgColor" @change="handleChange" show-alpha></el-color-picker>
        <el-input
          v-model="configData.itemBgColor"
          placeholder="请输入颜色"
          @change="handleChange"
          style="margin-left: 10px; flex: 1"
        ></el-input>
        <span
          class="reset-btn"
          @click="
            configData.itemBgColor = '#fff';
            handleChange();
          "
          >重置</span
        >
      </div>
    </div>
    <!-- 圆角 -->
    <div class="config-item">
      <span class="item-label">菜单圆角</span>
      <div class="slider-container">
        <c_slider_deferred v-model="configData.itemRadius" show-input :min="0" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import c_slider_deferred from './c_slider_deferred.vue';

defineOptions({ name: 'c_grid_item_style' });

const props = defineProps({
  configNme: {
    type: String,
  },
  configObj: {
    type: Object,
    default: () => {},
  },
});

const emit = defineEmits(['getConfig']);

const defaultConfig = ref({
  title: '宫格项样式',
  itemPadding: 8,
  itemBgColor: '#ffffff',
  itemRadius: 8,
  itemPaddingTop: 0,
});
const configData = ref({});

watch(
  () => props.configObj,
  (nVal) => {
    if (!nVal[props.configNme]) {
      nVal[props.configNme] = Object.assign({}, defaultConfig.value);
    } else {
      Object.keys(defaultConfig.value).forEach((key) => {
        if (nVal[props.configNme][key] === undefined) {
          nVal[props.configNme][key] = defaultConfig.value[key];
        }
      });
    }
    configData.value = nVal[props.configNme];
  },
  { deep: true, immediate: true },
);

function handleChange() {
  emit('getConfig', configData.value);
}
</script>

<style lang="scss" scoped>
.grid-item-style-config {
  // 与 c_title 生成的分组标题保持一致：上方 6px 分隔带 + 20px 标题留白，左右 15px 与其它表单项对齐
  padding: 20px 15px 12px;
  border-top: 6px solid #f0f2f5;
  margin-top: -5px;

  .config-title {
    font-size: 14px;
    font-weight: 500;
    color: #333;
    margin-bottom: 12px;
  }

  .config-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
    .slider-container {
      width: 75%;
    }
    &:last-child {
      margin-bottom: 0;
    }

    .item-label {
      font-size: 13px;
      color: #999;
    }
  }
  .row {
    display: flex;
    align-items: center;
    position: relative;
    .reset-btn {
      cursor: pointer;
      font-size: 12px;
      margin-left: 10px;
      color: var(--prev-color-primary);
      &:hover {
        color: var(--prev-color-primary-light-1);
      }
    }
  }
}
</style>
