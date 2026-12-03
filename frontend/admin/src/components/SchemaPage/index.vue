<template>
  <div class="schema-page">
    <!-- 加载中 -->
    <div v-if="loading" v-loading="loading" class="schema-page__loading" />
    <!-- 加载失败 -->
    <el-result v-else-if="error" icon="error" title="页面加载失败" :sub-title="error">
      <template #extra>
        <el-button type="primary" @click="loadConfig">重试</el-button>
      </template>
    </el-result>
    <!-- 列表页 -->
    <ListTemplate v-else-if="pageType === PAGE_TYPES.LIST"
      :plugin-key="pluginKey"
      :page-key="pageKey"
      :config="config" />
    <!-- 整页表单 -->
    <FormTemplate v-else-if="pageType === PAGE_TYPES.FORM"
      :plugin-key="pluginKey"
      :page-key="pageKey"
      :config="config" />
    <!-- 详情页 -->
    <DetailTemplate v-else-if="pageType === PAGE_TYPES.DETAIL"
      :plugin-key="pluginKey"
      :page-key="pageKey"
      :config="config"
      @refresh="loadConfig" />
    <!-- 统计页：待交付 -->
    <el-result v-else-if="pageType"
      icon="info"
      title="页面类型开发中"
      :sub-title="`类型 ${pageType} 将在后续版本支持`" />
  </div>
</template>

<script setup>
/**
 * 通用页面容器入口
 *
 * 承接通配路由 /admin/plugin/:pluginKey/:pageKey：
 * 拉取页面结构配置后按 type 分发到对应模板（list 列表页 / form 整页表单 /
 * detail 详情页，stat 统计页待交付）。
 */
import { ref, computed, watch } from 'vue';
import { useRoute } from 'vue-router';
import ListTemplate from './templates/ListTemplate.vue';
import FormTemplate from './templates/FormTemplate.vue';
import DetailTemplate from './templates/DetailTemplate.vue';
import { schemaConfigApi } from './api';
import { PAGE_TYPES } from './types';
import { setTitle } from '@/libs/util';
import { i18n } from '@/i18n/index.js';
import { useAppStore } from '@/store/module/app';

defineOptions({ name: 'SchemaPage' });

const props = defineProps({
  /** 插件目录名（路由参数） */
  pluginKey: {
    type: String,
    required: true,
  },
  /** 页面标识（路由参数） */
  pageKey: {
    type: String,
    required: true,
  },
});

const loading = ref(false);
const error = ref('');
const config = ref({});
let configRequestId = 0;

/** 当前路由（用于识别请求所属页面并更新对应页签） */
const route = useRoute();
const appStore = useAppStore();

/** 页面类型 */
const pageType = computed(() => config.value.type || '');

/**
 * 拉取页面结构配置
 * @returns {Promise<void>}
 */
async function loadConfig() {
  const requestId = ++configRequestId;
  const pluginKey = props.pluginKey;
  const pageKey = props.pageKey;
  const targetPath = route.path;
  const isCurrentPage = () =>
    requestId === configRequestId &&
    route.path === targetPath &&
    props.pluginKey === pluginKey &&
    props.pageKey === pageKey;
  loading.value = true;
  error.value = '';
  try {
    const res = await schemaConfigApi(pluginKey, pageKey);
    // 页面切换后旧请求仍可能返回，不能用旧配置污染新路由的标题和页签。
    if (!isCurrentPage()) return;
    config.value = res.data || {};
    syncPageTitle(targetPath);
  } catch (res) {
    if (!isCurrentPage()) return;
    error.value = res?.msg || '接口请求失败';
  } finally {
    if (requestId === configRequestId) loading.value = false;
  }
}

/**
 * 将 config.title 同步到当前 Schema 页签与浏览器标签标题
 *
 * 通用页面容器是所有插件页面的共享宿主，路由 meta.title 为占位文案，
 * 加载到页面声明后以声明标题为准（tagsView 多标签与 document.title 联动）
 */
function syncPageTitle(targetPath) {
  const title = (config.value.title || '').trim();
  if (!title) return;
  const currentTag = appStore.tagNavList.find((tag) => tag.path === targetPath);
  if (currentTag && currentTag.meta?.title !== title) {
    appStore.setTagNavList(
      appStore.tagNavList.map((tag) =>
        tag.path === targetPath
          ? { ...tag, meta: { ...(tag.meta || {}), title } }
          : tag,
      ),
    );
  }
  setTitle(
    { ...route, meta: { ...route.meta, title } },
    { $t: (key, value) => i18n.global.t(key, value) },
  );
}

// 路由参数变化（页面间切换）时重新加载
watch(() => [props.pluginKey, props.pageKey], loadConfig, { immediate: true });
</script>

<style lang="scss" scoped>
.schema-page {
  &__loading {
    min-height: 300px;
  }
}
</style>
