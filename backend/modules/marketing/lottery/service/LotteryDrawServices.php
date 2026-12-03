<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use app\services\user\UserServices;
use crmeb\exceptions\ApiException;
use modules\marketing\lottery\dao\LotteryPrizeDao;
use modules\marketing\lottery\dao\LotteryRecordDao;
use crmeb\basic\BaseService;

/**
 * 抽奖领域服务。用户端应由 LotteryActivityServices 统一校验并扣减次数；
 * 本服务负责权重抽取、中奖留痕和奖品发放。
 */
class LotteryDrawServices extends BaseService
{
    public function __construct(
        protected LotteryPrizeDao $prizeDao,
        protected LotteryRecordDao $recordDao,
        protected LotteryRecordServices $recordServices
    ) {
    }

    public function draw(int $uid): array
    {
        $record = $this->transaction(fn() => $this->createRecord($uid));
        return $this->fulfill($record);
    }

    /**
     * 在调用方事务内按权重抽奖并创建中奖记录。
     * @param int $uid
     * @return array
     */
    public function createRecord(int $uid): array
    {
        if ($uid <= 0) {
            throw new ApiException('请先登录');
        }
        $prizes = $this->prizeDao->getDb()
            ->where(['is_del' => 0, 'status' => 1])
            ->where('weight', '>', 0)
            ->order('sort desc,id asc')
            ->select()->toArray();
        if (!$prizes) throw new ApiException('暂无可抽取的奖项');

        $totalWeight = array_sum(array_map(fn(array $prize) => (int)$prize['weight'], $prizes));
        if ($totalWeight <= 0) throw new ApiException('奖项概率尚未配置');
        $hit = random_int(1, $totalWeight);
        $cursor = 0;
        $prize = $prizes[array_key_last($prizes)];
        foreach ($prizes as $candidate) {
            $cursor += (int)$candidate['weight'];
            if ($hit <= $cursor) { $prize = $candidate; break; }
        }

        $user = app()->make(UserServices::class)->getUserInfo($uid, 'uid,nickname,phone');
        if (!$user) throw new ApiException('用户不存在');
        $user = is_array($user) ? $user : $user->toArray();
        $needsAudit = $prize['prize_type'] !== 'coupon' && (int)$prize['instant_delivery'] !== 1;
        $model = $this->recordDao->save([
            'record_no' => $this->recordNo($uid),
            'uid' => $uid,
            'user_nickname' => (string)($user['nickname'] ?? ''),
            'user_phone' => (string)($user['phone'] ?? ''),
            'prize_id' => (int)$prize['id'],
            'prize_title' => (string)$prize['title'],
            'prize_type' => (string)$prize['prize_type'],
            'reward_value' => (string)$prize['reward_value'],
            'coupon_issue_id' => (int)$prize['coupon_issue_id'],
            'weight' => (int)$prize['weight'],
            'win_message' => (string)$prize['win_message'],
            'audit_status' => $needsAudit ? 1 : 0,
            'delivery_status' => 0,
            'add_time' => time(),
            'update_time' => time(),
        ]);
        return $model->toArray();
    }

    /**
     * 在事务提交后发放无需审核的奖项。
     * @param array $record
     * @return array
     */
    public function fulfill(array $record): array
    {
        if ((int)($record['audit_status'] ?? 0) === 0) {
            $this->recordServices->deliver($record);
        }
        $latest = $this->recordDao->getOne(['id' => (int)$record['id']]);
        return $latest ? $latest->toArray() : $record;
    }

    private function recordNo(int $uid): string
    {
        return 'LR' . date('YmdHis') . str_pad((string)$uid, 8, '0', STR_PAD_LEFT)
            . str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}
