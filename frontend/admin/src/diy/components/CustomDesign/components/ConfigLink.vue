<template>
  <div>
    <el-form-item label="跳转链接">
      <div v-if="detailLabel">
        <el-radio-group v-model="curComponent.propValue.linkType" @change="onChange" style="margin-bottom: 2px">
          <el-radio label="url" value="url">网址链接</el-radio>
          <el-radio label="detail" value="detail">{{ detailLabel }}</el-radio>
        </el-radio-group>
      </div>
      <el-input
        v-if="!detailLabel || !curComponent.propValue.linkType || curComponent.propValue.linkType === 'url'"
        v-model="curComponent.propValue.link"
        placeholder="请输入链接"
        @change="onLinkChange"
      >
        <template #suffix><i class="el-icon-link" @click="getLink" /></template>
      </el-input>
    </el-form-item>
  </div>
</template>

<script setup>
import { computed, watch } from 'vue';

defineOptions({ name: 'ConfigLink' });

const props = defineProps({
  curComponent: {
    type: Object,
    required: true,
  },
  type: {
    type: String,
    default: 'user',
  },
  showLinkType: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['change', 'get-link']);

// 可选的详情跳转项：移动端 goDetail 只识别 goods/article/coupon 的 detail；用户类型没有详情页
const detailLabel = computed(() => {
  if (!props.showLinkType) return '';
  if (props.type === 'goods') return '商品详情';
  if (props.type === 'article') return '文章详情';
  if (props.type === 'coupon') return '优惠券详情';
  return '';
});

function onChange() {
  emit('change');
}
function onLinkChange() {
  // 没有详情选项时（用户类型），填写的链接必须标记为网址链接，移动端才会跳转
  if (!detailLabel.value) props.curComponent.propValue.linkType = 'url';
  onChange();
}
function getLink() {
  emit('get-link');
}

// 历史模板可能存过 goods/article/coupon 等旧跳转类型：有详情项时归一为 detail，无详情项时归一为 url，
// 避免单选框无匹配项、输入框又不显示，导致跳转表单整块消失
watch(
  () => [props.type, props.curComponent.propValue.linkType],
  () => {
    const propValue = props.curComponent.propValue;
    if (!propValue.linkType) return;
    if (detailLabel.value) {
      if (!['url', 'detail'].includes(propValue.linkType)) propValue.linkType = 'detail';
    } else if (propValue.linkType !== 'url') {
      propValue.linkType = 'url';
    }
  },
  { immediate: true },
);
</script>
