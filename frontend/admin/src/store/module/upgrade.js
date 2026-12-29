// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2026 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------
import { defineStore } from 'pinia';
import { ref } from 'vue';
import { upgradeStatusApi, upgradeableListApi } from '@/api/system';

export const useUpgradeStore = defineStore(
  'upgrade',
  () => {
    const toggleStatus = ref(false);
    // 仅在从首页跳转到升级页时传递，刷新后需重新检测。
    const pendingPackage = ref(null);

    async function checkUpgrade() {
      const { data: status } = await upgradeStatusApi();
      if (Number(status.status) !== 1) return null;

      const { data } = await upgradeableListApi();
      const pkg = (data?.list ?? data)?.[0];
      if (!pkg) return null;
      return { ...pkg, version: `v${pkg.first_version}.${pkg.second_version}.${pkg.third_version}` };
    }

    // 原 getter toggleStatus 为恒等 getter（返回 state.toggleStatus 本身），且与 state 字段同名，
    // setup store 内无法并存，直接使用 store.toggleStatus 即可（值完全一致）
    function TOGGLE_STATUS(status) {
      toggleStatus.value = status;
    }

    return { toggleStatus, TOGGLE_STATUS, pendingPackage, checkUpgrade };
  },
  { persist: { paths: ['toggleStatus'] } },
);
