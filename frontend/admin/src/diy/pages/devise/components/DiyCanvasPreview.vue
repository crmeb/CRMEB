<template>
  <div class="wrapper-con">
    <div class="content">
      <div class="design-stage">
        <div class="device">
          <div class="device-top">
            <div class="device-meta">
              <span class="device-meta__name">手机画布</span>
              <span class="device-meta__size">375px</span>
            </div>
            <div class="canvas-actions" v-if="pageId !== 0">
              <el-button class="data" @click="$emit('open-page-settings')">页面设置</el-button>
              <el-button class="data" @click="$emit('open-save-modal')">另存模板</el-button>
              <el-button class="data" @click="$emit('reset')">重置</el-button>
              <el-button v-db-click v-if="!isMicroPage" class="data" @click="$emit('save-cover')">保存为封面</el-button>
            </div>
          </div>
          <div class="device-frame">
            <div class="device-screen"
              :class="{ 'has-foot': (pageType == 'home' && !isMicroPage && pageFooterType != 1) || pageType == 'detail' }">
              <div class="contxt">
                <div class="overflowy device-head">
                  <div class="picture"><img src="@/assets/images/electric.png" /></div>
                  <div v-if="pageType == 'home'"
                    class="page-title"
                    :class="{ on: activeIndex == -100 }"
                    @click="$emit('select-title')">
                    {{ titleTxt }}
                    <div class="delete-box"></div>
                    <div class="handle"></div>
                  </div>
                </div>
                <div class="scrollCon">
                  <div class="scroll-box"
                    :class="
                      picTxt && tabValTxt == 2
                        ? 'fullsize noRepeat'
                        : picTxt && tabValTxt == 1
                        ? 'repeat ysize'
                        : 'noRepeat ysize'
                    "
                    :style="
                      'background-color:' +
                      (colorTxt ? colorPickerTxt : '') +
                      ';background-image: url(' +
                      (picTxt ? picUrlTxt : '') +
                      ');min-height:100%;'
                    "
                    id="imgContainer">
                    <div v-if="!mConfig.length" class="canvas-empty">
                      <p>从左侧添加组件</p>
                      <span>点击或拖到画布上，按顺序拼页面</span>
                    </div>
                    <draggable class="dragArea list-group"
                      :list="mConfig"
                      group="people"
                      @change="$emit('drag-change', $event)"
                      filter=".top"
                      :move="onMove"
                      animation="300"
                      :item-key="getDraggableItemKey">
                      <template #item="{ element: item, index: key }">
                        <div class="mConfig-item"
                          v-show="!isFloatingItem(item)"
                          :class="{
                            on: activeIndex == key,
                            top: item.name == 'search_box' || item.name == 'nav_bar',
                            hide: defaultArrays[item.num] && defaultArrays[item.num].isHide,
                          }"
                          @click.stop="$emit('select-item', item, key)"
                          :style="
                            colorTxt
                              ? 'background-color:' + colorPickerTxt + ';'
                              : 'background-color: rgba(255,255,255, 0);'
                          ">
                          <div v-if="isCompDisabled(item)" class="disabled-comp-tip">
                            <span>「{{ item.cname }}」当前不可用，数据已保留</span>
                          </div>
                          <component v-else-if="!isFloatingItem(item)"
                            :is="resolveComp(item.name)"
                            :configData="propsObj"
                            :index="key"
                            :num="item.num"
                            :colorStyle="colorStyle"></component>
                          <div class="delete-box">
                            <div class="handleType">
                              <div class="iconfont"
                                :class="
                                  defaultArrays[item.num] && defaultArrays[item.num].isHide
                                    ? 'iconyincang'
                                    : 'iconxianshi'
                                "
                                :title="defaultArrays[item.num] && defaultArrays[item.num].isHide ? '显示' : '隐藏'"
                                @click.stop="$emit('hide-item', item)"></div>
                              <div class="iconfont iconshanchu3"
                                title="删除"
                                @click.stop="$emit('delete-item', item, key)"></div>
                              <div class="iconfont icona-fuzhi1"
                                title="复制"
                                @click.stop="$emit('duplicate-item', item, 0, key)"></div>
                              <div class="iconfont iconshang"
                                title="上移"
                                :class="key === 0 ? 'on' : ''"
                                @click.stop="$emit('move-item', item, key, 1)"></div>
                              <div class="iconfont iconxia"
                                title="下移"
                                :class="key === mConfig.length - 1 ? 'on' : ''"
                                @click.stop="$emit('move-item', item, key, 0)"></div>
                            </div>
                          </div>
                          <div class="handle"></div>
                          <div class="delete-name" :class="{ on: activeIndex == key }">
                            <span v-if="
                                item.name == 'home_custom_component' &&
                                defaultArrays[item.num] &&
                                defaultArrays[item.num].selectType
                              "
                              class="custom-badge">{{ getBadgeText(defaultArrays[item.num].selectType.activeValue) }}</span>
                            {{ item.cname }}
                          </div>
                        </div>
                      </template>
                    </draggable>
                  </div>
                </div>
                <div class="overflowy device-foot"
                  :class="{ 'is-floating': pageFooterType == 1 }"
                  v-if="pageType == 'home' && !isMicroPage">
                  <div class="page-foot"
                    @click="$emit('select-foot')"
                    :class="{ on: activeIndex == -101 }"
                    :style="pageFooterType == 1 ? 'bottom:' + pageFooterBottom + 'px' : ''">
                    <footPage></footPage>
                    <div class="delete-box"></div>
                    <div class="handle"></div>
                  </div>
                </div>
                <div class="overflowy device-foot" v-if="pageType == 'detail'">
                  <div class="page-foot" @click="$emit('select-bottom-menu')" :class="{ on: activeIndex == -102 }">
                    <home_bottom_menu :colorStyle="colorStyle"></home_bottom_menu>
                    <div class="delete-box"></div>
                    <div class="handle"></div>
                  </div>
                </div>
              </div>
              <!-- 客服/悬浮按钮：不参与纵向排列，按配置悬浮在画布之上 -->
              <div class="service-layer" v-if="floatingItems.length">
                <div v-for="item in floatingItems"
                  :key="getDraggableItemKey(item)"
                  class="service-float-item"
                  :class="{
                    on: activeIndex === floatingIndex(item),
                    hide: isFloatingHidden(item),
                    'is-left': isFloatingLeft(item),
                    dragging: isDraggingItem(item),
                  }"
                  :style="floatingStyle(item)"
                  @mousedown.stop.prevent="startFloatDrag(item, $event)"
                  @click.stop="$emit('select-item', item, floatingIndex(item))">
                  <component :is="resolveComp(item.name)" :num="item.num" :index="floatingIndex(item)"></component>
                  <div class="delete-box">
                    <div class="handleType">
                      <div class="iconfont"
                        :class="isFloatingHidden(item) ? 'iconyincang' : 'iconxianshi'"
                        :title="isFloatingHidden(item) ? '显示' : '隐藏'"
                        @click.stop="$emit('hide-item', item)"></div>
                      <div class="iconfont iconshanchu3"
                        title="删除"
                        @click.stop="$emit('delete-item', item, floatingIndex(item))"></div>
                    </div>
                  </div>
                  <div class="delete-name" :class="{ on: activeIndex === floatingIndex(item) }">
                    {{ isFloatingHidden(item) ? '已隐藏' : item.cname }}
                  </div>
                </div>
              </div>
              <!-- 手机底部指示横条：位于屏幕内底部，浮在页面内容之上 -->
              <div class="device-bar" aria-hidden="true"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import draggable from 'vuedraggable';
