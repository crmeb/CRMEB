<template>
  <el-dialog v-model="visible" class="home-upgrade-dialog" width="540px" align-center append-to-body>
    <template #header="{ titleId }">
      <div :id="titleId" class="notice-banner">
        <div class="notice-title">发现新版本</div>
        <strong class="version">{{ upgradePackage.version }}</strong>
        <svg class="rocket" viewBox="0 0 200 104" fill="none" aria-hidden="true">
          <ellipse
            cx="100"
            cy="65"
            rx="101"
            ry="28"
            transform="rotate(-20 100 65)"
            stroke="currentColor"
            opacity=".16"
          />
          <path d="M8 112Q68 105 111 54" stroke="currentColor" stroke-width="17" opacity=".11" />
          <path d="M10 112Q68 105 111 54" stroke="currentColor" stroke-width="3" opacity=".35" />
          <g fill="currentColor">
            <path d="M52 24l2 6 6 2-6 2-2 6-2-6-6-2 6-2zm105 41 2 5 5 2-5 2-2 5-2-5-5-2 5-2z" />
            <circle cx="77" cy="16" r="2" opacity=".45" />
            <circle cx="171" cy="49" r="3" opacity=".45" />
          </g>
          <g transform="translate(107 49) rotate(42)">
            <path d="M-7 24Q-6 36 0 44Q6 36 7 24" fill="currentColor" opacity=".5" />
            <path d="M-10 2Q-27 9-24 30L-7 20H7L24 30Q27 9 10 2" fill="currentColor" />
            <path d="M0-42Q-24-20-11 22H11Q24-20 0-42" fill="var(--prev-color-text-white)" />
            <path d="M0-42Q12-14 2 22H11Q24-20 0-42" fill="currentColor" opacity=".17" />
            <path d="M0-42Q-8-35-12-23Q0-19 12-23Q8-35 0-42M-11 22H11L9 27H-9Z" fill="currentColor" />
            <circle cy="-7" r="8" fill="currentColor" />
            <circle cx="-2" cy="-9" r="3" fill="var(--prev-color-text-white)" opacity=".6" />
          </g>
        </svg>
      </div>
    </template>
    <div class="notes-header">
      <h4>更新内容</h4>
      <span v-if="upgradePackage.release_time">{{ upgradePackage.release_time }} 发布</span>
    </div>
    <ul v-if="releaseNotes.length" class="release-notes">
      <li v-for="(note, index) in releaseNotes" :key="index">{{ note }}</li>
    </ul>
    <div v-else class="empty-notes">暂无更新说明</div>
    <template #footer>
      <el-button title="今天不再提醒" @click="dismissForToday">暂不更新</el-button>
      <el-button v-auth="['system-crossVersionUpgrade-index']" type="primary" @click="goToUpgrade">
        立即更新<el-icon class="ml5"><Right /></el-icon>
      </el-button>
    </template>
  </el-dialog>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useUpgradeStore } from '@/store/module/upgrade';
import { useUserInfoStore } from '@/store/module/userInfo';
import { Local } from '@/utils/storage';

defineOptions({ name: 'upgradeNotice' });

const router = useRouter();
const upgradeStore = useUpgradeStore();
const dismissKey = `upgradeNoticeDismissed:${useUserInfoStore().userInfo.id}`;
const upgradePackage = ref(null);
const visible = ref(false);

// 远程说明可能含富文本，首页只展示文字并保留分行。
const releaseNotes = computed(() => {
  const template = document.createElement('template');
  template.innerHTML = upgradePackage.value.content || '';
  template.content.querySelectorAll('script, style').forEach((node) => node.remove());
  template.content.querySelectorAll('br, p, div, li, h1, h2, h3, h4, h5, h6').forEach((node) => node.after('\n'));
  return template.content.textContent
    .split(/\r?\n/)
    .map((line) => line.trim().replace(/^(?:\d+(?:[、)）]|\.(?!\d))|[-•·]\s)\s*/, ''))
    .filter(Boolean);
});

onMounted(async () => {
  if (Local.get(dismissKey) === new Date().toDateString()) return;

  try {
    upgradePackage.value = await upgradeStore.checkUpgrade();
    visible.value = !!upgradePackage.value;
  } catch (err) {
    console.warn('首页检测更新失败', err.msg || err.message);
  }
});

function dismissForToday() {
  Local.set(dismissKey, new Date().toDateString());
  visible.value = false;
}

function goToUpgrade() {
  upgradeStore.pendingPackage = upgradePackage.value;
  visible.value = false;
  router.push({ name: 'system_crossVersionUpgrade' });
}
</script>

<style lang="scss" scoped>
.notice-banner {
  position: relative;
  width: 100%;
  padding: 12px 20px 20px;
  overflow: hidden;
  background: linear-gradient(110deg, var(--prev-color-primary-light-9), var(--prev-color-primary-light-8));
}

.notice-title {
  font-size: 14px;
  font-weight: 500;
  line-height: 46px;
  color: var(--prev-color-text-regular);
}

.version {
  display: block;
  max-width: 60%;
  font-size: 28px;
  line-height: 32px;
  overflow-wrap: anywhere;
  color: color-mix(in srgb, var(--prev-color-primary) 75%, var(--prev-color-text-regular));
}

.rocket {
  position: absolute;
  right: 7%;
  bottom: 0;
  width: min(42%, 210px);
  color: var(--prev-color-primary);
  pointer-events: none;
}

.notes-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 14px;
  font-size: 12px;
  color: var(--prev-color-text-secondary);

  h4 {
    margin: 0;
    font-size: 14px;
    font-weight: 500;
    color: var(--prev-color-text-regular);
  }
}

.release-notes {
  margin: 0;
  padding: 0;
  list-style: none;
  overflow-wrap: anywhere;
  font-size: 12px;
  line-height: 20px;
  color: var(--prev-color-text-primary);

  li {
    position: relative;
    padding-left: 16px;
  }

  li + li {
    margin-top: 10px;
  }

  li::before {
    content: '';
    position: absolute;
    top: 7px;
    left: 1px;
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--prev-color-primary);
  }
}

.empty-notes {
  font-size: 12px;
  color: var(--prev-color-text-secondary);
}

:global(.el-dialog.home-upgrade-dialog) {
  max-width: calc(100vw - 32px);
  max-height: calc(100vh - 32px);
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

:global(.home-upgrade-dialog .el-dialog__header) {
  padding: 0 !important;
  border: 0;
}

:global(.home-upgrade-dialog .el-dialog__headerbtn) {
  position: absolute !important;
  top: 12px;
  right: 12px;
  width: 24px !important;
  height: 24px !important;
  justify-content: center;
}

:global(.home-upgrade-dialog .el-dialog__body) {
  min-height: 0;
  max-height: 420px;
  overflow-y: auto;
  overscroll-behavior-y: contain;
  padding: 20px !important;
}

:global(.home-upgrade-dialog .el-dialog__footer) {
  padding: 16px 20px !important;
  border-top: 1px solid var(--prev-border-color-lighter);
}
</style>
