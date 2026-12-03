<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

use crmeb\services\schema\BaseSchemaPageProvider;
use modules\marketing\lottery\dao\LotteryPrizeDao;
use modules\marketing\lottery\service\LotteryRecordServices;

class RecordListPage extends BaseSchemaPageProvider
{
    public function __construct(
        protected LotteryRecordServices $services,
        protected LotteryPrizeDao $prizeDao
    ) {
    }

    public static function pageKey(): string { return 'records'; }

    public function config(): array
    {
        return [
            'type' => 'list', 'title' => '抽奖记录', 'search_first' => true,
            'search' => [
                ['field' => 'prize_id', 'label' => '奖项', 'type' => 'select', 'options' => $this->prizeOptions()],
                ['field' => 'user', 'label' => '用户', 'type' => 'input', 'placeholder' => 'UID/昵称/手机号'],
                ['field' => 'draw_time', 'label' => '抽奖时间', 'type' => 'daterange'],
                ['field' => 'delivery_status', 'label' => '兑奖状态', 'type' => 'select', 'options' => $this->deliveryOptions()],
            ],
            'columns' => $this->columns(),
            'row_actions' => [
                [
                    'action' => 'retry',
                    'label' => '补发',
                    'mode' => 'confirm_action',
                    'confirm' => '确认重新发放该奖品？请先核对失败原因，避免重复到账。',
                    'visible' => [['field' => 'delivery_status', 'op' => 'eq', 'value' => 3]],
                ],
            ],
        ];
    }

    public function list(array $where, int $page, int $limit, array $order = []): array
    {
        return $this->services->list($where, $page, $limit, false);
    }

    /**
     * 执行抽奖记录行操作。
     * @param string $action
     * @param array $payload
     * @return array
     */
    public function action(string $action, array $payload): array
    {
        if ($action === 'retry') {
            return $this->services->retry((int)($payload['id'] ?? 0));
        }
        return parent::action($action, $payload);
    }

    protected function columns(): array
    {
        return [
            ['prop' => 'record_no', 'label' => '记录号', 'minWidth' => 160],
            ['prop' => 'user_text', 'label' => '用户', 'minWidth' => 170],
            ['prop' => 'user_phone_masked', 'label' => '手机号', 'width' => 125],
            ['prop' => 'prize_title', 'label' => '奖项', 'minWidth' => 140],
            ['prop' => 'prize_type', 'label' => '类型', 'type' => 'tag', 'width' => 100, 'map' => [
                'coupon' => ['label' => '优惠券', 'theme' => 'success'],
                'points' => ['label' => '积分', 'theme' => 'warning'],
                'cash' => ['label' => '现金红包', 'theme' => 'danger'],
            ]],
            ['prop' => 'reward_text', 'label' => '奖品内容', 'width' => 120],
            ['prop' => 'draw_time', 'label' => '抽奖时间', 'width' => 170],
            ['prop' => 'audit_status', 'label' => '审核状态', 'type' => 'tag', 'width' => 100, 'map' => [
                '0' => ['label' => '无需审核', 'theme' => 'info'], '1' => ['label' => '待审核', 'theme' => 'warning'],
                '2' => ['label' => '已通过', 'theme' => 'success'], '3' => ['label' => '已驳回', 'theme' => 'danger'],
            ]],
            ['prop' => 'delivery_status', 'label' => '兑奖状态', 'type' => 'tag', 'width' => 100, 'map' => [
                '0' => ['label' => '待发放', 'theme' => 'info'], '1' => ['label' => '处理中', 'theme' => 'warning'],
                '2' => ['label' => '已到账', 'theme' => 'success'], '3' => ['label' => '发放失败', 'theme' => 'danger'],
                '4' => ['label' => '已拒绝', 'theme' => 'danger'],
            ]],
            ['prop' => 'failure_reason', 'label' => '失败原因', 'type' => 'ellipsis', 'minWidth' => 160],
        ];
    }

    protected function prizeOptions(): array
    {
        $rows = $this->prizeDao->getDb()->order('is_del asc,sort desc,id desc')->field('id,title,is_del')->select()->toArray();
        return array_map(fn(array $row) => [
            'label' => $row['title'] . ((int)$row['is_del'] === 1 ? '（已删除）' : ''),
            'value' => (int)$row['id'],
        ], $rows);
    }

    protected function deliveryOptions(): array
    {
        return [
            ['label' => '待发放', 'value' => 0], ['label' => '处理中', 'value' => 1],
            ['label' => '已到账', 'value' => 2], ['label' => '发放失败', 'value' => 3],
            ['label' => '已拒绝', 'value' => 4],
        ];
    }
}
