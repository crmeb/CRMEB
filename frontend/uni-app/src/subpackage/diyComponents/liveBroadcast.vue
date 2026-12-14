<template>
  <!-- 小程序直播：无直播间时整块不渲染，避免 common-wrapper 边距留白 -->
  <!-- #ifdef MP -->
  <view v-show="!isSortType && liveList.length">
    <common-wrapper :config="configData">
      <view class="mb-config" :style="[liveStyle]">
        <template v-if="dataConfig.styleConfig.tabVal == 0">
          <view class="live-wrapper-a">
            <navigator :render-link="false"
              class="live-item-a"
              v-for="item in liveList"
              :key="item.id"
              :style="[liveWrapStyle]"
              :url="
                'plugin-private://wx2b03c6e691cd7370/pages/live-player-plugin?room_id=' +
                item.room_id +
                '&custom_params=' +
                customParams
              "
              hover-class="none"
            >
              <view class="img-box">
                <view
                  class="label-a acea-row row-middle"
                  v-if="item.live_status == 101"
                >
                  <text class="iconfont icon-ic_video1"></text>
                  <text>{{ $t(`直播中`) }}</text>
                </view>
                <view
                  class="label-b acea-row row-middle"
                  v-else-if="item.live_status == 102"
                >
                  <view class="txt acea-row row-middle">{{ $t(`预告`) }}</view>
                  <view class="msg">{{ item.show_time }}</view>
                </view>
                <view
                  class="label-c acea-row row-middle"
                  v-else-if="item.live_status == 103"
                >
                  <text>{{ $t(`回放`) }}</text>
                </view>
                <easy-loadimage
                  mode="widthFix"
                  :image-src="item.cover_img"
                  :borderRadius="imgStyle"
                  width="100%"
                  height="400rpx"
                ></easy-loadimage>
              </view>
              <view class="info">
                <view class="title line2" v-if="titleShow">{{
                  item.name
                }}</view>
                <view class="people acea-row row-middle" v-if="anchorShow">
                  <image
                    :src="item.anchor_img || fImg"
                    class="w-40 h-40 borderRadius20 mr-12"
                  ></image>
                  <text>{{ $t(`主播`) }}：{{ item.anchor_name }}</text>
                </view>
              </view>
            </navigator>
          </view>
        </template>
        <template v-else-if="dataConfig.styleConfig.tabVal == 1">
          <view class="live-wrapper-b">
            <navigator :render-link="false"
              class="live-item acea-row"
              v-for="item in liveList"
              :key="item.id"
              :style="[liveWrapStyle]"
              :url="
                'plugin-private://wx2b03c6e691cd7370/pages/live-player-plugin?room_id=' +
                item.room_id +
                '&custom_params=' +
                customParams
              "
              hover-class="none"
            >
              <view class="img-box">
                <view class="label-a" v-if="item.live_status == 101">
                  <text class="iconfont icon-ic_video1"></text>
                  <text>{{ $t(`直播中`) }}</text>
                </view>
                <view class="label-b" v-else-if="item.live_status == 102">
                  <view class="txt acea-row row-middle">{{ $t(`预告`) }}</view>
                  <view class="msg">{{ item.show_time }}</view>
                </view>
                <view class="label-c" v-else-if="item.live_status == 103">
                  <text>{{ $t(`回放`) }}</text>
                </view>
                <easy-loadimage
                  mode="widthFix"
                  :image-src="item.cover_img"
                  :borderRadius="imgStyle"
                  width="332rpx"
                  height="236rpx"
                ></easy-loadimage>
              </view>
              <view class="info acea-row row-column">
                <view class="title line2" v-if="titleShow">{{
                  item.name
                }}</view>
                <view class="goods-wrapper acea-row">
                  <view
                    class="goods-item mr-16"
                    v-for="(goodsItem, goodsIndex) in item.goods"
                    :key="goodsIndex"
                    v-if="goodsIndex < 3"
                  >
                    <easy-loadimage
                      mode="widthFix"
                      :image-src="goodsItem.cover_img"
                      width="96rpx"
                      height="96rpx"
                      borderRadius="8rpx"
                    ></easy-loadimage>
                    <view class="money" v-if="goodsIndex < 2"
                      >{{ $t(`¥`) }}{{ goodsItem.price }}</view
                    >
                    <view class="num acea-row row-center-wrapper" v-else
                      >+5</view
                    >
                  </view>
                </view>
              </view>
            </navigator>
          </view>
        </template>
        <template v-else-if="dataConfig.styleConfig.tabVal == 2">
          <view class="live-wrapper-c">
            <scroll-view class="scroll-view" scroll-x="true">
              <navigator :render-link="false"
                class="live-item"
                v-for="item in liveList"
                :key="item.id"
                :style="[liveWrapStyle]"
                :url="
                  'plugin-private://wx2b03c6e691cd7370/pages/live-player-plugin?room_id=' +
                  item.room_id +
                  '&custom_params=' +
                  customParams
                "
                hover-class="none"
              >
                <view class="img-box">
                  <view class="label-a" v-if="item.live_status == 101">
                    <text class="iconfont icon-ic_video1"></text>
                    <text>{{ $t(`直播中`) }}</text>
                  </view>
                  <view
                    class="label-b acea-row"
                    v-else-if="item.live_status == 102"
                  >
                    <view class="txt">{{ $t(`预告`) }}</view>
                    <view class="msg">{{ item.show_time }}</view>
                  </view>
                  <view class="label-c" v-else-if="item.live_status == 103">
                    <text>{{ $t(`回放`) }}</text>
                  </view>
                  <easy-loadimage
                    mode="widthFix"
                    :image-src="item.cover_img"
                    :borderRadius="imgStyle"
                    width="280rpx"
                    height="200rpx"
                  ></easy-loadimage>
                </view>
                <view class="info">
                  <view class="title line1" v-if="titleShow">{{
                    item.name
                  }}</view>
                  <view class="people acea-row row-middle" v-if="anchorShow">
                    <image
                      :src="item.anchor_img || fImg"
                      class="w-40 h-40 borderRadius20 mr-12"
                    ></image>
                    <text>{{ $t(`主播`) }}：{{ item.anchor_name }}</text>
                  </view>
                </view>
              </navigator>
            </scroll-view>
          </view>
        </template>
        <template v-else-if="dataConfig.styleConfig.tabVal == 3">
          <view class="live-wrapper-d">
            <template v-for="(item, index) in liveList" :key="item.id">
              <navigator :render-link="false"
                v-if="index"
                class="live-item-b"
                :style="[liveWrapStyle]"
                :url="
                  'plugin-private://wx2b03c6e691cd7370/pages/live-player-plugin?room_id=' +
                  item.room_id +
                  '&custom_params=' +
                  customParams
                "
                hover-class="none"
              >
                <view class="info">
                  <view class="acea-row row-middle">
                    <view
                      class="label-a acea-row row-middle"
                      v-if="item.live_status == 101"
                    >
                      <text class="iconfont icon-ic_video1"></text>
                      <text>{{ $t(`直播中`) }}</text>
                    </view>
                    <view
                      class="label-b acea-row row-middle"
                      v-else-if="item.live_status == 102"
                    >
                      <text>{{ $t(`预告`) }}</text>
                    </view>
                    <view
                      class="label-c acea-row row-middle"
                      v-else-if="item.live_status == 103"
                    >
                      <text>{{ $t(`回放`) }}</text>
                      <view class="title line1" v-if="titleShow">{{
                        item.name
                      }}</view>
                    </view>
                  </view>
                  <view class="people acea-row row-middle" v-if="anchorShow">
                    <image
                      :src="item.anchor_img || fImg"
                      class="w-40 h-40 borderRadius20 mr-12"
                    ></image>
                    <text>{{ $t(`主播`) }}：{{ item.anchor_name }}</text>
                    <text class="time">{{ item.show_time }}</text>
                  </view>
                </view>
              </navigator>
              <navigator :render-link="false"
                v-else
                class="live-item-a"
                :url="
                  'plugin-private://wx2b03c6e691cd7370/pages/live-player-plugin?room_id=' +
                  item.room_id +
                  '&custom_params=' +
                  customParams
                "
                hover-class="none"
              >
                <view class="img-box">
                  <view class="label-a" v-if="item.live_status == 101">
                    <text class="iconfont icon-ic_video1"></text>
                    <text>{{ $t(`直播中`) }}</text>
                  </view>
                  <view
                    class="label-b acea-row"
                    v-else-if="item.live_status == 102"
                  >
                    <view class="txt">{{ $t(`预告`) }}</view>
                    <view class="msg">{{ item.show_time }}</view>
                  </view>
                  <view
                    class="label-c acea-row row-middle"
                    v-else-if="item.live_status == 103"
                  >
                    <text>{{ $t(`回放`) }}</text>
                    <easy-loadimage
                      mode="widthFix"
                      :image-src="item.cover_img"
                      :borderRadius="imgStyle"
                      width="100%"
                      height="670rpx"
                    ></easy-loadimage>
                  </view>
                </view>
                <view
                  class="info"
                  :style="[imgStyle2]"
                  v-if="titleShow || anchorShow"
                >
                  <view class="title line1" v-if="titleShow">{{
                    item.name
                  }}</view>
                  <view class="people acea-row row-middle" v-if="anchorShow">
                    <image
                      :src="item.anchor_img || fImg"
                      class="w-40 h-40 borderRadius20 mr-12"
                    ></image>
                    <text>{{ $t(`主播`) }}：{{ item.anchor_name }}</text>
                  </view>
                </view>
              </navigator>
            </template>
          </view>
        </template>
      </view>
    </common-wrapper>
  </view>
  <!-- #endif -->