import { getDraggableItemKey } from '@/utils/draggableKey';
import footPage from '@diy/components/pagesFoot';
import home_bottom_menu from '@diy/components/mobilePage/home_bottom_menu.vue';

const props = defineProps({
  mConfig: { type: Array, required: true },
  pageType: { type: String, default: '' },
  isMicroPage: { type: Boolean, default: false },
  pageId: { type: [Number, String], default: '' },
  titleTxt: { type: String, default: '' },
  activeIndex: { type: Number, required: true },
  colorStyle: { type: Object, default: () => ({}) },
  propsObj: { type: Object, default: () => ({}) },
  defaultArrays: { type: Object, default: () => ({}) },
  colorTxt: { type: [Number, Boolean], default: 0 },
  colorPickerTxt: { type: String, default: '' },
  picTxt: { type: [Number, Boolean], default: 0 },
  tabValTxt: { type: [Number, String], default: 0 },
  picUrlTxt: { type: String, default: '' },
  pageFooterType: { type: [Number, String], default: 0 },
  pageFooterBottom: { type: [Number, String], default: 0 },
  resolveComp: { type: Function, required: true },
  isCompDisabled: { type: Function, required: true },
  getBadgeText: { type: Function, required: true },
  onMove: { type: Function, required: true },
});

const emit = defineEmits([
  'drag-change',
  'select-title',
  'select-foot',
  'select-bottom-menu',
  'select-item',
  'hide-item',
  'delete-item',
  'duplicate-item',
  'move-item',
  'float-position-change',
  'open-page-settings',
  'open-save-modal',
  'reset',
  'save-cover',
]);

