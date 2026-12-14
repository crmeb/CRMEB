<template>
  <div>
    <el-form-item label="图片来源">
      <el-radio-group :model-value="source" @change="handleSourceChange">
        <el-radio label="custom" value="custom">选择图片</el-radio>
        <el-radio label="data" value="data" v-if="hasImageField">{{ dataSourceLabel }}</el-radio>
      </el-radio-group>
    </el-form-item>
    <el-form-item label="图片" v-if="source === 'custom'">
      <div class="upload-box" @click="modalPicTap">
        <img :src="curComponent.propValue.url" v-if="curComponent.propValue.url" class="img" />
        <div v-else class="upload-icon"><i class="el-icon-plus"></i></div>
        <div class="delete-box" @click.stop="bindDelete" v-if="curComponent.propValue.url">
          <span class="iconfont icondel_1"></span>
        </div>
      </div>
    </el-form-item>
    <ConfigLink :curComponent="curComponent" :type="type" :showLinkType="true" @change="onChange" @get-link="getLink" />
    <el-dialog v-model="modalPic" width="950px" title="上传图片" append-to-body>
      <uploadPictures
        :isChoice="isChoice"
        @getPic="getPic"
        :gridBtn="gridBtn"
        :gridPic="gridPic"
        v-if="modalPic"
      ></uploadPictures>
    </el-dialog>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue';
import uploadPictures from '@/components/uploadPictures';
import ConfigLink from './ConfigLink';

defineOptions({ name: 'ConfigPictureContent' });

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

const emit = defineEmits(['change', 'get-link']);

// 图片字段在当前数据类型下的取值固定为 image（用户头像/文章封面/商品图片）
const hasImageField = computed(() => props.currentFieldList.some((item) => item.value === 'image'));

const dataSourceLabel = computed(() => {
  if (props.type === 'article') return '获取文章封面';
  if (props.type === 'user') return '获取用户头像';
  return '获取商品图片';
});

// 图片来源：fieldType 为 image 时取数据图，否则使用自定义图片
const source = computed(() =>
  hasImageField.value && props.curComponent.propValue.fieldType === 'image' ? 'data' : 'custom',
);

const modalPic = ref(false);
const isChoice = ref('单选');
const gridBtn = ref({
  xl: 4,
  lg: 8,
  md: 8,
  sm: 8,
  xs: 8,
});
const gridPic = ref({
  xl: 6,
  lg: 8,
  md: 12,
  sm: 12,
  xs: 12,
});

function modalPicTap() {
  modalPic.value = true;
}
function bindDelete() {
  props.curComponent.propValue.url = '';
  onChange();
}
// 切到数据图时写入 image 字段；切回自定义图片时清空，避免移动端优先取数据图而忽略已选图片
function handleSourceChange(val) {
  props.curComponent.propValue.fieldType = val === 'data' ? 'image' : '';
  onChange();
}
function getPic(pc) {
  props.curComponent.propValue.url = pc.att_dir;
  modalPic.value = false;
  onChange();
}
function getLink() {
  emit('get-link');
}
function onChange() {
  emit('change');
}
</script>

<style scoped lang="scss">
.upload-box {
  width: 64px;
  height: 64px;
  border: 1px solid #d9d9d9;
  border-radius: 4px;
  cursor: pointer;
  position: relative;
  display: flex;
  justify-content: center;
  align-items: center;
  &:hover {
    border-color: #409eff;
  }
  .img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    border-radius: 4px;
  }
  .upload-icon {
    font-size: 28px;
    color: #8c939d;
  }
  .delete-box {
    position: absolute;
    top: -9px;
    right: -9px;
    line-height: 18px;
    cursor: pointer;
    z-index: 10;
    .iconfont {
      font-size: 16px;
      color: #f56c6c;
    }
  }
}
</style>