</template>

<script setup>
import { ref, computed, watch, onMounted } from "vue";
import { storeToRefs } from "pinia";
import commonWrapper from "./commonWrapper.vue";
import fImg from "@/static/images/f.png";
import { useAppStore } from "@/store/modules/app";
import { getLiveList as getLiveListApi } from "@/api/api.js";
import { LIMIT } from "@/config/app";

defineOptions({ name: "liveBroadcast" });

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
// 注：原文件 computed 键重复定义（mapGetters 在前被后者覆盖，uid 实际不存在），
// 此处按原始意图使用 store 的 uid
const { uid } = storeToRefs(appStore);

const listStyle = ref(0);
const mbConfig = ref(0);
const liveList = ref([]);
const customParams = ref(0);
const bg = ref("");
const titleColor = ref("");
const prConfig = ref("");
const boxShadow = ref("");
const itemStyle = ref(0);

const imgStyle = computed(() => {
  let borderRadius = `${props.dataConfig.filletImg.val * 2}rpx`;
  if (props.dataConfig.filletImg.type) {
    borderRadius = `${props.dataConfig.filletImg.valList[0].val * 2}rpx ${
      props.dataConfig.filletImg.valList[1].val * 2
    }rpx ${props.dataConfig.filletImg.valList[3].val * 2}rpx ${
      props.dataConfig.filletImg.valList[2].val * 2
    }rpx`;
  }
  return borderRadius;
});
const imgStyle2 = computed(() => {
  let borderRadius = `${props.dataConfig.filletImg.val * 2}rpx`;
  if (props.dataConfig.filletImg.type) {
    borderRadius = `0 0 ${
      props.dataConfig.filletImg.valList[3].val * 2
    }rpx ${props.dataConfig.filletImg.valList[2].val * 2}rpx`;
  }
  return {
    "border-radius": borderRadius,
  };
});
const configData = computed(() => {
  return {
    ...props.dataConfig,
    paddingConfig: {
      isAll: false,
      valList: [
        {
          val: props.dataConfig.topConfig
            ? props.dataConfig.topConfig.val
            : 0,
        },
        {
          val: props.dataConfig.prConfig ? props.dataConfig.prConfig.val : 0,
        },
        {
          val: props.dataConfig.bottomConfig
            ? props.dataConfig.bottomConfig.val
            : 0,
        },
        {
          val: props.dataConfig.prConfig ? props.dataConfig.prConfig.val : 0,
        },
      ],
    },
    marginConfig: {
      isAll: false,
      valList: [
        {
          val: props.dataConfig.mbConfig ? props.dataConfig.mbConfig.val : 0,
        },
        { val: 0 },
        { val: 0 },
        { val: 0 },
      ],
    },
    componentBgConfig: {
      color: [
        {
          item:
            props.dataConfig.bottomBgColor &&
            props.dataConfig.bottomBgColor.color &&
            props.dataConfig.bottomBgColor.color[0]
              ? props.dataConfig.bottomBgColor.color[0].item
              : "",
        },
      ],
    },
  };
});
const liveStyle = computed(() => {
  let borderRadius = `${props.dataConfig.fillet.val * 2}rpx`;
  if (props.dataConfig.fillet.type) {
    borderRadius = `${props.dataConfig.fillet.valList[0].val * 2}rpx ${
      props.dataConfig.fillet.valList[1].val * 2
    }rpx ${props.dataConfig.fillet.valList[3].val * 2}rpx ${
      props.dataConfig.fillet.valList[2].val * 2
    }rpx`;
  }
  const mc = props.dataConfig.moduleColor;
  const colors = mc && mc.color ? mc.color.map((c) => c.item).filter((c) => c) : [];
  return {
    "border-radius": borderRadius,
    // 未设置背景色时不输出背景，避免拼出非法渐变色停靠点
    background:
      colors.length > 1
        ? `linear-gradient(90deg, ${colors[0]} 0%, ${colors[1]} 100%)`
        : colors[0] || "",
  };
});
const liveWrapStyle = computed(() => {
  let marginTop = 0;
  let marginLeft = 0;
  let marginRight = 0;
  if (props.dataConfig.styleConfig.tabVal == 2) {
    marginLeft = `${props.dataConfig.liveConfig.val * 2}rpx`;
    marginRight = `${props.dataConfig.liveConfig.val * 2}rpx`;
  } else {
    marginTop = `${props.dataConfig.liveConfig.val * 2}rpx`;
  }
  return {
    "margin-top": marginTop,
    "margin-left": marginLeft,
    "margin-right": marginRight,
  };
});
const anchorShow = computed(() => {
  return props.dataConfig.checkboxInfo.type.includes(1);
});
const titleShow = computed(() => {
  return props.dataConfig.checkboxInfo.type.includes(0);
});

