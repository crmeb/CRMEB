<template>
  <div class="common-style" v-if="readyConfig">
    <c_title :configObj="configObj" configNme="titleCurrency" v-if="configObj.titleCurrency"></c_title>
    <!-- <c_slider :configObj="configObj" configNme="zIndexConfig" v-if="configObj.zIndexConfig"></c_slider> -->

    <!-- 组件容器：包裹组件的背景盒（背景设置 / 背景颜色 / 渐变方向） -->
    <section class="style-group">
      <div class="style-group__title">组件容器</div>
      <template v-if="configObj.componentBgConfig">
        <c_radio :configObj="configObj" configNme="componentBgConfig" label="背景设置"></c_radio>
        <div v-if="configObj.componentBgConfig.tabVal == 0">
          <c_bg_color :configObj="configObj.componentBgConfig" configNme="colorConfig"></c_bg_color>
          <c_radio :configObj="configObj.componentBgConfig" configNme="colorDirection"></c_radio>
        </div>
        <div v-if="configObj.componentBgConfig.tabVal == 1">
          <c_upload_img :configObj="configObj.componentBgConfig" configNme="imageConfig"></c_upload_img>
        </div>
      </template>
    </section>

    <!-- 圆角与内外边距 -->
    <section class="style-group">
      <div class="style-group__title">圆角与内外边距</div>
      <c_fillet :configObj="configObj" configNme="fillet"></c_fillet>
      <c_margin_style :configObj="configObj" configNme="marginConfig"></c_margin_style>
      <c_margin_style :configObj="configObj" configNme="paddingConfig"></c_margin_style>
    </section>

    <!-- 边框与阴影 -->
    <section class="style-group">
      <div class="style-group__title">边框与阴影</div>
      <template v-if="configObj.borderConfig">
        <c_radio :configObj="configObj" configNme="borderConfig"></c_radio>
        <div v-if="configObj.borderConfig.tabVal == 1">
          <c_radio :configObj="configObj.borderConfig" configNme="styleConfig"></c_radio>
          <c_slider :configObj="configObj.borderConfig" configNme="widthConfig"></c_slider>
          <c_bg_color :configObj="configObj.borderConfig" configNme="colorConfig"></c_bg_color>
        </div>
      </template>
      <template v-if="configObj.shadowConfig">
        <c_radio :configObj="configObj" configNme="shadowConfig"></c_radio>
        <div v-if="configObj.shadowConfig.tabVal == 1">
          <c_bg_color :configObj="configObj.shadowConfig" configNme="colorConfig"></c_bg_color>
          <c_slider :configObj="configObj.shadowConfig" configNme="xConfig"></c_slider>
          <c_slider :configObj="configObj.shadowConfig" configNme="yConfig"></c_slider>
          <c_slider :configObj="configObj.shadowConfig" configNme="blurConfig"></c_slider>
          <c_slider :configObj="configObj.shadowConfig" configNme="spreadConfig"></c_slider>
        </div>
      </template>
    </section>

    <!-- 底部背景：主背景 moduleColor 优先，bottomBgColor 仅在其未设置时生效，两个字段都保留以免历史数据丢失 -->
    <section class="style-group">
      <div class="style-group__title">底部背景</div>
      <c_bg_color :configObj="configObj" configNme="moduleColor" label="底部背景"></c_bg_color>
      <c_bg_color :configObj="configObj" configNme="bottomBgColor" label="兜底底色"></c_bg_color>
      <div class="style-group__tip">优先使用底部背景，未设置时使用兜底底色</div>
    </section>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue';
import c_title from './c_title';
import c_bg_color from './c_bg_color';
import c_margin_style from './c_margin_style';
import c_fillet from './c_fillet';
import c_slider from './c_slider';
import c_radio from './c_radio';
import c_upload_img from './c_upload_img';

defineOptions({ name: 'c_common_style' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
});

// 部分面板挂载后才回填配置。给空占位对象补样式会覆盖画布配置，触发面板反复重建。
const readyConfig = computed(() => {
  const config = props.configObj;
  return config && Object.keys(config).length ? config : null;
});

// 容器背景统一支持渐变：历史单色配置补成“起止同色”的双色，
// 渲染结果与纯色等价（linear-gradient 起止同色），面板才会出现第二色值与渐变方向
function ensureGradientColor(config) {
  if (!config || !Array.isArray(config.color) || !config.color.length) return;

  const first = config.color[0].item;
  if (!Array.isArray(config.default)) config.default = [{ item: first }];
  if (config.color.length < 2) config.color.push({ item: first });
  if (config.default.length < 2) config.default.push({ item: first });
}

