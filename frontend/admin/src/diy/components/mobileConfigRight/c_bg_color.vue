<template>
  <div>
    <!-- el-col 不传 span 时 Element Plus 默认 span=24（flex:0 0 100% 不收缩），
         在 .c_row-item 里会把第二个色值选择区挤出面板可视区，故用普通 div（参照 single_admin 迁移修复） -->
    <div class="c_row-item" v-if="configData && configData.color && configData.color.length">
      <div class="c_label">{{ label || configData.title }}</div>
      <div class="color-box">
        <div class="color-item" v-for="(color, key) in configData.color" :key="key">
          <el-color-picker
            :model-value="pickerValue(color.item)"
            @update:model-value="(val) => (color.item = val || '')"
            show-alpha
          ></el-color-picker>
          <el-input class="input" v-model="color.item" />
          <span class="white-space-nowrap" @click="resetBgA(color, key)">重置</span>
        </div>
        <div class="iconfont iconlianjie" v-if="configData.color.length > 1"></div>
      </div>
    </div>
    <div v-if="showDirection" class="c_row-item gradient-direction">
      <div class="c_label">渐变方向</div>
      <el-radio-group size="small" :model-value="configData.colorDirection?.tabVal ?? -1" @change="changeDirection">
        <el-radio :value="-1">默认</el-radio>
        <el-radio v-for="(name, key) in directions" :key="key" :value="key">{{ name }}</el-radio>
      </el-radio-group>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';

defineOptions({ name: 'c_bg_color' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
  // 同一份配置被多处引用时可用 label 覆盖显示名称，不传则沿用配置里的 title
  label: {
    type: String,
    default: '',
  },
});

const configData = computed(() => props.configObj?.[props.configNme]);
const directions = ['横向', '纵向', '左斜', '右斜'];
// 容器的 colorConfig 已有独立方向控件。轮播搜索的渐变从透明过渡到单个色值。
const showDirection = computed(
  () =>
    props.configNme !== 'colorConfig' &&
    (configData.value?.color?.length > 1 || (props.configNme === 'gradientColor' && configData.value?.color?.length)),
);

function changeDirection(tabVal) {
  if (tabVal === -1) delete configData.value.colorDirection;
  else configData.value.colorDirection = { ...configData.value.colorDirection, tabVal };
}

// el-color-picker 不识别 transparent：会解析成 alpha=0，之后在面板里选任何颜色仍是全透明，
// 表现为“设置了没反应”。取值为全透明时按“未设置”交给选择器，让它从不透明状态开始选色。
function pickerValue(value) {
  if (!value || value === 'transparent') return '';
  return /^(#[0-9a-f]{6}00|rgba\([^)]*,\s*0(\.0*)?\s*\))$/i.test(value) ? '' : value;
}
// 重置
function resetBgA(color, key) {
  color.item = configData.value.default?.[key]?.item ?? '';
}
</script>

<style scoped lang="scss">
.gradient-direction {
  align-items: center;
  .el-radio-group {
    margin-left: 15px;
    gap: 0 8px;
  }
  :deep(.el-radio__label) {
    padding-left: 4px;
  }
  :deep(.el-radio) {
    margin: 0;
  }
}
.color-box {
  position: relative;
  .iconfont {
    position: absolute;
    top: 27px;
    left: 24px;
    color: #bbbbbb;
    font-size: 21px;
  }
  .color-item {
    display: flex;
    align-items: center;
    margin-left: 15px;
    & ~ .color-item {
      margin-top: 15px;
    }
    span {
      margin-left: 15px;
      color: var(--prev-color-primary);
      font-size: 13px;
      cursor: pointer;
    }
    .input {
      margin-left: 11px;
      width: 192px;
    }
  }
  .white-space-nowrap {
    white-space: nowrap;
  }
}
.c_row-item {
  margin: 0 15px 20px 15px;
  align-items: flex-start;
  .c_label {
    font-size: 12px;
    margin-top: 8px;
  }
}
:deep(.ivu-color-picker-color) {
  width: 22px;
  height: 22px;
}
:deep(.ivu-input-icon) {
  width: 35px;
  height: 35px;
  line-height: 35px;
  font-size: 14px;
  right: -1px;
  color: #fff;
}
:deep(.ivu-input-icon-normal + .ivu-input) {
  padding-right: 4px;
}

:deep(.ivu-color-picker-color) {
  top: 0;
}
:deep(.ivu-input) {
  padding: 4px 5px;
  border: 1px solid #eee;
}
</style>