watch(
  uid,
  (newV, oldValue) => {
    getCustomParams();
  },
  { immediate: true, deep: true }
);

onMounted(() => {
  getLiveList();
});

function getCustomParams() {
  customParams.value = encodeURIComponent(
    JSON.stringify({
      pid: uid.value,
    }),
  );
}
function getLiveList() {
  let limit = LIMIT;
  getLiveListApi(
    1,
    props.dataConfig.numberConfig.val == undefined
      ? 10
      : props.dataConfig.numberConfig.val,
  )
    .then((res) => {
      liveList.value = res.data;
    })
    .catch((res) => {});
}

</script>

<style lang="scss">
.pageOn {
  border-radius: 16rpx;
}

.label-img {
  width: 20rpx !important;
  height: 20rpx !important;
}

.bgred-img {
  width: 21rpx !important;
  height: 22rpx !important;
}

.live-wrapper {
  position: relative;
  width: 100%;
  overflow: hidden;
  border-radius: 16rpx;

  image {
    width: 100%;
    height: 400rpx;
  }

  .live-top {
    z-index: 20;
    position: absolute;
    left: 0;
    top: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    width: 180rpx;
    height: 54rpx;
    border-radius: 0rpx 0px 18rpx 0px;

    image {
      width: 30rpx;
      height: 30rpx;
      margin-right: 10rpx;
      /* #ifdef H5 */
      display: block;
      /* #endif */
    }
  }

  .live-title {
    position: absolute;
    left: 0;
    bottom: 6rpx;
    width: 100%;
    height: 70rpx;
    line-height: 70rpx;
    text-align: center;
    font-size: 30rpx;
    color: #fff;
    background: rgba(0, 0, 0, 0.35);
  }

  &.mores {
    width: 100%;

    .item {
      position: relative;
      width: 320rpx;
      display: inline-block;
      border-radius: 16rpx;
      overflow: hidden;
      margin-right: 20rpx;

      image {
        width: 320rpx;
        height: 180rpx;
        border-radius: 16rpx;
      }

      .live-title {
        height: 40rpx;
        line-height: 40rpx;
        text-align: center;
        font-size: 22rpx;
      }

      .live-top {
        width: 120rpx;
        height: 36rpx;
        font-size: 22rpx;

        image {
          width: 20rpx;
          height: 20rpx;
        }
      }
    }
  }
}

