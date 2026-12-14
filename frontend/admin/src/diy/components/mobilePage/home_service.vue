<template>
  <!-- 客服/悬浮按钮单独渲染：正方形图标块，由画布定位悬浮，不参与组件纵向排列 -->
  <div class="service-box">
    <img v-if="imgUrl" :src="imgUrl" alt="" />
    <div class="empty-box" v-else>
      <img src="@diy/assets/images/shan.png" />
    </div>
  </div>
</template>

<script>
// 模块级具名导出：DIY 编辑器新增组件时经聚合层取默认配置工厂
// （原 Vue2 时代通过组件选项 data().defaultConfig 暴露；timestamp 依赖实例 props，故为工厂函数）
export const getDefaultConfig = (num) => ({
  cname: '悬浮按钮',
  name: 'customerService',
  timestamp: num,
  isHide: false,
  setUp: {
    tabVal: 0,
  },
  titleLeft: '按钮设置',
  titleRight: '位置设置',
  buttonConfig: {
    title: '按钮跳转',
    tabVal: 0,
    tabList: [
      {
        name: '页面链接',
      },
      {
        name: '客服入口',
      },
    ],
  },
  locationConfig: {
    title: '展示位置',
    tabVal: 1,
    tabList: [
      {
        name: '左',
      },
      {
        name: '右',
      },
    ],
  },
  // 悬浮按钮的纵向位置，移动端按屏高百分比定位，默认贴近屏幕底部
  topConfig: {
    title: '上下位置',
    val: 80,
    min: 0,
    max: 90,
  },
  logoConfig: {
    title: '建议：展示上传100*100px；',
    url: '',
    link: '',
  },
  zIndexConfig: {
    title: '组件上浮',
    val: 0,
    min: 0,
  },
  borderConfig: {
    title: '边框设置',
    tabVal: 0,
    tabList: [{ name: '隐藏' }, { name: '显示' }],
    val: 0, // 0: Hide, 1: Show
    styleConfig: {
      title: '边框样式',
      tabVal: 0,
      tabList: [
        { name: '实线', style: 'solid' },
        { name: '虚线', style: 'dashed' },
        { name: '点状', style: 'dotted' },
      ],
    },
    widthConfig: {
      title: '边框粗细',
      val: 1,
      min: 1,
    },
    colorConfig: {
      title: '边框颜色',
      default: [{ item: '#e5e5e5' }],
      color: [{ item: '#e5e5e5' }],
    },
  },
  shadowConfig: {
    title: '阴影设置',
    tabVal: 0,
    tabList: [{ name: '隐藏' }, { name: '显示' }],
    val: 0, // 0: Hide, 1: Show
    colorConfig: {
      title: '阴影颜色',
      default: [{ item: 'rgba(0,0,0,0.1)' }],
      color: [{ item: 'rgba(0,0,0,0.1)' }],
    },
    xConfig: {
      title: 'X轴偏移',
      val: 0,
      min: -50,
    },
    yConfig: {
      title: 'Y轴偏移',
      val: 0,
      min: -50,
    },
    blurConfig: {
      title: '模糊半径',
      val: 10,
      min: 0,
    },
    spreadConfig: {
      title: '扩展半径',
      val: 0,
      min: -50,
    },
  },
  // 页面间距
  paddingConfig: {
    title: '内边距',
    val: 0,
    min: 0,
    isAll: false,
    valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
  },
  marginConfig: {
    title: '外边距',
    val: 0,
    min: 0,
    isAll: false,
    valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
  },
});
</script>

<script setup>
import { ref, watch, onMounted, nextTick } from 'vue';
import { useMobildConfigStore } from '@diy/store/mobildConfig';

defineOptions({
  name: 'home_service',
  cname: '悬浮按钮',
  configName: 'c_home_service',
  icon: '#iconzujian-xuanfuanniu',
  type: 2,
  // 0 基础组件 1 营销组件 2工具组件
  defaultName: 'customerService',
});

const props = defineProps({
  index: {
    type: null,
    default: -1,
  },
  num: {
    type: null,
  },
});

const mobildConfigStore = useMobildConfigStore();

const imgUrl = ref('');

watch(
  () => props.num,
  (nVal) => {
    setConfig(mobildConfigStore.defaultArray[nVal]);
  },
  { deep: true },
);
watch(
  () => mobildConfigStore.defaultArray,
  (nVal) => {
    setConfig(nVal[props.num]);
  },
  { deep: true },
);

onMounted(() => {
  nextTick(() => {
    setConfig(mobildConfigStore.defaultArray[props.num]);
  });
});

// 悬浮位置（左右/上下）由画布按配置定位，组件只负责渲染正方形图标
function setConfig(data) {
  imgUrl.value = (data && data.logoConfig && data.logoConfig.url) || '';
}
</script>

<style scoped lang="scss">
.service-box {
  width: 100%;
  height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  border-radius: 6px;
  background: #f3f9ff;
  > img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }
  .empty-box {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 100%;
    img {
      width: 26px;
      height: 20px;
    }
  }
}
</style>
