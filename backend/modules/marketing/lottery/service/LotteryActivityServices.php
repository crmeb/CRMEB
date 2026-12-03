<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use app\services\user\UserServices;
use crmeb\basic\BaseService;
use crmeb\exceptions\ApiException;
use modules\marketing\lottery\dao\LotteryPrizeDao;
use modules\marketing\lottery\dao\LotteryRecordDao;
use modules\marketing\lottery\dao\LotteryUserChanceDao;

/**
 * 用户端抽奖活动聚合服务。
 */
class LotteryActivityServices extends BaseService
{
    public function __construct(
        protected LotteryConfigServices $configServices,
        protected LotteryPrizeDao $prizeDao,
        protected LotteryRecordDao $recordDao,
        protected LotteryUserChanceDao $chanceDao,
        protected LotteryDrawServices $drawServices
    ) {
    }

    /**
     * 获取用户端活动首页数据。
     * @param int $uid
     * @return array
     */
    public function activity(int $uid): array
    {
        $config = $this->configServices->publicConfig();
        $chance = $this->ensureChance($uid, (int)$config['initial_chances']);
        return [
            'config' => $config,
            'prizes' => $this->prizes(),
            'remaining_chances' => $this->remaining($chance),
            'winner_feed' => $this->winnerFeed((int)$config['winner_count']),
        ];
    }

    /**
     * 消耗一次抽奖次数并返回中奖结果。
     * @param int $uid
     * @return array
     */
    public function draw(int $uid): array
    {
        $config = $this->configServices->publicConfig();
        if ((int)$config['enabled'] !== 1) {
            throw new ApiException('活动暂未开启');
        }

        $result = $this->transaction(function () use ($uid, $config) {
            $userServices = app()->make(UserServices::class);
            $user = $userServices->getDb()->where('uid', $uid)->field('uid')->lock(true)->find();
            if (!$user) {
                throw new ApiException('用户不存在');
            }
            $chance = $this->chanceDao->getDb()->where('uid', $uid)->lock(true)->find();
            if (!$chance) {
                $chance = $this->chanceDao->save([
                    'uid' => $uid,
                    'total_count' => (int)$config['initial_chances'],
                    'used_count' => 0,
                    'add_time' => time(),
                    'update_time' => time(),
                ]);
            }
            if ($this->remaining($chance->toArray()) <= 0) {
                throw new ApiException('抽奖次数不足');
            }
            $this->chanceDao->update((int)$chance['id'], [
                'used_count' => (int)$chance['used_count'] + 1,
                'update_time' => time(),
            ]);
            return [
                'record' => $this->drawServices->createRecord($uid),
                'remaining_chances' => max(0, (int)$chance['total_count'] - (int)$chance['used_count'] - 1),
            ];
        });

        try {
            $result['record'] = $this->drawServices->fulfill($result['record']);
        } catch (\Throwable) {
            // 奖品发放失败已由发放服务落库，抽奖结果仍需返回，避免用户重复扣次数重抽。
            $latest = $this->recordDao->getOne(['id' => (int)$result['record']['id']]);
            if ($latest) {
                $result['record'] = $latest->toArray();
            }
        }
        return [
            'prize' => $this->recordPrize($result['record']),
            'record_id' => (int)$result['record']['id'],
            'win_message' => (string)($result['record']['win_message'] ?: '恭喜您中奖啦！'),
            'remaining_chances' => (int)$result['remaining_chances'],
            'audit_status' => (int)$result['record']['audit_status'],
            'delivery_status' => (int)$result['record']['delivery_status'],
        ];
    }

