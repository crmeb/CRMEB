<!-- @FileDescription: 装修主题选择图标，复用菜单管理的图标选择弹窗（商城图标库） -->
<template>
  <SelectIcon v-model="visible" mode="mobile" :icons="mobileIcons" @select="handleSelect" />
</template>

<script setup>
import { ref } from 'vue';
import SelectIcon from '@/components/selectIcon/index.vue';
import iconData from '@/styles/font/mobile.json';

defineOptions({ name: 'c_icon_select' });

const emit = defineEmits(['select']);

const visible = ref(false);
const cssPrefix = iconData.css_prefix_text || 'icon-';
// 主题图标使用移动端同一套 iconfont（项目 993865），H5 端才能正常渲染
const mobileIcons = (iconData.glyphs || []).map((item) => ({
  value: cssPrefix + item.font_class,
  name: item.name,
  source: 'mobile',
  fontClass: 'mb-iconfont',
}));

function show() {
  visible.value = true;
}
function handleSelect(icon) {
  emit('select', icon);
}

defineExpose({ show });
</script>
