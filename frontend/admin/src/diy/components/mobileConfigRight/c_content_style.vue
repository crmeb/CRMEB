<template>
  <div class="content-style" v-if="showGroup">
    <section class="style-group">
      <div class="style-group__title">内容区</div>
      <c_bg_color
        v-if="configObj.bgColor"
        :configObj="configObj"
        :configNme="configObj.bgColor2 && !configObj.styleConfig?.tabVal ? 'bgColor2' : 'bgColor'"
        label="内容区背景"
      ></c_bg_color>
      <c_bg_color :configObj="configObj" configNme="textColor" v-if="configObj.textColor"></c_bg_color>
    </section>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import c_bg_color from './c_bg_color';

defineOptions({ name: 'c_content_style' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
});

// bgColor、textColor 由组件自身模板消费，组件没有对应字段时不展示该分组
const showGroup = computed(() => !!(props.configObj && (props.configObj.bgColor || props.configObj.textColor)));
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
}
</style>
