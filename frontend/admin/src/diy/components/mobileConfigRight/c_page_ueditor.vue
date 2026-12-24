<template>
  <div class="box" v-if="configData" data-diy-rich-text>
    <WangEditor
      :key="configObj.id ?? configObj.timestamp"
      :content="configData.val"
      style="width: 100%; height: 60%"
      @editorContent="getEditorContent"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';
import WangEditor from '@/components/wangEditor/index.vue';
import './richTextLayout';

defineOptions({ name: 'c_page_ueditor' });

const props = defineProps({
  configObj: {
    type: Object,
  },
  configNme: {
    type: String,
  },
});

const configData = computed(() => props.configObj[props.configNme]);

function getEditorContent(data) {
  configData.value.val = data;
}
</script>

<style scoped lang="scss">
.box {
  padding: 0 15px;
}
</style>
