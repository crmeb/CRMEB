<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

use crmeb\exceptions\AdminException;
use crmeb\services\schema\BaseSchemaPageProvider;
use crmeb\utils\FormBuilder as Form;
use modules\marketing\lottery\service\LotteryPrizeServices;

class PrizeListPage extends BaseSchemaPageProvider
{
    public function __construct(protected LotteryPrizeServices $services)
    {
    }

    public static function pageKey(): string { return 'prizes'; }

    public function config(): array
    {
        return [
            'type' => 'list',
            'title' => '奖项设置',
            'actions' => [
                ['action' => 'create', 'label' => '添加奖项', 'theme' => 'primary'],
            ],
            'columns' => [
                ['prop' => 'id', 'label' => 'ID', 'width' => 70],
                ['prop' => 'title', 'label' => '奖项名称', 'minWidth' => 150],
                ['prop' => 'prize_type', 'label' => '类型', 'type' => 'tag', 'width' => 100, 'map' => [
                    'coupon' => ['label' => '优惠券', 'theme' => 'success'],
                    'points' => ['label' => '积分', 'theme' => 'warning'],
                    'cash' => ['label' => '现金红包', 'theme' => 'danger'],
                ]],
                ['prop' => 'reward_text', 'label' => '奖品内容', 'minWidth' => 130],
                ['prop' => 'weight', 'label' => '概率权重', 'width' => 100],
                ['prop' => 'probability_text', 'label' => '当前概率', 'width' => 100],
                ['prop' => 'delivery_text', 'label' => '到账方式', 'width' => 120],
                ['prop' => 'win_message', 'label' => '中奖提示', 'type' => 'ellipsis', 'minWidth' => 180],
                ['prop' => 'status', 'label' => '状态', 'type' => 'switch', 'width' => 80],
                ['prop' => 'sort', 'label' => '排序', 'width' => 80],
            ],
            'row_actions' => [
                ['action' => 'edit', 'label' => '编辑', 'mode' => 'drawer_form'],
                ['action' => 'delete', 'label' => '删除', 'mode' => 'confirm_action', 'confirm' => '删除后历史中奖记录仍会保留，确认删除该奖项？'],
            ],
        ];
    }

    public function list(array $where, int $page, int $limit, array $order = []): array
    {
        return $this->services->list($page, $limit);
    }

    public function form(int $id = 0): array
    {
        $info = $id ? $this->services->get($id) : null;
        if ($id && !$info) throw new AdminException('奖项不存在');

        $type = (string)($info['prize_type'] ?? 'coupon');
        $value = (string)($info['reward_value'] ?? '0');
        $instant = (int)($info['instant_delivery'] ?? 1);
        $typeRule = Form::radio('prize_type', '奖项类型', $type)->options([
            ['label' => '优惠券', 'value' => 'coupon'],
            ['label' => '积分', 'value' => 'points'],
            ['label' => '现金红包', 'value' => 'cash'],
        ])->control([
            ['value' => 'coupon', 'rule' => [
                Form::select('coupon_issue_id', '选择优惠券', (int)($info['coupon_issue_id'] ?? 0))->setOptions($this->services->couponOptions()),
            ]],
            ['value' => 'points', 'rule' => [
                Form::number('reward_value', '积分值', (int)$value)->min(1)->precision(0),
                Form::switches('instant_delivery', '实时到账', $instant)->activeValue(1)->inactiveValue(0),
            ]],
            ['value' => 'cash', 'rule' => [
                Form::number('reward_value', '红包金额（元）', (float)$value)->min(0.01)->max(1999.99)->precision(2),
                Form::switches('instant_delivery', '实时到账', $instant)->activeValue(1)->inactiveValue(0),
            ]],
        ]);

        $fields = [
            Form::input('title', '奖项名称', (string)($info['title'] ?? ''))->required()->maxlength(100),
            $typeRule,
            Form::number('weight', '概率权重', (int)($info['weight'] ?? 0))->min(0)->max(1000)->precision(0),
            Form::input('win_message', '中奖提示', (string)($info['win_message'] ?? '恭喜您中奖啦！'))->maxlength(255),
            Form::number('sort', '排序', (int)($info['sort'] ?? 0))->precision(0),
            Form::switches('status', '启用', (int)($info['status'] ?? 1))->activeValue(1)->inactiveValue(0),
        ];
        return create_form($id ? '编辑奖项' : '添加奖项', $fields, '', $id ? 'PUT' : 'POST');
    }

    public function save(int $id, array $data): void
    {
        $this->services->save($id, $data);
    }

    public function action(string $action, array $payload): array
    {
        $id = (int)($payload['id'] ?? 0);
        if ($action === 'status') {
            $this->services->status($id, (int)($payload['value'] ?? 0));
            return ['msg' => '状态已更新'];
        }
        if ($action === 'delete') {
            $this->services->delete($id);
            return ['msg' => '奖项已删除'];
        }
        return parent::action($action, $payload);
    }
}
