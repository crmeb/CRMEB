<template>
  <!-- set-up-wrap 供右侧配置面板命中吸顶包裹层（见 diyIndex.scss .right-box 规则），本身不承载样式 -->
  <div class="set-up-wrap">
    <div class="setUpTop"></div>
    <div class="setUp" :class="{ 'is-left': list.length === 1 }">
      <!-- 这里不用 el-tabs：面板重建时 el-tab-pane 的卸载钩子会因内部注册表缺失抛错，
           导致配置面板卸载中断、变成不再响应的“僵尸”面板 -->
      <div class="setUp-tabs">
        <div
          v-for="item in panes"
          :key="item.name"
          class="setUp-tab"
          :class="{ 'is-active': item.name === activeTab }"
          @click="handleTabClick(item)"
        >
          {{ item.label }}
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted, nextTick, computed } from 'vue';

defineOptions({ name: 'c_set_up' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
  // 没有内容设置的组件只传一个「样式设置」页签，未传时沿用内容/样式两个页签
  tabs: {
    type: Array,
    default: () => ['内容设置', '样式设置'],
  },
});

const defaults = ref({});
const configData = ref({
  tabVal: 0,
});
const list = computed(() => props.tabs);
// 页签名称只按传入的 tabs 渲染；没有内容设置的组件只有一个「样式设置」页签
const panes = computed(() => list.value.map((label, index) => ({ label, name: String(index) })));
const current = ref(0);
const activeTab = ref('0');

// 配置对象必须以 props 上的实时引用为准：面板可能在 configObj 回填前就挂载，
// 此时本地快照会一直停留在初始值，写入 tabVal 父级监听不到，页签就切不动
function resolveConfig() {
  return props.configObj?.[props.configNme] || configData.value;
}

// 历史数据的 tabVal 可能超出当前页签数量（组件改成单页签），越界时回退到第一个页签
function syncTab() {
  const tabVal = Number(resolveConfig()?.tabVal) || 0;
  const index = Math.min(Math.max(tabVal, 0), list.value.length - 1);
  current.value = index;
  activeTab.value = String(index);
}

watch(
  () => props.configObj,
  (nVal) => {
    defaults.value = nVal;
    configData.value = nVal?.[props.configNme];
    syncTab();
  },
  { deep: true },
);

onMounted(() => {
  nextTick(() => {
    defaults.value = props.configObj;
    configData.value = props.configObj?.[props.configNme];
    nextTick((e) => {
      syncTab();
    });
  });
});

function handleTabClick(item) {
  const index = Number(item?.name);
  if (Number.isNaN(index)) return;
  const target = resolveConfig();
  if (target) target.tabVal = index;
  current.value = index;
  activeTab.value = String(index);
}
function onClickTab(index) {
  const target = resolveConfig();
  if (target) target.tabVal = index;
  current.value = index;
  activeTab.value = String(index);
}
</script>

<style scoped lang="scss">
.setUpTop {
  height: 6px;
  background: rgb(240, 242, 245);
}
.setUp {
  display: flex;
  justify-content: center;
  padding: 0px 15px 0;
  border-bottom: 1px solid #f0f2f5;
  z-index: 99;
  position: relative;
  background: #fff;
  // 只有一个页签（组件没有内容设置）时靠左显示，保留页签原有的左右内边距，
  // 使文字左侧留白与两页签时「内容设置」的位置一致
  &.is-left {
    justify-content: flex-start;
  }
  .label {
    font-size: 16px;
    color: #333333;
    margin-bottom: 15px;
  }
}

.setUp-tabs {
  display: flex;
  position: relative;

  &::after {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 1px;
    background-color: #e4e7ed;
  }
}

.setUp-tab {
  position: relative;
  font-size: 14px;
  color: #606266;
  padding: 0 60px;
  height: 40px;
  line-height: 40px;
  cursor: pointer;

  &.is-active {
    color: var(--prev-color-primary);
    font-weight: 500;

    &::after {
      content: '';
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      height: 2px;
      background-color: var(--prev-color-primary);
    }
  }

  &:hover {
    color: var(--prev-color-primary);
  }
}
</style>