    /**
     * 获取当前用户中奖记录。
     * @param int $uid
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function records(int $uid, int $page, int $limit): array
    {
        // 统计与列表分别创建查询对象，兼容不支持克隆的 Think ORM Query。
        $count = $this->recordDao->getDb()->where('uid', $uid)->count();
        $rows = $this->recordDao->getDb()->where('uid', $uid)
            ->order('id desc')->page($page, $limit)->select()->toArray();
        foreach ($rows as &$row) {
            $row['reward_text'] = $this->rewardText($row);
            $row['draw_time'] = date('Y-m-d H:i:s', (int)$row['add_time']);
            $row['status_text'] = $this->statusText($row);
            $row['prize_icon'] = $this->prizeIcon((string)$row['prize_type']);
        }
        return ['list' => $rows, 'count' => $count];
    }

    private function ensureChance(int $uid, int $initial): array
    {
        if ($uid <= 0) {
            throw new ApiException('请先登录');
        }
        return $this->transaction(function () use ($uid, $initial) {
            $userServices = app()->make(UserServices::class);
            $user = $userServices->getDb()->where('uid', $uid)->field('uid')->lock(true)->find();
            if (!$user) {
                throw new ApiException('用户不存在');
            }
            $chance = $this->chanceDao->getDb()->where('uid', $uid)->lock(true)->find();
            if (!$chance) {
                $chance = $this->chanceDao->save([
                    'uid' => $uid, 'total_count' => $initial, 'used_count' => 0,
                    'add_time' => time(), 'update_time' => time(),
                ]);
            }
            return $chance->toArray();
        });
    }

    private function prizes(): array
    {
        $rows = $this->prizeDao->getDb()->where(['is_del' => 0, 'status' => 1])
            ->order('sort desc,id asc')->select()->toArray();
        $totalWeight = array_sum(array_column($rows, 'weight'));
        foreach ($rows as &$row) {
            $row['reward_text'] = $this->rewardText($row);
            $row['prize_icon'] = $this->prizeIcon((string)$row['prize_type']);
            $row['probability'] = $totalWeight > 0
                ? round(((int)$row['weight'] / $totalWeight) * 100, 4) : 0;
            unset($row['is_del'], $row['add_time'], $row['update_time']);
        }
        return $rows;
    }

    private function winnerFeed(int $limit): array
    {
        $rows = $this->recordDao->getDb()->field('id,user_nickname,user_phone,prize_title,prize_type,reward_value,weight,add_time')
            ->order('id desc')->limit(60)->select()->toArray();
        usort($rows, static function (array $left, array $right): int {
            $weight = (int)$left['weight'] <=> (int)$right['weight'];
            return $weight !== 0 ? $weight : ((int)$right['id'] <=> (int)$left['id']);
        });
        $rows = array_slice($rows, 0, max(5, min(20, $limit)));
        foreach ($rows as &$row) {
            $name = trim((string)$row['user_nickname']);
            $row = [
                'user' => $name !== '' ? $this->maskName($name) : $this->maskPhone((string)$row['user_phone']),
                'prize_title' => (string)$row['prize_title'],
                'reward_text' => $this->rewardText($row),
                'prize_type' => (string)$row['prize_type'],
                'prize_icon' => $this->prizeIcon((string)$row['prize_type']),
                'draw_time' => date('m-d H:i', (int)$row['add_time']),
            ];
        }
        return $rows;
    }

    private function recordPrize(array $record): array
    {
        return [
            'id' => (int)$record['prize_id'],
            'title' => (string)$record['prize_title'],
            'prize_type' => (string)$record['prize_type'],
            'reward_value' => (string)$record['reward_value'],
            'coupon_issue_id' => (int)$record['coupon_issue_id'],
            'reward_text' => $this->rewardText($record),
            'prize_icon' => $this->prizeIcon((string)$record['prize_type']),
        ];
    }

    private function remaining(array $chance): int
    {
        return max(0, (int)($chance['total_count'] ?? 0) - (int)($chance['used_count'] ?? 0));
    }

    private function rewardText(array $row): string
    {
        return match ((string)$row['prize_type']) {
            'coupon' => (string)($row['prize_title'] ?? '优惠券'),
            'points' => (int)$row['reward_value'] . '积分',
            'cash' => '¥' . number_format((float)$row['reward_value'], 2),
            default => (string)($row['prize_title'] ?? '奖品'),
        };
    }

    private function statusText(array $row): string
    {
        if ((int)$row['audit_status'] === 1) return '待审核';
        if ((int)$row['audit_status'] === 3) return '审核未通过';
        return match ((int)$row['delivery_status']) {
            0 => '待发放', 1 => '发放中', 2 => '已到账', 3 => '发放失败', 4 => '已拒绝', default => '未知',
        };
    }

    private function prizeIcon(string $type): string
    {
        return match ($type) { 'points' => 'coin', 'cash' => 'red_packet', default => 'coupon' };
    }

    private function maskName(string $name): string
    {
        return mb_substr($name, 0, 1) . str_repeat('*', max(3, mb_strlen($name) - 1));
    }

    private function maskPhone(string $phone): string
    {
        return mb_strlen($phone) >= 7
            ? mb_substr($phone, 0, 3) . '****' . mb_substr($phone, -4)
            : '幸运用户****';
    }
}
