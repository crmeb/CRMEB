<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use app\services\activity\coupon\StoreCouponIssueServices;
use app\dao\activity\coupon\StoreCouponIssueDao;
use app\dao\user\UserWechatUserDao;
use app\services\pay\PayServices;
use app\services\user\UserBillServices;
use crmeb\exceptions\AdminException;
use crmeb\services\pay\Pay;
use crmeb\services\pay\PayChannelConfig;
use modules\marketing\lottery\dao\LotteryRecordDao;
use modules\marketing\lottery\dao\LotteryTransferAttemptDao;
use think\facade\Db;

class LotteryRecordServices
{
    public function __construct(
        protected LotteryRecordDao $dao,
        protected LotteryTransferAttemptDao $attemptDao
    ) {
    }

    public function list(array $where, int $page, int $limit, bool $auditPage = false): array
    {
        // 统计与列表分别创建查询对象，兼容不支持克隆的 Think ORM Query。
        $count = $this->buildListQuery($where, $auditPage)->count();
        $rows = $this->buildListQuery($where, $auditPage)
            ->order('id desc')->page($page, $limit)->select()->toArray();
        foreach ($rows as &$row) {
            $row['user_text'] = $row['user_nickname'] . '（UID:' . $row['uid'] . '）';
            $row['user_phone_masked'] = $this->maskPhone((string)$row['user_phone']);
            $row['reward_text'] = $this->rewardText($row);
            $row['draw_time'] = date('Y-m-d H:i:s', (int)$row['add_time']);
            $row['audit_time_text'] = (int)$row['audit_time'] > 0 ? date('Y-m-d H:i:s', (int)$row['audit_time']) : '-';
        }
        return ['list' => $rows, 'count' => $count];
    }

    private function buildListQuery(array $where, bool $auditPage)
    {
        // 先进入 Query 链；直接保留 Model 后调用 where() 会返回新 Query，忽略返回值将丢失筛选条件。
        $query = $this->dao->getDb()->where([]);
        if ($auditPage) {
            $query->where('audit_status', '>', 0);
        }
        if (!empty($where['prize_id'])) $query->where('prize_id', (int)$where['prize_id']);
        if (isset($where['audit_status']) && $where['audit_status'] !== '') $query->where('audit_status', (int)$where['audit_status']);
        if (isset($where['delivery_status']) && $where['delivery_status'] !== '') $query->where('delivery_status', (int)$where['delivery_status']);
        $user = trim((string)($where['user'] ?? ''));
        if ($user !== '') {
            $query->where(function ($q) use ($user) {
                $q->whereLike('user_nickname', '%' . $user . '%')->whereOr('user_phone', 'like', '%' . $user . '%');
                if (ctype_digit($user)) $q->whereOr('uid', (int)$user);
            });
        }

        $start = trim((string)($where['draw_time_start'] ?? ''));
        $end = trim((string)($where['draw_time_end'] ?? ''));
        if ($start === '' && $end === '') {
            $start = date('Y-m-d', strtotime($auditPage ? '-29 days' : '-6 days'));
            $end = date('Y-m-d');
        }
        if ($start !== '') $query->where('add_time', '>=', strtotime($start));
        if ($end !== '') $query->where('add_time', '<', strtotime($end . ' +1 day'));
        return $query;
    }

    public function audit(int $id, bool $approved, string $remark, int $adminId, string $adminName): array
    {
        $claimed = Db::transaction(function () use ($id, $approved, $remark, $adminId, $adminName) {
            $record = $this->dao->getDb()->where('id', $id)->lock(true)->find();
            if (!$record) throw new AdminException('中奖记录不存在');
            if ((int)$record['audit_status'] !== 1) throw new AdminException('该记录已经审核，请勿重复操作');
            $data = [
                'audit_status' => $approved ? 2 : 3,
                'delivery_status' => $approved ? 1 : 4,
                'audit_admin_id' => $adminId,
                'audit_admin_name' => $adminName,
                'audit_remark' => $remark,
                'audit_time' => time(),
                'update_time' => time(),
            ];
            $this->dao->update($id, $data);
            return $record->toArray();
        });

        if (!$approved) return ['msg' => '已驳回'];
        $this->deliver($claimed);
        return ['msg' => '审核通过，奖品发放请求已提交'];
    }

    public function retry(int $id): array
    {
        $record = Db::transaction(function () use ($id) {
            $locked = $this->dao->getDb()->where('id', $id)->lock(true)->find();
            if (!$locked) {
                throw new AdminException('中奖记录不存在');
            }
            if (!in_array((int)$locked['audit_status'], [0, 2], true)
                || (int)$locked['delivery_status'] !== 3) {
                throw new AdminException('只有无需审核或审核通过且发放失败的记录可以补发');
            }
            $this->dao->update($id, ['delivery_status' => 1, 'failure_reason' => '', 'update_time' => time()]);
            return $locked->toArray();
        });
        $this->deliver($record);
        return ['msg' => '补发请求已提交'];
    }

    public function deliver(array $record): void
    {
        try {
            match ($record['prize_type']) {
                'coupon' => $this->deliverCoupon($record),
                'points' => $this->deliverPoints($record),
                'cash' => $this->deliverCash($record),
                default => throw new AdminException('未知奖项类型'),
            };
        } catch (\Throwable $e) {
            $this->dao->update((int)$record['id'], [
                'delivery_status' => 3,
                'failure_reason' => mb_substr($e->getMessage(), 0, 500),
                'update_time' => time(),
            ]);
            throw $e;
        }
    }

