<template>
  <!-- 在线客服 -->
  <view class="custmer" v-show="!isSortType">
    <!-- #ifdef H5 || APP-PLUS -->
    <view
      class="customerService"
      :style="positionStyle"
      @touchstart="setTouchStart"
      @touchmove.stop.prevent="setTouchMove"
      @click="licks"
    >
      <view class="pictrue">
        <image :src="logoConfig"></image>
      </view>
    </view>
    <!-- #endif -->
    <!-- #ifdef MP -->
    <view
      class="customerService"
      :style="positionStyle"
      @touchstart="setTouchStart"
      @touchmove.stop.prevent="setTouchMove"
      v-if="routineContact === 0"
      @click="licks"
    >
      <view class="pictrue">
        <image :src="logoConfig"></image>
      </view>
    </view>
    <button
      class="customerService-sty"
      :style="positionStyle"
      @touchstart="setTouchStart"
      @touchmove.stop.prevent="setTouchMove"
      open-type="contact"
      v-if="routineContact === 1"
    >
      <image class="pictrue" :src="logoConfig"></image>
    </button>
    <!-- #endif -->
  </view>
</template>

<script setup>
import { ref, computed } from "vue";
import { storeToRefs } from "pinia";
import { useAppStore } from "@/store/modules/app";
import { getCustomer } from "@/utils/index.js";
import util from "@/utils/util.js";

defineOptions({ name: "customerService" });

const props = defineProps({
  dataConfig: {
    type: Object,
    default: () => ({}),
  },
  isSortType: {
    type: [String, Number],
    default: 0,
  },
});

const appStore = useAppStore();
const { userInfo } = storeToRefs(appStore);

const routineContact = ref(parseFloat(props.dataConfig.routine_contact_type));
const logoConfig = ref(props.dataConfig.logoConfig.url);

// 可拖动范围按屏幕实际宽高计算：历史固定 545px 的边界会让大屏下半屏拖不到，也不能拖到另一侧
const { windowWidth, windowHeight } = uni.getSystemInfoSync();
const btnSize = uni.upx2px(86);
const edge = uni.upx2px(20);
const maxLeft = Math.max(windowWidth - btnSize, 0);
const maxTop = Math.max(windowHeight - btnSize, 0);

// 上下位置：优先取「上下位置」配置（0-90 的屏高百分比，0 也是有效值）；
// 历史模板没有该字段时沿用原外边距（此前外边距即纵向位置），都未设置时落到默认的 80%
function resolveTopPercent() {
  const top = props.dataConfig.topConfig;
  if (top) return Math.min(Math.max(Number(top.val) || 0, 0), 90);
  const marginVal = Number(props.dataConfig.marginConfig && props.dataConfig.marginConfig.val) || 0;
  return marginVal ? Math.min(marginVal, 80) : 80;
}
// 初始位置：左右按「展示位置」贴边，上下把百分比换算成像素，统一夹在可拖动范围内
const posLeft = ref(
  props.dataConfig.locationConfig.tabVal
    ? Math.min(Math.max(windowWidth - btnSize - edge, 0), maxLeft)
    : Math.min(edge, maxLeft)
);
const posTop = ref(Math.min(Math.round((windowHeight * resolveTopPercent()) / 100), maxTop));
const positionStyle = computed(() => ({
  left: posLeft.value + 'px',
  top: posTop.value + 'px',
  right: 'auto',
}));

let startX = 0;
let startY = 0;
let startLeft = 0;
let startTop = 0;

function setTouchStart(e) {
  startX = e.touches[0].clientX;
  startY = e.touches[0].clientY;
  startLeft = posLeft.value;
  startTop = posTop.value;
}

// 上下左右自由拖动，坐标按屏幕边界夹取，按钮不会移出可视区
function setTouchMove(e) {
  posLeft.value = Math.min(Math.max(startLeft + e.touches[0].clientX - startX, 0), maxLeft);
  posTop.value = Math.min(Math.max(startTop + e.touches[0].clientY - startY, 0), maxTop);
}

function licks() {
  if (props.dataConfig.buttonConfig.tabVal) {
    getCustomer(`/pages/extension/customer_list/chat`);
  } else {
    util.JumpPath(props.dataConfig.logoConfig.link);
  }
}
</script>

<style lang="scss">
.custmer {
  touch-action: none;
}
.customerService,
.customerService-sty {
  position: fixed;
  right: 20rpx;
  z-index: 40;
  .pictrue {
    width: 86rpx;
    height: 86rpx;
    border-radius: 50%;

    image {
      width: 100%;
      height: 100%;
      border-radius: 50%;
    }
  }
}
.customerService-sty {
  background-color: rgba(0, 0, 0, 0) !important;
}
</style>