.live-wrapper-a {
  padding: 20rpx;

  .live-item-a {
    &:first-child {
      margin-top: 0 !important;
    }

    .img-box {
      position: relative;
      height: 400rpx;
      overflow: hidden;
    }

    .info {
      padding: 24rpx 0 0;

      .title {
        font-size: 28rpx;
        line-height: 40rpx;
        color: #333333;
      }

      .people {
        margin-top: 12rpx;
        font-size: 24rpx;
        color: #999999;

        .image {
          margin-right: 12rpx;
        }
      }
    }

    .label-a {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx;
      border-radius: 0 20rpx 20rpx 0;
      background: linear-gradient(90deg, #ff2851 0%, #ff2851 100%);
      font-size: 22rpx;
      line-height: 40rpx;
      color: #ffffff;
    }

    .label-b {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx 0 0;
      border-radius: 0 20rpx 20rpx 0;
      background: rgba(0, 0, 0, 0.2);
      font-size: 22rpx;
      color: #ffffff;

      .txt {
        height: 40rpx;
        padding: 0 16rpx;
        border-radius: 0 20rpx 20rpx 0;
        margin-right: 12rpx;
        background: linear-gradient(90deg, #208ff2 0%, #3fa6ff 98%);
      }
    }

    .label-c {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx;
      border-radius: 0 20rpx 20rpx 0;
      background: linear-gradient(90deg, #6d80ac 0%, #889ebd 100%);
      font-size: 22rpx;
      color: #ffffff;
    }
  }
}

.live-wrapper-b {
  padding: 20rpx;

  .live-item {
    &:first-child {
      margin-top: 0 !important;
    }

    .img-box {
      position: relative;
      width: 332rpx;
      height: 236rpx;
      overflow: hidden;
    }

    .info {
      flex: 1;
      padding: 20rpx 0 24rpx 20rpx;

      .title {
        flex: 1;
        font-size: 28rpx;
        line-height: 40rpx;
        color: #333333;
      }
    }
  }

  .label-a {
    position: absolute;
    top: 12rpx;
    left: 12rpx;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx;
    border-radius: 18rpx;
    background: linear-gradient(90deg, #ff2851 0%, #ff2851 100%);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;
  }

  .label-b {
    position: absolute;
    top: 12rpx;
    left: 12rpx;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx 0 0;
    border-radius: 18rpx;
    background: rgba(0, 0, 0, 0.2);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;

    .txt {
      height: 36rpx;
      padding: 0 12rpx;
      border-radius: 18rpx;
      margin-right: 12rpx;
      background: linear-gradient(90deg, #208ff2 0%, #3fa6ff 98%);
    }
  }

  .label-c {
    position: absolute;
    top: 12rpx;
    left: 12rpx;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx;
    border-radius: 18rpx;
    background: linear-gradient(90deg, #6d80ac 0%, #889ebd 100%);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;
  }

  .goods-wrapper {
    margin-top: 16rpx;

    .goods-item {
      position: relative;
      width: 96rpx;
      height: 96rpx;
      &:nth-child(3n) {
        margin-right: 0;
      }
    }

    .money {
      position: absolute;
      right: 0;
      bottom: 0;
      left: 0;
      height: 26rpx;
      background: rgba(0, 0, 0, 0.3);
      text-align: center;
      font-size: 22rpx;
      line-height: 26rpx;
      color: #ffffff;
    }

    .num {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.35);
      font-size: 28rpx;
      color: #fefefe;
      border-radius: 8rpx;
    }
  }
}

.live-wrapper-c {
  padding: 20rpx;

  .scroll-view {
    white-space: nowrap;
  }

  .live-item {
    display: inline-block;
    width: 280rpx;

    + .live-item {
      margin-left: 0 !important;
    }

    .img-box {
      position: relative;
      width: 280rpx;
      height: 200rpx;
      overflow: hidden;
    }

    .info {
      padding-top: 16rpx;

      .title {
        font-size: 28rpx;
        line-height: 40rpx;
        color: #333333;
      }

      .people {
        margin-top: 12rpx;
        font-size: 24rpx;
        color: #999999;

        .image {
          margin-right: 12rpx;
        }
      }
    }
  }

  .label-a {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx;
    border-radius: 16rpx 0rpx 20rpx 0rpx;
    background: linear-gradient(90deg, #ff2851 0%, #ff2851 100%);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;

    .iconfont {
      margin-right: 8rpx;
      font-size: 24rpx;
    }
  }

  .label-b {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx 0 0;
    border-radius: 16rpx 0rpx 20rpx 0rpx;
    background: rgba(0, 0, 0, 0.2);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;

    .txt {
      height: 36rpx;
      padding: 0 12rpx;
      border-radius: 16rpx 0rpx 20rpx 0rpx;
      margin-right: 12rpx;
      background: linear-gradient(90deg, #208ff2 0%, #3fa6ff 98%);
    }
  }

  .label-c {
    position: absolute;
    top: 0;
    left: 0;
    z-index: 2;
    height: 36rpx;
    padding: 0 12rpx;
    border-radius: 16rpx 0rpx 20rpx 0rpx;
    background: linear-gradient(90deg, #6d80ac 0%, #889ebd 100%);
    font-size: 22rpx;
    line-height: 36rpx;
    color: #ffffff;
  }
}

.live-wrapper-d {
  padding: 20rpx;

  .live-item-a {
    position: relative;
    overflow: hidden;

    .img-box {
      width: 100%;
      height: 670rpx;
      overflow: hidden;
    }

    .info {
      position: absolute;
      right: 0;
      bottom: 0;
      left: 0;
      padding: 24rpx;
      background: rgba(0, 0, 0, 0.2);

      .title {
        font-size: 28rpx;
        line-height: 40rpx;
        color: #ffffff;
      }

      .people {
        margin-top: 12rpx;
        font-size: 24rpx;
        color: #ffffff;

        .image {
          margin-right: 12rpx;
        }
      }
    }

    .label-a {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx;
      border-radius: 0 20rpx 20rpx 0;
      background: linear-gradient(90deg, #ff2851 0%, #ff2851 100%);
      font-size: 22rpx;
      color: #ffffff;
    }

    .label-b {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx 0 0;
      border-radius: 0 20rpx 20rpx 0;
      background: rgba(0, 0, 0, 0.2);
      font-size: 22rpx;
      color: #ffffff;

      .txt {
        height: 40rpx;
        padding: 0 16rpx;
        border-radius: 0 20rpx 20rpx 0;
        margin-right: 12rpx;
        background: linear-gradient(90deg, #208ff2 0%, #3fa6ff 98%);
      }
    }

    .label-c {
      position: absolute;
      top: 24rpx;
      left: 0;
      z-index: 2;
      height: 40rpx;
      padding: 0 16rpx;
      border-radius: 0 20rpx 20rpx 0;
      background: linear-gradient(90deg, #6d80ac 0%, #889ebd 100%);
      font-size: 22rpx;
      color: #ffffff;
    }
  }

  .live-item-b {
    padding: 24rpx 24rpx 20rpx;
    border: 1rpx solid #eeeeee;
    border-radius: 16rpx;
    margin-top: 20rpx;

    .title {
      flex: 1;
      font-size: 28rpx;
      line-height: 40rpx;
      color: #333333;
    }

    .people {
      margin-top: 16rpx;
      font-size: 24rpx;
      color: #999999;

      .time {
        padding-left: 12rpx;
        margin-left: 12rpx;
        border-left: 1rpx solid #eeeeee;
        line-height: 22rpx;
      }
    }

    .label-a {
      height: 32rpx;
      padding: 0 12rpx;
      border-radius: 8rpx;
      margin-right: 16rpx;
      background: linear-gradient(90deg, #ff2851 0%, #ff2851 100%);
      font-size: 20rpx;
      color: #ffffff;
    }

    .label-b {
      height: 32rpx;
      padding: 0 12rpx;
      border-radius: 8rpx;
      margin-right: 16rpx;
      background: linear-gradient(90deg, #208ff2 0%, #3fa6ff 98%);
      font-size: 20rpx;
      color: #ffffff;
    }

    .label-c {
      height: 32rpx;
      padding: 0 12rpx;
      border-radius: 8rpx;
      margin-right: 16rpx;
      background: linear-gradient(90deg, #6d80ac 0%, #889ebd 100%);
      font-size: 20rpx;
      color: #ffffff;
    }
  }
}

.bgblue {
  width: 220rpx;
  height: 38rpx;
  background: rgba(0, 0, 0, 0.36);
  overflow: hidden;

  .txt {
    position: relative;
    left: -5rpx;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 38px;
    height: 100%;
    text-align: center;
    background: linear-gradient(270deg, #2fa1f5 0%, #0076ff 100%);
  }
}

.title-box {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20rpx;
  font-size: 32rpx;

  .more {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26rpx;
    color: #999;

    .iconfont {
      font-size: 26rpx;
      margin-top: 8rpx;
    }
  }
}
</style>
