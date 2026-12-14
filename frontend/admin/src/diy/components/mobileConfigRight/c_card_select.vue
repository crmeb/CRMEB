<template>
  <div class="c-card-select" :class="{ 'has-divider': showDivider }">
    <div class="card-wrapper">
      <div class="card-title" v-if="cardName">{{ cardName }}</div>
      <div class="card-desc" v-if="cardDesc">{{ cardDesc }}</div>
      <div class="card-list" v-if="configData.tabList && configData.tabList.length">
        <div
          class="card-item"
          :class="{ active: configData.tabVal === index }"
          v-for="(item, index) in configData.tabList"
          :key="index"
          @click="handleSelect(index)"
        >
          <div class="card-content">
            <span class="card-name">{{ item.name }}</span>
          </div>
          <div class="card-check" v-if="configData.tabVal === index">
            <i class="el-icon-check"></i>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';

defineOptions({ name: 'c_card_select' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
  // 卡片标题覆盖：不传时沿用组件名（configObj.cname）
  cardTitle: {
    type: String,
    default: '',
  },
  // 卡片描述覆盖：传空串可隐藏默认描述
  cardDesc: {
    type: String,
    default: undefined,
  },
  // 是否在卡片上方显示模块分隔条（无 c_title 时用于与上方模块隔开）
  showDivider: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['getConfig']);

const defaults = ref({});
const configData = ref({});
// 标题由卡片所在配置面板决定，与占位标签文本无关
const cardName = computed(() => props.cardTitle || defaults.value.cname);
const cardDesc = computed(() => (props.cardDesc === undefined ? defaults.value.desc : props.cardDesc));

watch(
  () => props.configObj,
  (nVal) => {
    defaults.value = nVal || {};
    // 配置面板 rCom 按 index 复用 key，条目插入/移出会使本组件重挂载，
    // 必须 immediate 初始化（挂载时 props 已就绪），否则卡片渲染为空白、样式切换丢失
    configData.value = nVal?.[props.configNme] || {};
  },
  { immediate: true, deep: true },
);

function handleSelect(index) {
  configData.value.tabVal = index;
  emit('getConfig', index);
}
</script>

<style scoped lang="scss">
.c-card-select {
  padding: 0 15px 15px;

  // 与 c_title 的 border-top 保持一致，作为模块之间的分隔
  &.has-divider {
    padding-top: 5px;
    border-top: 6px solid #f0f2f5;
  }

  .card-wrapper {
    background: #ffffff;
    border-radius: 8px;

    .card-title {
      padding: 15px 0 10px;
      font-size: 14px;
      color: #333333;
      font-weight: 500;
    }
    .card-desc {
      padding: 0 0 10px;
      font-size: 13px;
      color: #bbbbbb;
    }
    .card-list {
      display: flex;
      gap: 10px;
      flex-wrap: wrap;

      .card-item {
        position: relative;
        flex: 0 0 calc(25% - 8px);
        height: 32px;
        background: #f7f8fa;
        border-radius: 6px;
        border: 2px solid transparent;
        cursor: pointer;
        transition: all 0.3s;
        display: flex;
        align-items: center;
        justify-content: center;

        &:hover {
          background: #f0f2f5;
        }

        &.active {
          background: #fff;
          border-color: var(--prev-color-primary);

          // 选中文字用主题色覆盖下方默认的 #666（同级选择器靠后生效，需带上 .card-content）
          .card-content .card-name {
            color: var(--prev-color-primary);
            font-weight: 500;
          }
        }

        .card-content {
          text-align: center;

          .card-name {
            font-size: 14px;
            color: #666666;
            display: block;
          }
        }

        .card-check {
          position: absolute;
          bottom: 0;
          right: 0;
          width: 13px;
          height: 13px;
          background: var(--prev-color-primary);
          border-radius: 6px 0 3px 0px;
          display: flex;
          align-items: center;
          justify-content: center;

          i {
            color: #ffffff;
            font-size: 10px;
            font-weight: bold;
          }
        }
      }
    }
  }
}
</style>