// 悬浮类组件：在画布内绝对定位，不参与纵向排列（画布列表里保留节点以维持下标与排序一致）
const FLOATING_COMPONENTS = ['home_service'];
function isFloatingItem(item) {
  return !!item && FLOATING_COMPONENTS.includes(item.name);
}
const floatingItems = computed(() => props.mConfig.filter((item) => isFloatingItem(item)));
function floatingIndex(item) {
  return props.mConfig.indexOf(item);
}
function floatingConfig(item) {
  return props.defaultArrays[item.num] || {};
}
// 展示位置：0 左、1 右，与移动端 customerService 的 locationConfig 口径一致
function isFloatingLeft(item) {
  const locationConfig = floatingConfig(item).locationConfig;
  return !!locationConfig && Number(locationConfig.tabVal) === 0;
}
// 上下位置：优先「上下位置」配置（0-90 的屏高百分比）；历史模板没有该字段时沿用外边距换算，均未设置落到 80%
function floatingTop(item) {
  const config = floatingConfig(item);
  if (config.topConfig) {
    const val = Number(config.topConfig.val) || 0;
    return Math.min(Math.max(val, 0), 90);
  }
  const legacyVal = Number(config.marginConfig && config.marginConfig.val) || 0;
  return legacyVal ? Math.min(legacyVal, 80) : 80;
}
function floatingStyle(item) {
  // 拖动中跟手定位，松手后回落为「贴左/贴右 + 屏高百分比」的配置定位
  if (isDraggingItem(item)) {
    return { left: dragState.value.left + 'px', top: dragState.value.top + 'px', right: 'auto' };
  }
  const style = { top: floatingTop(item) + '%' };
  style[isFloatingLeft(item) ? 'left' : 'right'] = '10px';
  return style;
}
function isFloatingHidden(item) {
  return !!floatingConfig(item).isHide;
}

// ---- 画布内拖动悬浮按钮 ----
const dragState = ref(null);
function isDraggingItem(item) {
  return !!dragState.value && dragState.value.item === item && dragState.value.moved;
}
function startFloatDrag(item, event) {
  // 工具条上的隐藏/删除不进入拖拽
  if (event.button !== 0 || event.target.closest('.delete-box')) return;
  const block = event.currentTarget;
  const container = block.closest('.device-screen');
  if (!container) return;
  const containerRect = container.getBoundingClientRect();
  const blockRect = block.getBoundingClientRect();
  const startLeft = blockRect.left - containerRect.left;
  const startTop = blockRect.top - containerRect.top;
  dragState.value = {
    item,
    moved: false,
    startX: event.clientX,
    startY: event.clientY,
    startLeft,
    startTop,
    left: startLeft,
    top: startTop,
    width: blockRect.width,
    height: blockRect.height,
    containerWidth: containerRect.width,
    containerHeight: containerRect.height,
    maxLeft: containerRect.width - blockRect.width,
    maxTop: containerRect.height - blockRect.height,
  };
  window.addEventListener('mousemove', onFloatDragMove);
  window.addEventListener('mouseup', onFloatDragEnd);
}
function onFloatDragMove(event) {
  const state = dragState.value;
  if (!state) return;
  const dx = event.clientX - state.startX;
  const dy = event.clientY - state.startY;
  if (!state.moved && Math.abs(dx) < 3 && Math.abs(dy) < 3) return;
  state.moved = true;
  state.left = Math.min(Math.max(state.startLeft + dx, 0), state.maxLeft);
  state.top = Math.min(Math.max(state.startTop + dy, 0), state.maxTop);
  document.body.style.userSelect = 'none';
}
function onFloatDragEnd() {
  const state = dragState.value;
  window.removeEventListener('mousemove', onFloatDragMove);
  window.removeEventListener('mouseup', onFloatDragEnd);
  document.body.style.userSelect = '';
  dragState.value = null;
  if (!state || !state.moved) return;
  // 松手后自动写回配置：落在左半区贴左、右半区贴右，纵向按画布高度换算成屏高百分比
  const tabVal = state.left + state.width / 2 < state.containerWidth / 2 ? 0 : 1;
  const topConfig = floatingConfig(state.item).topConfig || {};
  const maxVal = Number(topConfig.max) || 90;
  const topVal = Math.min(Math.max(Math.round((state.top / state.containerHeight) * 100), 0), maxVal);
  emit('float-position-change', { item: state.item, tabVal, topVal });
  // 拖动结束同步选中，右侧「位置设置」直接显示拖动结果
  emit('select-item', state.item, floatingIndex(state.item));
}
</script>
