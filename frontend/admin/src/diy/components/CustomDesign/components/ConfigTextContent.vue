<template>
  <div>
    <el-form-item label="文本来源">
      <el-radio-group :model-value="source" @change="handleSourceChange">
        <el-radio label="custom" value="custom">自定义文本</el-radio>
        <el-radio label="data" value="data">{{ dataSourceLabel }}</el-radio>
      </el-radio-group>
    </el-form-item>
    <el-form-item label="文本标题" v-if="source === 'custom'">
      <el-input v-model="curComponent.propValue.text" placeholder="请填写文本" @change="onChange"></el-input>
    </el-form-item>
    <el-form-item label="信息类型" v-else>
      <el-select
        v-model="curComponent.propValue.fieldType"
        clearable
        placeholder="请选择信息类型"
        @change="handleFieldTypeChange"
        style="width: 100%"
      >
        <el-option
          v-for="item in currentFieldList"
          :key="item.value"
          :label="item.label"
          :value="item.value"
        ></el-option>
      </el-select>
    </el-form-item>
    <ConfigLink :curComponent="curComponent" :type="type" :showLinkType="true" @change="onChange" @get-link="getLink" />
  </div>
</template>

<script setup>
import { computed, watch } from 'vue';
import ConfigLink from './ConfigLink';

defineOptions({ name: 'ConfigTextContent' });

const props = defineProps({
  curComponent: {
    type: Object,
    required: true,
  },
  type: {
    type: String,
    default: 'user',
  },
  currentFieldList: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(['get-link', 'change']);

const dataSourceLabel = computed(() => {
  if (props.type === 'article') return '获取文章信息';
  if (props.type === 'coupon') return '获取优惠券信息';
  if (props.type === 'goods') return '获取商品信息';
  return '获取用户信息';
});

// 文本来源：选了数据字段即取数据信息，否则使用自定义文本
const source = computed(() => (props.curComponent.propValue.fieldType ? 'data' : 'custom'));

function handleSourceChange(val) {
  const propValue = props.curComponent.propValue;
  if (val === 'data') {
    if (!propValue.fieldType && props.currentFieldList.length) {
      setFieldType(props.currentFieldList[0].value);
    }
  } else {
    setFieldType('');
  }
  onChange();
}
function handleFieldTypeChange(val) {
  setFieldType(val);
  onChange();
}
// fieldType 与 typeLabel 同步维护：清空字段时一并清掉标签，避免画布仍显示旧的字段名
function setFieldType(val) {
  const propValue = props.curComponent.propValue;
  propValue.fieldType = val || '';
  const field = props.currentFieldList.find((item) => item.value === val);
  if (field) {
    propValue.typeLabel = field.label;
  } else {
    delete propValue.typeLabel;
  }
}
function getLink() {
  emit('get-link');
}
function onChange() {
  emit('change');
}

// 数据来源切换（如商品改为文章）会残留上一类型的fieldType，此时下拉框无匹配项只能显示英文原值；
// 列表就绪后把失效字段回退为当前类型的第一个字段，保证始终显示中文名称
watch(
  () => [props.type, props.currentFieldList, props.curComponent.propValue.fieldType],
  () => {
    const { fieldType } = props.curComponent.propValue;
    if (!fieldType || !props.currentFieldList.length) return;
    if (!props.currentFieldList.some((item) => item.value === fieldType)) {
      setFieldType(props.currentFieldList[0].value);
    }
  },
  { immediate: true },
);
</script>
