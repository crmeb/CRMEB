<template>
  <div class="mobile-config pro">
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
        :card-title="item.cardTitle"
        :card-desc="item.cardDesc"
      ></component>
    </div>
    <rightBtn :activeIndex="activeIndex" :configObj="configObj"></rightBtn>
    <el-dialog v-model="modals" title="设计组件" width="60%" append-to-body>
      <!-- Placeholder for custom content -->
      <div>这里是设计组件内容</div>
    </el-dialog>
  </div>
</template>
<script setup>
import { nextTick, onMounted, ref, watch } from 'vue';
import toolCom from '@diy/components/mobileConfigRight/index.js';
import rightBtn from '@diy/components/rightBtn/index.vue';
import { useMobildConfigStore } from '@diy/store/mobildConfig';

defineOptions({ name: 'c_home_menu', cname: '导航组', componentsName: 'home_menu' });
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
const configObj = ref({});
const rCom = ref([
  {
    components: toolCom.c_set_up,
    configNme: 'setUp',
  },
]);
const twoContent = [
  {
    components: toolCom.c_title,
    configNme: 'titleContent',
  },
  {
    components: toolCom.c_menu_list,
    configNme: 'menuConfig',
  },
];
const oneStyle = [
  {
    components: toolCom.c_title,
    configNme: 'titleRight',
  },
  {
    components: toolCom.c_fillet,
    configNme: 'filletImg',
  },
];
const gridItemStyleConfig = [
  {
    components: toolCom.c_grid_item_style,
    configNme: 'gridItemStyle',
  },
];
// 宫格展示时图片圆角并入宫格项样式，只保留行本身不带分组标题
const filletImgConfig = [
  {
    components: toolCom.c_fillet,
    configNme: 'filletImg',
  },
];
// 指示器设置不再单独占分组标题，直接以表单项呈现
const twoStyle = [
  {
    components: toolCom.c_radio,
    configNme: 'toneConfig',
  },
];
const threeStyle = [
  {
    components: toolCom.c_bg_color,
    configNme: 'pointerColor',
  },
  {
    components: toolCom.c_bg_color,
    configNme: 'pointerBgColor',
  },
];
const fourStyle = [
  {
    components: toolCom.c_content_style,
    configNme: 'contentStyle',
  },
  {
    components: toolCom.c_common_style,
    configNme: 'commonStyle',
  },
];
// 展示样式索引：0 固定显示，1 分页滑动
let type = 0;
// 设置选项卡索引：0 内容设置，1 样式设置
let setUp = 0;
// 样式风格索引：0 排列，1 宫格，2 列表
let type2 = 0;
// 指示器颜色索引：0 跟随主题风格，1 自定义
let type3 = 0;
// 导航样式索引：2 为纯文字，无图片时不显示图片样式
let navStyle = 0;
// 头部设置开关
let headerEnable = false;
const modals = ref(false);
watch(
  () => props.num,
  (nVal) => {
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
watch(
  () => configObj.value?.headerConfig?.enable,
  (nVal, oVal) => {
    headerEnable = nVal;
    updateContentConfig();
  },
  { deep: true },
);
watch(
  () => configObj.value?.setUp?.tabVal,
  (nVal, oVal) => {
    setUp = nVal;
    updateContentConfig();
  },
  { deep: true },
);
watch(
  () => configObj.value?.menuStyleConfig?.tabVal,
  (nVal, oVal) => {
    type2 = nVal;
    updateContentConfig();
  },
  { deep: true },
);
watch(
  () => configObj.value?.navDisplayStyle?.tabVal,
  (nVal, oVal) => {
    navStyle = nVal;
    updateContentConfig();
  },
  { deep: true },
);
watch(
  () => configObj.value?.showConfig?.tabVal,
  (nVal, oVal) => {
    type = nVal;
    updateContentConfig();
  },
  { deep: true },
);
watch(
  () => configObj.value?.toneConfig?.tabVal,
  (nVal, oVal) => {
    type3 = nVal;
    updateContentConfig();
  },
  { deep: true },
);
onMounted(() => {
  nextTick(() => {
    let value = JSON.parse(JSON.stringify(mobildConfigStore.defaultArray[props.num]));
    configObj.value = patchConfig(value);
  });
});
function getConfig(data) {
  if (data.name && data.name == 'custom_btn_click') {
    // Handle custom button click
    // Since there's no specific API provided for "custom component operations",
    // we can trigger a placeholder action or emit an event.
    // The user mentioned "click open popup, perform custom component operations".
    // I'll set modals to true to open a dialog.
    modals.value = true;
  }
}
function patchConfig(data) {
  if (!data) return data;
  if (!data.paddingConfig) {
    data['paddingConfig'] = {
      isAll: false,
      title: '内边距',
      val: 0,
      min: 0,
      max: 100,
      valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
    };
    if (data.topConfig) data.paddingConfig.valList[0].val = data.topConfig.val;
    if (data.prConfig) {
      data.paddingConfig.valList[1].val = data.prConfig.val;
      data.paddingConfig.valList[3].val = data.prConfig.val;
    }
    if (data.bottomConfig) data.paddingConfig.valList[2].val = data.bottomConfig.val;
  }
  if (!data.marginConfig) {
    data['marginConfig'] = {
      isAll: false,
      title: '外边距',
      val: 0,
      min: 0,
      max: 100,
      valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
    };
    if (data.mbConfig) data.marginConfig.valList[0].val = data.mbConfig.val;
  }
  if (!data.customBtnConfig) {
    data['customBtnConfig'] = {
      title: '设计组件',
    };
  }
  if (!data.fillet) {
    data['fillet'] = {
      title: '圆角设置',
      type: 0,
      val: 0,
      min: 0,
      valList: [{ val: 0 }, { val: 0 }, { val: 0 }, { val: 0 }],
    };
  }
  if (!data.bgColor) {
    data['bgColor'] = {
      title: '背景颜色',
      color: [
        {
          item: '#fff',
        },
      ],
      default: [
        {
          item: '#fff',
        },
      ],
    };
  }
  if (!data.headerStyle) {
    data['headerStyle'] = {
      title: '头部样式',
      fontSize: 16,
      rightFontSize: 12,
      leftColor: '#333',
      rightColor: '#999',
      leftWeight: 'normal',
      rightWeight: 'normal',
      topPadding: 10,
      bottomPadding: 10,
      leftRightPadding: 12,
    };
  }
  if (data.headerStyle && !data.headerStyle.rightFontSize) {
    data.headerStyle['rightFontSize'] = 12;
  }
  // 指示器不再单独占分组标题，标题直接作为表单项名称，旧数据统一为新名称
  if (data.toneConfig) {
    data.toneConfig.title = '指示器颜色';
  }
  // 宫格样式的单行数量统一为「单行显示 3个/4个/5个」，旧数据补齐文案与 5个 选项
  if (data.gridStyle) {
    data.gridStyle.title = '单行显示';
    data.gridStyle.tabList = [{ name: '3个' }, { name: '4个' }, { name: '5个' }];
  }
  if (data.number) {
    data.number.tabList = [{ name: '3个' }, { name: '4个' }, { name: '5个' }];
  }
  // 单菜单相关的样式分组标题统一为「单个菜单设置」，旧数据同步为新名称
  data.titleRight = '单个菜单设置';
  if (data.gridItemStyle) {
    data.gridItemStyle.title = '单个菜单设置';
  }
  // 列表展示的分割线与右侧箭头样式，旧数据补齐默认值，默认渲染与升级前一致
  if (!data.listLineStyle) {
    data['listLineStyle'] = {
      title: '线条样式',
      tabVal: 0,
      tabList: [
        { name: '实线', style: 'solid' },
        { name: '虚线', style: 'dashed' },
        { name: '点状线', style: 'dotted' },
      ],
    };
  }
  if (!data.listLineWidth) {
    data['listLineWidth'] = {
      title: '线条粗细',
      val: 1,
      min: 1,
      max: 10,
    };
  }
  if (!data.listLineColor) {
    data['listLineColor'] = {
      title: '线条颜色',
      default: [{ item: '#eee' }],
      color: [{ item: '#eee' }],
    };
  }
  if (!data.listArrowColor) {
    data['listArrowColor'] = {
      title: '箭头颜色',
      default: [{ item: '#999' }],
      color: [{ item: '#999' }],
    };
  }
  return data;
}
// 生成样式设置配置：展示与布局、头部、宫格项样式
function generateStyleConfig() {
  let config = [];

  // 导航样式在三种展示方式下都生效，不随排列方式隐藏
  config.push(
    {
      components: toolCom.c_title,
      configNme: 'titleLeft',
    },
    {
      components: toolCom.c_radio,
      configNme: 'navDisplayStyle',
    },
  );

  // 列表展示为固定布局，不提供排列相关的展示选项
  if (type2 !== 2) {
    config.push(
      {
        components: toolCom.c_radio,
        configNme: 'showConfig',
      },
      // 排列展示与宫格展示都按「单行显示」设置单行数量
      {
        components: toolCom.c_radio,
        configNme: type2 === 0 ? 'number' : 'gridStyle',
      },
    );
    // 分页滑动才需要设置显示行数
    if (type === 1) {
      config.push({
        components: toolCom.c_radio,
        configNme: 'rowsNum',
      });
    }
  }

  // 指示器仅分页滑动时生效，紧跟在展示设置之后
  if (type != 0) {
    config = config.concat(twoStyle);
    // 自定义色调才显示选中/常规颜色
    if (type3 != 0) {
      config = config.concat(threeStyle);
    }
  }

  // 头部开关、头部文字与头部样式集中放置，避免内容与样式分散
  config.push({
    components: toolCom.c_header_switch,
    configNme: 'headerConfig',
  });
  if (headerEnable) {
    config.push(
      {
        components: toolCom.c_text_config,
        configNme: 'leftTopText',
      },
      {
        components: toolCom.c_text_config,
        configNme: 'rightTopText',
      },
      {
        components: toolCom.c_header_style,
        configNme: 'headerStyle',
      },
    );
  }

  // 宫格展示时，图片圆角并入宫格项样式，紧跟在「圆角」之后
  if (type2 === 1) {
    config = config.concat(gridItemStyleConfig);
    if (navStyle !== 2) {
      config = config.concat(filletImgConfig);
    }
  } else if (navStyle !== 2) {
    // 排列/列表展示没有宫格项样式，图片圆角保留独立分组
    config = config.concat(oneStyle);
  }

  // 列表展示的菜单项带分割线与右侧箭头，仅在列表展示下提供线条与箭头样式设置
  if (type2 === 2) {
    // 纯文字列表没有图片圆角，分组标题需单独补上，避免设置项挂到上一个分组里
    if (navStyle === 2) {
      config.push({
        components: toolCom.c_title,
        configNme: 'titleRight',
      });
    }
    config.push(
      {
        components: toolCom.c_radio,
        configNme: 'listLineStyle',
      },
      {
        components: toolCom.c_slider,
        configNme: 'listLineWidth',
      },
      {
        components: toolCom.c_bg_color,
        configNme: 'listLineColor',
      },
      {
        components: toolCom.c_bg_color,
        configNme: 'listArrowColor',
      },
    );
  }

  return config;
}
// 更新内容配置
function updateContentConfig() {
  // 内容设置/样式设置选项卡常驻面板顶部
  var tabArr = [
    {
      components: toolCom.c_set_up,
      configNme: 'setUp',
    },
  ];
  // 展示样式切换（排列/宫格/列表）归属样式设置
  var styleSwitchArr = [
    {
      components: toolCom.c_card_select,
      configNme: 'menuStyleConfig',
      cardTitle: '样式风格',
      cardDesc: '',
    },
  ];

  if (setUp == 0) {
    // 内容设置：只保留菜单列表，展示与布局类选项全部在样式设置
    rCom.value = tabArr.concat(twoContent);
  } else {
    rCom.value = tabArr.concat(styleSwitchArr).concat(generateStyleConfig()).concat(fourStyle);
  }
}
</script>

<style scoped></style>
