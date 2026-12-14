<template>
  <div class="mobile-config service">
    <!-- 原 iView <Form> 组件迁移后不存在，回退渲染为原生 form；显式改原生标签消除控制台警告 -->
    <form>
      <div v-for="(item, key) in rCom" :key="key">
        <component
          :is="item.components"
          :configObj="configObj"
          ref="childData"
          :configNme="item.configNme"
          :key="key"
          @getConfig="getConfig"
          :index="activeIndex"
          :num="item.num"
        ></component>
      </div>
      <rightBtn :activeIndex="activeIndex" :configObj="configObj"></rightBtn>
    </form>
  </div>
</template>
<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import toolCom from '@diy/components/mobileConfigRight/index.js';
import rightBtn from '@diy/components/rightBtn/index.vue';
import { useMobildConfigStore } from '@diy/store/mobildConfig';

defineOptions({ name: 'c_home_service', cname: '悬浮按钮', componentsName: 'home_service' });
const props = defineProps({
  activeIndex: {
    type: null,
  },
  num: {
    type: null,
  },
  index: {
    type: null,
  },
});
const mobildConfigStore = useMobildConfigStore();
const hotIndex = 1;
const configObj = ref({});
// 配置对象
const rCom = ref([
  {
    components: toolCom.c_set_up,
    configNme: 'setUp',
  },
]);
watch(
  () => props.num,
  (nVal) => {
    // debugger;
    let value = JSON.parse(JSON.stringify(mobildConfigStore.defaultArray[nVal]));
    configObj.value = patchConfig(value);
  },
);
watch(
  configObj,
  (nVal, oVal) => {
    mobildConfigStore.UPDATEARR({ num: props.num, val: nVal });
  },
  { deep: true },
);
// 画布内拖动悬浮按钮会直接改 store 里的配置，这里把「展示位置」「上下位置」同步回面板
watch(
  () => [
    mobildConfigStore.defaultArray[props.num]?.locationConfig?.tabVal,
    mobildConfigStore.defaultArray[props.num]?.topConfig?.val,
  ],
  ([tabVal, topVal]) => {
    if (!configObj.value.locationConfig || !configObj.value.topConfig) return;
    if (configObj.value.locationConfig.tabVal !== tabVal) configObj.value.locationConfig.tabVal = tabVal;
    if (configObj.value.topConfig.val !== topVal) configObj.value.topConfig.val = topVal;
  },
);
watch(
  () => configObj.value?.setUp?.tabVal,
  (nVal, oVal) => {
    var arr = [rCom.value[0]];
    if (nVal == 0) {
      let tempArr = [
        {
          components: toolCom.c_title,
          configNme: 'titleLeft',
        },
        {
          components: toolCom.c_radio,
          configNme: 'buttonConfig',
        },
        {
          components: toolCom.c_upload_img,
          configNme: 'logoConfig',
        },
      ];
      rCom.value = arr.concat(tempArr);
    } else {
      let tempArr = [
        {
          components: toolCom.c_title,
          configNme: 'titleRight',
        },
        {
          components: toolCom.c_radio,
          configNme: 'locationConfig',
        },
        {
          components: toolCom.c_slider,
          configNme: 'topConfig',
        },
      ];
      rCom.value = arr.concat(tempArr);
    }
  },
  { deep: true },
);
onMounted(() => {
  nextTick(() => {
    let value = JSON.parse(JSON.stringify(mobildConfigStore.defaultArray[props.num]));
    configObj.value = patchConfig(value);
  });
});
function patchConfig(config) {
  // 悬浮按钮已取消通用样式面板：componentBgConfig / 边框阴影等历史字段原样保留，不改动已保存模板的数据结构
  // 外边距仍需补齐：历史模板用 marginConfig.val 充当纵向位置，下面据此换算「上下位置」的初始值
  if (!config.paddingConfig) {
    config.paddingConfig = {
      title: '内边距',
      val: 0,
      min: 0,
      max: 100,
      isAll: false,
      valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
    };
  }
  if (!config.marginConfig) {
    config.marginConfig = {
      title: '外边距',
      val: 0,
      min: 0,
      max: 100,
      isAll: false,
      valList: [{ val: config.topConfig ? config.topConfig.val : 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
    };
  }
  // 历史模板没有「上下位置」：移动端此前把外边距当纵向百分比位置用，按同样规则换算；未设置过外边距的取默认 80%
  if (!config.topConfig) {
    const legacyVal = Number(config.marginConfig.val) || 0;
    config.topConfig = {
      title: '上下位置',
      val: legacyVal ? Math.min(legacyVal, 80) : 80,
      min: 0,
      max: 90,
    };
  }
  return config;
}
// 获取组件参数
function getConfig(data) {}
</script>

<style scoped lang="scss">
.title-tips {
  padding-bottom: 10px;
  font-size: 14px;
  color: #333;
  span {
    margin-right: 14px;
    color: #999;
  }
}
</style>
