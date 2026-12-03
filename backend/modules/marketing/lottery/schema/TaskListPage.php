<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

use crmeb\exceptions\AdminException;
use crmeb\services\schema\BaseSchemaPageProvider;
use crmeb\utils\FormBuilder as Form;
use modules\marketing\lottery\service\LotteryTaskServices;

/**
 * 抽奖任务中心后台配置页。
 */
class TaskListPage extends BaseSchemaPageProvider
{
    public function __construct(protected LotteryTaskServices $services)
    {
    }

    public static function pageKey(): string
    {
        return 'tasks';
    }

    public function config(): array
    {
        return [
            'type' => 'list',
            'title' => '任务配置',
            'actions' => [
                ['action' => 'create', 'label' => '添加任务', 'theme' => 'primary'],
            ],
            'columns' => [
                ['prop' => 'id', 'label' => 'ID', 'width' => 70],
                ['prop' => 'icon', 'label' => '图标', 'width' => 70],
                ['prop' => 'title', 'label' => '任务名称', 'minWidth' => 150],
                ['prop' => 'description', 'label' => '任务说明', 'type' => 'ellipsis', 'minWidth' => 220],
                ['prop' => 'button_text', 'label' => '按钮文字', 'width' => 100],
                ['prop' => 'link_url', 'label' => '跳转页面', 'type' => 'ellipsis', 'minWidth' => 260],
                ['prop' => 'status', 'label' => '启用', 'type' => 'switch', 'width' => 80],
                ['prop' => 'sort', 'label' => '排序', 'width' => 80],
            ],
            'row_actions' => [
                ['action' => 'edit', 'label' => '编辑', 'mode' => 'drawer_form'],
                ['action' => 'delete', 'label' => '删除', 'mode' => 'confirm_action', 'confirm' => '确认删除该任务？'],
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
        if ($id && !$info) {
            throw new AdminException('任务不存在');
        }

        $fields = [
            Form::input('title', '任务名称', (string)($info['title'] ?? ''))->required()->maxlength(100),
            Form::textarea('description', '任务说明', (string)($info['description'] ?? ''))->rows(3)->maxlength(180),
            Form::input('icon', '任务图标', (string)($info['icon'] ?? '🎯'))->maxlength(32),
            Form::input('button_text', '按钮文字', (string)($info['button_text'] ?? '去完成'))->maxlength(30),
            Form::input('link_url', '跳转页面', (string)($info['link_url'] ?? ''))
                ->required()->maxlength(500)->placeholder('例如 /pages/users/user_sgin/index 或 https://example.com'),
            Form::number('sort', '排序', (int)($info['sort'] ?? 0))->precision(0),
            Form::switches('status', '启用', (int)($info['status'] ?? 1))->activeValue(1)->inactiveValue(0),
        ];
        return create_form($id ? '编辑任务' : '添加任务', $fields, '', $id ? 'PUT' : 'POST');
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
            return ['msg' => '任务已删除'];
        }
        return parent::action($action, $payload);
    }
}
