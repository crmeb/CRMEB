<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use app\dao\activity\coupon\StoreCouponIssueDao;
use crmeb\exceptions\AdminException;
use modules\marketing\lottery\dao\LotteryPrizeDao;

class LotteryPrizeServices
{
    public function __construct(protected LotteryPrizeDao $dao)
    {
    }

    public function list(int $page, int $limit): array
    {
        $rows = $this->dao->getDb()->where('is_del', 0)->order('sort desc,id desc')->page($page, $limit)->select()->toArray();
        $totalWeight = (int)$this->dao->getDb()->where(['is_del' => 0, 'status' => 1])->sum('weight');
        foreach ($rows as &$row) {
            $row['probability_text'] = $totalWeight > 0 && (int)$row['status'] === 1
                ? number_format(((int)$row['weight'] / $totalWeight) * 100, 2) . '%'
                : '0.00%';
            $row['reward_text'] = $this->rewardText($row);
            $row['delivery_text'] = $row['prize_type'] === 'coupon'
                ? '实时发放' : ((int)$row['instant_delivery'] === 1 ? '实时到账' : '审核后到账');
        }
        return ['list' => $rows, 'count' => $this->dao->getDb()->where('is_del', 0)->count(), 'total_weight' => $totalWeight];
    }

    public function get(int $id): ?array
    {
        $model = $this->dao->getOne(['id' => $id, 'is_del' => 0]);
        return $model ? $model->toArray() : null;
    }

    public function save(int $id, array $input): void
    {
        $type = (string)($input['prize_type'] ?? '');
        if (!in_array($type, ['coupon', 'points', 'cash'], true)) {
            throw new AdminException('奖项类型不正确');
        }
        $title = trim((string)($input['title'] ?? ''));
        $weight = (int)($input['weight'] ?? 0);
        $couponIssueId = (int)($input['coupon_issue_id'] ?? 0);
        $rewardValue = (string)($input['reward_value'] ?? '0');
        if ($title === '') throw new AdminException('请输入奖项名称');
        if ($weight < 0 || $weight > 1000) throw new AdminException('概率权重必须是0到1000的整数');

        if ($type === 'coupon') {
            if ($couponIssueId <= 0) throw new AdminException('请选择优惠券');
            $coupons = app()->make(StoreCouponIssueDao::class)->getGiveCoupon([['id', '=', $couponIssueId]], 'id,title,coupon_price');
            if (!$coupons) throw new AdminException('优惠券不存在、已停用、已过期或库存不足');
            $rewardValue = '0';
        } else {
            if (!is_numeric($rewardValue) || bccomp($rewardValue, '0', 2) <= 0) {
                throw new AdminException($type === 'points' ? '积分值必须大于0' : '红包金额必须大于0');
            }
            if ($type === 'points' && bccomp($rewardValue, (string)(int)$rewardValue, 2) !== 0) {
                throw new AdminException('积分值必须是整数');
            }
            if ($type === 'cash' && bccomp($rewardValue, '1999.99', 2) === 1) {
                throw new AdminException('现金红包单笔不能超过1999.99元');
            }
            $couponIssueId = 0;
        }

        $data = [
            'title' => $title,
            'prize_type' => $type,
            'coupon_issue_id' => $couponIssueId,
            'reward_value' => $rewardValue,
            'instant_delivery' => $type === 'coupon' ? 1 : (int)!empty($input['instant_delivery']),
            'weight' => $weight,
            'win_message' => trim((string)($input['win_message'] ?? '')),
            'status' => (int)!empty($input['status']),
            'sort' => (int)($input['sort'] ?? 0),
            'update_time' => time(),
        ];
        if ($id > 0) {
            if (!$this->get($id)) throw new AdminException('奖项不存在');
            $this->dao->update($id, $data);
        } else {
            $data['add_time'] = time();
            $data['is_del'] = 0;
            $this->dao->save($data);
        }
    }

    public function status(int $id, int $status): void
    {
        if (!$this->get($id)) throw new AdminException('奖项不存在');
        $this->dao->update($id, ['status' => $status ? 1 : 0, 'update_time' => time()]);
    }

    public function delete(int $id): void
    {
        if (!$this->get($id)) throw new AdminException('奖项不存在');
        $this->dao->update($id, ['is_del' => 1, 'status' => 0, 'update_time' => time()]);
    }

    public function couponOptions(): array
    {
        $rows = app()->make(StoreCouponIssueDao::class)->getGiveCoupon([], 'id,title,coupon_price');
        $options = [];
        foreach ($rows as $row) {
            $options[] = ['label' => $row['title'] . '（¥' . $row['coupon_price'] . '）', 'value' => (int)$row['id']];
        }
        return $options;
    }

    private function rewardText(array $row): string
    {
        return match ($row['prize_type']) {
            'coupon' => '优惠券 #' . (int)$row['coupon_issue_id'],
            'points' => (int)$row['reward_value'] . ' 积分',
            'cash' => '¥' . number_format((float)$row['reward_value'], 2),
            default => '-',
        };
    }
}