// 通用样式对所有组件保持一致：缺失字段补齐统一默认值（背景圆角/外边距/内边距 10），
// 与管理端、移动端 commonWrapper 的兜底取值保持一致
function ensureStyleFields(config) {
  if (!config) return;

  if (!config.moduleColor) {
    config.moduleColor = {
      title: '组件背景',
      color: [{ item: '' }, { item: '' }],
      default: [{ item: '' }, { item: '' }],
    };
  }

  if (!config.componentBgConfig) {
    config.componentBgConfig = {
      title: '背景设置',
      tabVal: 0,
      tabList: [{ name: '颜色' }, { name: '图片' }],
      colorConfig: {
        title: '背景颜色',
        color: [{ item: '' }, { item: '' }],
        default: [{ item: '' }, { item: '' }],
      },
      colorDirection: {
        title: '渐变方向',
        tabVal: 0,
        tabList: [{ name: '横向' }, { name: '纵向' }, { name: '左斜' }, { name: '右斜' }],
      },
      imageConfig: {
        header: '背景图片',
        title: '',
        name: '上传图片',
        type: 'code',
        url: '',
        info: '建议尺寸：750px * 400px',
      },
    };
  } else {
    // 历史组件只给了单色或没给切换项，补齐后才能设置渐变与图片背景
    if (!config.componentBgConfig.tabList) {
      config.componentBgConfig.tabList = [{ name: '颜色' }, { name: '图片' }];
    }
    if (!config.componentBgConfig.colorDirection) {
      config.componentBgConfig.colorDirection = {
        title: '渐变方向',
        tabVal: 0,
        tabList: [{ name: '横向' }, { name: '纵向' }, { name: '左斜' }, { name: '右斜' }],
      };
    }
  }

  ensureGradientColor(config.componentBgConfig.colorConfig);
  ensureGradientColor(config.moduleColor);

  if (!config.fillet) {
    config.fillet = {
      title: '背景圆角',
      type: 0,
      val: 10,
      min: 0,
      valList: [{ val: 10 }, { val: 10 }, { val: 10 }, { val: 10 }],
    };
  }

  if (!config.marginConfig) {
    config.marginConfig = {
      title: '外边距',
      val: 10,
      min: 0,
      max: 100,
      isAll: false,
      valList: [{ val: 10 }, { val: 10 }, { val: 10 }, { val: 10 }],
    };
  }

  if (!config.paddingConfig) {
    config.paddingConfig = {
      title: '内边距',
      val: 10,
      min: 0,
      max: 100,
      isAll: false,
      valList: [{ val: 10 }, { val: 10 }, { val: 10 }, { val: 10 }],
    };
  }

  // 边框四项设置（显示 / 样式 / 粗细 / 颜色）统一挂在 borderConfig 下，渲染层同样从 borderConfig 读取
  const borderDefault = {
    title: '边框设置',
    tabVal: 0,
    tabList: [{ name: '隐藏' }, { name: '显示' }],
    val: 0,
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
      color: [{ item: '#e5e5e5' }],
      default: [{ item: '#e5e5e5' }],
    },
  };
  if (!config.borderConfig) {
    config.borderConfig = borderDefault;
  } else {
    // 历史数据可能只存了主开关，补齐缺失子项，避免面板少行
    const borderConfig = config.borderConfig;
    if (!borderConfig.styleConfig) borderConfig.styleConfig = borderDefault.styleConfig;
    if (!borderConfig.widthConfig) borderConfig.widthConfig = borderDefault.widthConfig;
    if (!borderConfig.colorConfig) borderConfig.colorConfig = borderDefault.colorConfig;
    if (!borderConfig.tabList) {
      borderConfig.title = borderConfig.title || borderDefault.title;
      borderConfig.tabVal = borderConfig.tabVal || 0;
      borderConfig.tabList = borderDefault.tabList;
    }
  }

  if (!config.shadowConfig) {
    config.shadowConfig = {
      title: '阴影设置',
      tabVal: 0,
      tabList: [{ name: '隐藏' }, { name: '显示' }],
      val: 0,
      colorConfig: {
        title: '阴影颜色',
        color: [{ item: 'rgba(0,0,0,0.1)' }],
        default: [{ item: 'rgba(0,0,0,0.1)' }],
      },
      xConfig: { title: 'X轴偏移', val: 0, min: -50 },
      yConfig: { title: 'Y轴偏移', val: 0, min: -50 },
      blurConfig: { title: '模糊半径', val: 10, min: 0 },
      spreadConfig: { title: '扩展半径', val: 0, min: -50 },
    };
  }

  if (!config.bottomBgColor) {
    config.bottomBgColor = {
      title: '底部背景',
      color: [{ item: '' }],
      default: [{ item: '' }],
    };
  }
}

watch(readyConfig, ensureStyleFields, { immediate: true });
</script>

<style scoped lang="scss">
.style-group {
  &__title {
    display: flex;
    align-items: center;
    margin: 8px 15px 6px;
    font-size: 12px;
    font-weight: 500;
    line-height: 18px;
    color: var(--prev-color-text-primary);

    &::before {
      content: '';
      width: 2px;
      height: 12px;
      margin-right: 6px;
      border-radius: 1px;
      background: var(--prev-color-primary);
    }

    &::after {
      content: '';
      flex: 1;
      height: 1px;
      margin-left: 10px;
      background: var(--prev-border-color-lighter);
    }
  }

  &__tip {
    margin: 0 15px 12px;
    font-size: 12px;
    line-height: 18px;
    color: #999;
  }
}
</style>
