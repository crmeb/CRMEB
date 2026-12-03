<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use modules\marketing\lottery\dao\LotteryRecordDao;
use modules\marketing\lottery\dao\LotteryTransferAttemptDao;

/**
 * 核心历史抽奖/微信红包回调兼容入口，避免 app 层直接依赖 modules。
 */
class LuckLotteryRecordServices
{
    public function __construct(
        protected LotteryRecordDao $recordDao,
        protected LotteryTransferAttemptDao $attemptDao
    ) {
    }

    public function getOne(array $where): ?LotteryTransferRecordAdapter
    {
        $wechatBillNo = (string)($where['transfer_bill_no'] ?? '');
        if ($wechatBillNo === '') return null;
        $attempt = $this->attemptDao->getOne(['wechat_bill_no' => $wechatBillNo]);
        if (!$attempt) return null;
        $record = $this->recordDao->getOne(['id' => (int)$attempt['record_id']]);
        if (!$record) return null;
        return new LotteryTransferRecordAdapter(
            $record->toArray(), $this->recordDao, $this->attemptDao, (string)$attempt['out_bill_no']
        );
    }

    public function getRecordByOrderId(int $uid, string $orderId): array
    {
        $record = $this->recordDao->getOne(['uid' => $uid, 'transfer_no' => $orderId]);
        if (!$record) return [];
        $row = $record->toArray();
        return [
            'id' => (int)$row['id'],
            'num' => (string)$row['reward_value'],
            'state' => (string)$row['transfer_state'],
            'channel_type' => 'wechat',
            'transfer_bill_no' => (string)$row['transfer_no'],
            'fail_reason' => (string)$row['failure_reason'],
        ];
    }

    public function update(int $id, array $data): bool
    {
        $mapped = [];
        if (isset($data['state'])) {
            $mapped['transfer_state'] = (string)$data['state'];
            $mapped['delivery_status'] = strtoupper((string)$data['state']) === 'SUCCESS' ? 2 : 3;
        }
        if (isset($data['fail_reason'])) $mapped['failure_reason'] = (string)$data['fail_reason'];
        if (!$mapped) return true;
        $mapped['update_time'] = time();
        $this->recordDao->update($id, $mapped);
        return true;
    }
}
