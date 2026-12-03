<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

/**
 * 抽奖管理父菜单落地页，复用界面设置表单并保持父子路由唯一。
 */
class OverviewPage extends SettingPage
{
    public static function pageKey(): string
    {
        return 'overview';
    }

    public function config(): array
    {
        return ['type' => 'form', 'title' => '抽奖管理', 'submit_text' => '保存设置'];
    }
}