    private function deliverCoupon(array $record): void
    {
        Db::transaction(function () use ($record) {
            $coupons = app()->make(StoreCouponIssueDao::class)->getGiveCoupon(
                [['id', '=', (int)$record['coupon_issue_id']]], '*'
            );
            if (!$coupons) throw new AdminException('优惠券已失效或库存不足');
            app()->make(StoreCouponIssueServices::class)->giveUserCoupon((int)$record['uid'], $coupons);
            $this->markSuccess((int)$record['id']);
        });
    }

    private function deliverPoints(array $record): void
    {
        Db::transaction(function () use ($record) {
            app()->make(UserBillServices::class)->billIntegralIncome(
                'lottery_give_integral', (int)$record['uid'], (int)$record['reward_value'], (int)$record['id'], '抽奖奖励'
            );
            $this->markSuccess((int)$record['id']);
        });
    }

    private function deliverCash(array $record): void
    {
        $payServices = app()->make(PayServices::class);
        if (!$payServices->hasCapability('wechat', 'merchant_pay_new')) {
            throw new AdminException('当前微信支付驱动不支持商家转账');
        }
        $driverKey = $payServices->getActiveDriverByPlatform('wechat');
        if ($driverKey === '') throw new AdminException('未启用微信支付驱动');

        $wechatDao = app()->make(UserWechatUserDao::class);
        if (!$wechatDao->canJoinWechatUser()) throw new AdminException('微信公众号用户模块未启用，无法取得收款OpenID');
        $users = $wechatDao->getList([['u.uid', '=', (int)$record['uid']]], 'u.uid,u.user_type,w.openid,w.user_type as channel_type', 1, 20);
        $wechat = [];
        foreach ($users as $candidate) {
            if (!empty($candidate['openid'])) { $wechat = $candidate; break; }
        }
        if (!$wechat) throw new AdminException('用户没有可用的微信OpenID');

        $attemptNumber = $this->attemptDao->getDb()->where('record_id', (int)$record['id'])->count() + 1;
        $outBillNo = 'HB' . date('Ymd') . str_pad((string)$record['id'], 10, '0', STR_PAD_LEFT)
            . str_pad((string)$attemptNumber, 2, '0', STR_PAD_LEFT);
        $amountFen = (int)bcmul((string)$record['reward_value'], '100', 0);
        $this->attemptDao->save([
            'record_id' => (int)$record['id'], 'out_bill_no' => $outBillNo,
            'amount_fen' => $amountFen, 'status' => 'created', 'add_time' => time(), 'update_time' => time(),
        ]);
        $this->dao->update((int)$record['id'], [
            'transfer_no' => $outBillNo, 'transfer_state' => 'CREATED', 'update_time' => time(),
        ]);

        $config = PayChannelConfig::get('weixin_v3');
        $sceneId = (string)($config['v3_transfer_scene_id'] ?? '1000');
        $channelType = (string)($wechat['channel_type'] ?? $wechat['user_type'] ?? 'wechat');
        $payType = match ($channelType) { 'routine' => 'mini', 'app' => 'APP', default => 'JSAPI' };
        $notifyUrl = rtrim((string)sys_config('site_url'), '/') . '/api/transfer/notify/' . $payType;
        $pay = app()->make(Pay::class, [$driverKey]);
        try {
            $response = $pay->merchantPayNew(
                $payType, $outBillNo, $sceneId, (string)$wechat['openid'], '', $amountFen,
                '抽奖现金红包', $notifyUrl, '劳务报酬',
                [
                    ['info_type' => '岗位类型', 'info_content' => '商城活动参与者'],
                    ['info_type' => '报酬说明', 'info_content' => '商城抽奖现金奖励'],
                ]
            );
        } catch (\Throwable $e) {
            $this->attemptDao->getDb()->where('out_bill_no', $outBillNo)->update([
                'status' => 'FAILED', 'error_message' => mb_substr($e->getMessage(), 0, 500), 'update_time' => time(),
            ]);
            throw $e;
        }
        $state = strtoupper((string)($response['state'] ?? $response['transfer_state'] ?? 'ACCEPTED'));
        $billNo = (string)($response['transfer_bill_no'] ?? '');
        $this->attemptDao->getDb()->where('out_bill_no', $outBillNo)->update([
            'status' => $state, 'wechat_bill_no' => $billNo,
            'response_data' => json_encode($response, JSON_UNESCAPED_UNICODE), 'update_time' => time(),
        ]);
        $success = $state === 'SUCCESS';
        $this->dao->update((int)$record['id'], [
            'transfer_no' => $outBillNo, 'transfer_state' => $state,
            'delivery_status' => $success ? 2 : 1,
            'delivery_time' => $success ? time() : 0, 'update_time' => time(),
        ]);
    }

    private function markSuccess(int $id): void
    {
        $this->dao->update($id, ['delivery_status' => 2, 'delivery_time' => time(), 'update_time' => time()]);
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

    private function maskPhone(string $phone): string
    {
        if (mb_strlen($phone) < 7) return $phone;
        return mb_substr($phone, 0, 3) . '****' . mb_substr($phone, -4);
    }
}
