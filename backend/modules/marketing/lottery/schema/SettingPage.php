<?php
declare(strict_types=1);

namespace modules\marketing\lottery\schema;

use crmeb\services\schema\BaseSchemaPageProvider;
use crmeb\utils\FormBuilder as Form;
use modules\marketing\lottery\service\LotteryConfigServices;
use think\facade\Route as Url;

/**
 * 抽奖活动界面设置页。
 */
class SettingPage extends BaseSchemaPageProvider
{
    public function __construct(protected LotteryConfigServices $services)
    {
    }

    public static function pageKey(): string
    {
        return 'settings';
    }

    public function config(): array
    {
        return ['type' => 'form', 'title' => '抽奖界面设置', 'submit_text' => '保存设置'];
    }

    public function form(int $id = 0): array
    {
        $info = $this->services->get();
        $imageUrl = Url::buildUrl(config('app.admin_prefix', 'admin') . '/widget.images/index', ['fodder' => 'image']);
        $fields = [
            Form::switches('enabled', '活动状态', (int)$info['enabled'])->activeValue(1)->inactiveValue(0),
            Form::input('activity_name', '活动名称', (string)$info['activity_name'])->required()->maxlength(100),
            Form::input('hero_title', '页面主标题', (string)$info['hero_title'])->required()->maxlength(100),
            Form::input('hero_subtitle', '页面副标题', (string)$info['hero_subtitle'])->maxlength(150),
            Form::input('pool_title', '奖池标题', (string)$info['pool_title'])->maxlength(100),
            Form::input('theme_color', '主题颜色', (string)$info['theme_color'])->required()->maxlength(7),
            Form::input('accent_color', '强调颜色', (string)$info['accent_color'])->required()->maxlength(7),
            Form::input('background_color', '背景颜色', (string)$info['background_color'])->required()->maxlength(7),
            Form::frameImage('banner_image', '顶部背景图', $imageUrl, (string)$info['banner_image'])
                ->icon('el-icon-picture-outline')->width('950px')->height('560px')->Props(['footer' => false]),
            Form::frameImage('background_image', '页面背景图', $imageUrl, (string)$info['background_image'])
                ->icon('el-icon-picture-outline')->width('950px')->height('560px')->Props(['footer' => false]),
            Form::number('initial_chances', '新用户初始次数', (int)$info['initial_chances'])->min(0)->max(9999)->precision(0),
            Form::number('winner_count', '滚动中奖条数', (int)$info['winner_count'])->min(5)->max(20)->precision(0),
            Form::textarea('rules', '活动规则', (string)$info['rules'])->rows(8)->maxlength(3000),
        ];
        return create_form('抽奖界面设置', $fields, '', 'POST');
    }

    public function save(int $id, array $data): void
    {
        $this->services->save($data);
    }
}
