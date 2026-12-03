<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use crmeb\exceptions\AdminException;
use modules\marketing\lottery\dao\LotteryConfigDao;

/**
 * 抽奖活动界面与规则配置服务。
 */
class LotteryConfigServices
{
    public function __construct(protected LotteryConfigDao $dao)
    {
    }

    /**
     * 获取单例配置。
     * @return array
     */
    public function get(): array
    {
        $model = $this->dao->getOne(['id' => 1]);
        return $model ? $model->toArray() : $this->defaults();
    }

    /**
     * 保存单例配置。
     * @param array $input
     * @return void
     */
    public function save(array $input): void
    {
        $initialChances = (int)($input['initial_chances'] ?? 1);
        $winnerCount = (int)($input['winner_count'] ?? 10);
        if ($initialChances < 0 || $initialChances > 9999) {
            throw new AdminException('初始抽奖次数必须是0到9999的整数');
        }
        if ($winnerCount < 5 || $winnerCount > 20) {
            throw new AdminException('中奖滚动数量必须是5到20的整数');
        }

        $data = [
            'enabled' => (int)!empty($input['enabled']),
            'activity_name' => $this->text($input, 'activity_name', 100, '好运抽奖'),
            'hero_title' => $this->text($input, 'hero_title', 100, '好运到家'),
            'hero_subtitle' => $this->text($input, 'hero_subtitle', 150, '购物享好礼'),
            'pool_title' => $this->text($input, 'pool_title', 100, '今日奖池'),
            'theme_color' => $this->color($input['theme_color'] ?? '', '#F0442F'),
            'accent_color' => $this->color($input['accent_color'] ?? '', '#FFB321'),
            'background_color' => $this->color($input['background_color'] ?? '', '#FFF1D0'),
            'banner_image' => mb_substr(trim((string)($input['banner_image'] ?? '')), 0, 500),
            'background_image' => mb_substr(trim((string)($input['background_image'] ?? '')), 0, 500),
            'initial_chances' => $initialChances,
            'winner_count' => $winnerCount,
            'rules' => trim((string)($input['rules'] ?? '')),
            'update_time' => time(),
        ];
        if ($this->dao->be(1)) {
            $this->dao->update(1, $data);
            return;
        }
        $data['id'] = 1;
        $data['add_time'] = time();
        $this->dao->save($data);
    }

    /**
     * 获取前台安全配置。
     * @return array
     */
    public function publicConfig(): array
    {
        $config = $this->get();
        unset($config['add_time'], $config['update_time']);
        $config['enabled'] = (int)$config['enabled'];
        return $config;
    }

    private function defaults(): array
    {
        return [
            'id' => 1, 'enabled' => 1, 'activity_name' => '好运抽奖',
            'hero_title' => '源头直达 · 好运到家', 'hero_subtitle' => '购物享千元好礼',
            'pool_title' => '今日奖池', 'theme_color' => '#F0442F',
            'accent_color' => '#FFB321', 'background_color' => '#FFF1D0',
            'banner_image' => '', 'background_image' => '', 'initial_chances' => 1,
            'winner_count' => 10,
            'rules' => "每位用户的抽奖次数以页面显示为准。\n积分和优惠券中奖后自动发放到账户。\n现金红包按活动配置实时到账或审核后到账。\n活动最终解释权归平台所有。",
        ];
    }

    private function text(array $input, string $key, int $length, string $fallback): string
    {
        $value = trim((string)($input[$key] ?? ''));
        return mb_substr($value === '' ? $fallback : $value, 0, $length);
    }

    private function color(mixed $value, string $fallback): string
    {
        $value = strtoupper(trim((string)$value));
        if ($value === '') {
            return $fallback;
        }
        if (!preg_match('/^#[0-9A-F]{6}$/', $value)) {
            throw new AdminException('颜色值必须使用 #RRGGBB 格式');
        }
        return $value;
    }
}
