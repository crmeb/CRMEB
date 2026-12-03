<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

use crmeb\exceptions\AdminException;
use crmeb\services\schema\BaseSchemaPageProvider;
use crmeb\utils\FormBuilder as Form;
use modules\marketing\lottery\dao\LotteryPrizeDao;
use modules\marketing\lottery\dao\LotteryRecordDao;
use modules\marketing\lottery\service\LotteryRecordServices;

class AuditListPage extends BaseSchemaPageProvider
{
    public function __construct(
        protected LotteryRecordServices $services,
        protected LotteryRecordDao $recordDao,
        protected LotteryPrizeDao $prizeDao
    ) {
    }

    public static function pageKey(): string { return 'audits'; }

    public function config(): array
    {
        return [
            'type' => 'list', 'title' => '兑奖审核', 'search_first' => true,
            'tabs' => [
                'field' => 'audit_status', 'with_count' => false,
                'options' => [
                    ['label' => '待审核', 'value' => 1], ['label' => '已通过', 'value' => 2], ['label' => '已驳回', 'value' => 3],
                ],
            ],
            'search' => [
                ['field' => 'prize_id', 'label' => '奖项', 'type' => 'select', 'options' => $this->prizeOptions()],
                ['field' => 'user', 'label' => '用户', 'type' => 'input', 'placeholder' => 'UID/昵称/手机号'],
                ['field' => 'draw_time', 'label' => '中奖时间', 'type' => 'daterange'],
                ['field' => 'delivery_status', 'label' => '到账状态', 'type' => 'select', 'options' => [
                    ['label' => '处理中', 'value' => 1], ['label' => '已到账', 'value' => 2], ['label' => '发放失败', 'value' => 3], ['label' => '已拒绝', 'value' => 4],
                ]],
            ],
            'columns' => [
                ['prop' => 'record_no', 'label' => '记录号', 'minWidth' => 155],
                ['prop' => 'user_text', 'label' => '用户', 'minWidth' => 165],
                ['prop' => 'prize_title', 'label' => '奖项', 'minWidth' => 130],
                ['prop' => 'reward_text', 'label' => '奖品内容', 'width' => 110],
                ['prop' => 'draw_time', 'label' => '中奖时间', 'width' => 170],
                ['prop' => 'audit_status', 'label' => '审核状态', 'type' => 'tag', 'width' => 90, 'map' => [
                    '1' => ['label' => '待审核', 'theme' => 'warning'], '2' => ['label' => '已通过', 'theme' => 'success'], '3' => ['label' => '已驳回', 'theme' => 'danger'],
                ]],
                ['prop' => 'audit_admin_name', 'label' => '审核人', 'width' => 110],
                ['prop' => 'audit_time_text', 'label' => '审核时间', 'width' => 170],
                ['prop' => 'delivery_status', 'label' => '到账状态', 'type' => 'tag', 'width' => 95, 'map' => [
                    '0' => ['label' => '待发放', 'theme' => 'info'], '1' => ['label' => '处理中', 'theme' => 'warning'],
                    '2' => ['label' => '已到账', 'theme' => 'success'], '3' => ['label' => '发放失败', 'theme' => 'danger'], '4' => ['label' => '已拒绝', 'theme' => 'danger'],
                ]],
                ['prop' => 'audit_remark', 'label' => '审核备注', 'type' => 'ellipsis', 'minWidth' => 130],
                ['prop' => 'failure_reason', 'label' => '失败原因', 'type' => 'ellipsis', 'minWidth' => 150],
            ],
            'row_actions' => [
                ['action' => 'edit', 'label' => '审核', 'mode' => 'drawer_form', 'visible' => [['field' => 'audit_status', 'op' => 'eq', 'value' => 1]]],
                ['action' => 'retry', 'label' => '重试发放', 'mode' => 'confirm_action', 'confirm' => '确认重新发放该奖品？', 'visible' => [
                    ['field' => 'audit_status', 'op' => 'eq', 'value' => 2], ['field' => 'delivery_status', 'op' => 'eq', 'value' => 3],
                ]],
            ],
        ];
    }

    public function list(array $where, int $page, int $limit, array $order = []): array
    {
        $where['audit_status'] = $where['audit_status'] ?? 1;
        return $this->services->list($where, $page, $limit, true);
    }

    public function form(int $id = 0): array
    {
        $record = $this->recordDao->getOne(['id' => $id]);
        if (!$record || (int)$record['audit_status'] !== 1) throw new AdminException('记录不存在或已经审核');
        $fields = [
            Form::radio('approved', '审核结果', 1)->options([
                ['label' => '审核通过并发放', 'value' => 1], ['label' => '驳回', 'value' => 0],
            ]),
            Form::textarea('remark', '审核备注', '')->maxlength(255),
        ];
        return create_form('兑奖审核：' . $record['prize_title'], $fields, '', 'POST');
    }

    public function save(int $id, array $data): void
    {
        $request = app('request');
        $admin = (array)$request->adminInfo();
        $this->services->audit(
            $id, (int)($data['approved'] ?? 0) === 1, trim((string)($data['remark'] ?? '')),
            (int)$request->adminId(), (string)($admin['real_name'] ?? $admin['account'] ?? '')
        );
    }

    public function action(string $action, array $payload): array
    {
        if ($action === 'retry') return $this->services->retry((int)($payload['id'] ?? 0));
        return parent::action($action, $payload);
    }

    private function prizeOptions(): array
    {
        $rows = $this->prizeDao->getDb()->order('is_del asc,sort desc,id desc')->field('id,title,is_del')->select()->toArray();
        return array_map(fn(array $row) => [
            'label' => $row['title'] . ((int)$row['is_del'] === 1 ? '（已删除）' : ''),
            'value' => (int)$row['id'],
        ], $rows);
    }
}
