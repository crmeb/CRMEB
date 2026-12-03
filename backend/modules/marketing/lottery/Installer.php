<?php
declare(strict_types=1);

namespace modules\marketing\lottery;

use app\services\system\admin\SystemRoleServices;
use crmeb\module\BaseModuleInstaller;
use think\facade\Db;

class Installer extends BaseModuleInstaller
{
    public function getKey(): string { return 'activity_lottery'; }
    public function getName(): string { return '抽奖管理'; }
    public function getType(): string { return 'marketing'; }

    public function install(): array
    {
        $result = parent::install();
        if (($result['status'] ?? '') === 'success') {
            app()->make(SystemRoleServices::class)->invalidateAuthCache();
        }
        return $result;
    }

    protected function runMigrate(): void
    {
        if (!$this->hasTable('lottery_config')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_config')}` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `enabled` tinyint(1) NOT NULL DEFAULT 1 COMMENT '活动开关',
                `activity_name` varchar(100) NOT NULL DEFAULT '好运抽奖' COMMENT '活动名称',
                `hero_title` varchar(100) NOT NULL DEFAULT '好运到家' COMMENT '主标题',
                `hero_subtitle` varchar(150) NOT NULL DEFAULT '购物享好礼' COMMENT '副标题',
                `pool_title` varchar(100) NOT NULL DEFAULT '今日奖池' COMMENT '奖池标题',
                `theme_color` varchar(16) NOT NULL DEFAULT '#F0442F' COMMENT '主题色',
                `accent_color` varchar(16) NOT NULL DEFAULT '#FFB321' COMMENT '强调色',
                `background_color` varchar(16) NOT NULL DEFAULT '#FFF1D0' COMMENT '背景色',
                `banner_image` varchar(500) NOT NULL DEFAULT '' COMMENT '顶部背景图',
                `background_image` varchar(500) NOT NULL DEFAULT '' COMMENT '页面背景图',
                `initial_chances` int unsigned NOT NULL DEFAULT 1 COMMENT '新用户初始抽奖次数',
                `winner_count` tinyint unsigned NOT NULL DEFAULT 10 COMMENT '中奖滚动条数量',
                `rules` text NULL COMMENT '活动规则',
                `add_time` int unsigned NOT NULL DEFAULT 0,
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖活动界面配置';");
        }

        if (!$this->hasTable('lottery_user_chance')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_user_chance')}` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `uid` int unsigned NOT NULL DEFAULT 0,
                `total_count` int unsigned NOT NULL DEFAULT 0 COMMENT '累计抽奖次数',
                `used_count` int unsigned NOT NULL DEFAULT 0 COMMENT '已使用次数',
                `add_time` int unsigned NOT NULL DEFAULT 0,
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_uid` (`uid`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖用户次数';");
        }

        if (!$this->hasTable('lottery_prize')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_prize')}` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `title` varchar(100) NOT NULL DEFAULT '' COMMENT '奖项名称',
                `prize_type` varchar(16) NOT NULL DEFAULT 'coupon' COMMENT 'coupon/points/cash',
                `coupon_issue_id` int unsigned NOT NULL DEFAULT 0 COMMENT '优惠券发布ID',
                `reward_value` decimal(12,2) NOT NULL DEFAULT 0.00 COMMENT '积分值或现金元',
                `instant_delivery` tinyint(1) NOT NULL DEFAULT 1 COMMENT '1实时到账 0需审核',
                `weight` smallint unsigned NOT NULL DEFAULT 0 COMMENT '概率权重0-1000',
                `win_message` varchar(255) NOT NULL DEFAULT '' COMMENT '中奖提示',
                `status` tinyint(1) NOT NULL DEFAULT 1,
                `sort` int NOT NULL DEFAULT 0,
                `is_del` tinyint(1) NOT NULL DEFAULT 0,
                `add_time` int unsigned NOT NULL DEFAULT 0,
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status_sort` (`status`,`sort`),
                KEY `idx_coupon_issue` (`coupon_issue_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖奖项';");
        }

        if (!$this->hasTable('lottery_task')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_task')}` (
                `id` int unsigned NOT NULL AUTO_INCREMENT,
                `title` varchar(100) NOT NULL DEFAULT '' COMMENT '任务名称',
                `description` varchar(180) NOT NULL DEFAULT '' COMMENT '任务说明',
                `icon` varchar(32) NOT NULL DEFAULT '🎯' COMMENT '任务图标或表情',
                `button_text` varchar(30) NOT NULL DEFAULT '去完成' COMMENT '按钮文字',
                `link_url` varchar(500) NOT NULL DEFAULT '' COMMENT '跳转页面地址',
                `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '是否启用',
                `sort` int NOT NULL DEFAULT 0 COMMENT '排序',
                `is_del` tinyint(1) NOT NULL DEFAULT 0,
                `add_time` int unsigned NOT NULL DEFAULT 0,
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_status_sort` (`status`,`sort`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖任务中心配置';");
        }

        if (!$this->hasTable('lottery_record')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_record')}` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `record_no` varchar(40) NOT NULL DEFAULT '' COMMENT '中奖记录号',
                `uid` int unsigned NOT NULL DEFAULT 0,
                `user_nickname` varchar(100) NOT NULL DEFAULT '' COMMENT '用户昵称快照',
                `user_phone` varchar(32) NOT NULL DEFAULT '' COMMENT '手机号快照',
                `prize_id` int unsigned NOT NULL DEFAULT 0,
                `prize_title` varchar(100) NOT NULL DEFAULT '' COMMENT '奖项名称快照',
                `prize_type` varchar(16) NOT NULL DEFAULT '' COMMENT '奖项类型快照',
                `reward_value` decimal(12,2) NOT NULL DEFAULT 0.00,
                `coupon_issue_id` int unsigned NOT NULL DEFAULT 0,
                `weight` smallint unsigned NOT NULL DEFAULT 0,
                `win_message` varchar(255) NOT NULL DEFAULT '',
                `audit_status` tinyint NOT NULL DEFAULT 0 COMMENT '0无需审核 1待审核 2通过 3驳回',
                `delivery_status` tinyint NOT NULL DEFAULT 0 COMMENT '0待发放 1处理中 2成功 3失败 4已拒绝',
                `audit_admin_id` int unsigned NOT NULL DEFAULT 0,
                `audit_admin_name` varchar(100) NOT NULL DEFAULT '',
                `audit_remark` varchar(255) NOT NULL DEFAULT '',
                `audit_time` int unsigned NOT NULL DEFAULT 0,
                `delivery_time` int unsigned NOT NULL DEFAULT 0,
                `transfer_no` varchar(64) NOT NULL DEFAULT '' COMMENT '微信转账单号',
                `transfer_state` varchar(32) NOT NULL DEFAULT '',
                `failure_reason` varchar(500) NOT NULL DEFAULT '',
                `add_time` int unsigned NOT NULL DEFAULT 0 COMMENT '抽奖时间',
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_record_no` (`record_no`),
                KEY `idx_uid_time` (`uid`,`add_time`),
                KEY `idx_prize_time` (`prize_id`,`add_time`),
                KEY `idx_audit_time` (`audit_status`,`add_time`),
                KEY `idx_delivery` (`delivery_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖中奖记录';");
        }

        if (!$this->hasTable('lottery_transfer_attempt')) {
            $this->exec("CREATE TABLE `{$this->table('lottery_transfer_attempt')}` (
                `id` bigint unsigned NOT NULL AUTO_INCREMENT,
                `record_id` bigint unsigned NOT NULL DEFAULT 0,
                `out_bill_no` varchar(64) NOT NULL DEFAULT '',
                `amount_fen` int unsigned NOT NULL DEFAULT 0,
                `status` varchar(32) NOT NULL DEFAULT 'created',
                `wechat_bill_no` varchar(64) NOT NULL DEFAULT '',
                `response_data` text NULL COMMENT '脱敏响应',
                `error_message` varchar(500) NOT NULL DEFAULT '',
                `add_time` int unsigned NOT NULL DEFAULT 0,
                `update_time` int unsigned NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uk_out_bill_no` (`out_bill_no`),
                KEY `idx_record` (`record_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$this->charset} COLLATE={$this->collation} COMMENT='抽奖微信转账尝试';");
        }
    }

    protected function rollbackMigrate(): void
    {
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_transfer_attempt')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_record')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_task')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_prize')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_user_chance')}`;");
        $this->exec("DROP TABLE IF EXISTS `{$this->table('lottery_config')}`;");
    }

    protected function getOwnedTables(): array
    {
        return ['lottery_config', 'lottery_user_chance', 'lottery_prize', 'lottery_task', 'lottery_record', 'lottery_transfer_attempt'];
    }

    protected function getMenuConfig(): array
    {
        return [
            [
                'parent_key' => 'core:admin-marketing', 'menu_name' => '抽奖管理',
                'icon' => 'CRMEB-278-choujianghuodong-xianxing', 'sort' => 56, 'is_show' => 1, 'access' => 1,
                'auth_type' => 1, 'unique_auth' => 'admin-marketing-lottery',
                'menu_path' => '/plugin/lottery/overview',
            ],
            [
                'pid' => '@抽奖管理', 'menu_name' => '界面设置', 'sort' => 5,
                'is_show' => 1, 'access' => 1, 'auth_type' => 1,
                'unique_auth' => 'admin-marketing-lottery-settings',
                'menu_path' => '/plugin/lottery/settings',
            ],
            [
                'pid' => '@抽奖管理', 'menu_name' => '任务配置', 'sort' => 4,
                'is_show' => 1, 'access' => 1, 'auth_type' => 1,
                'unique_auth' => 'admin-marketing-lottery-tasks',
                'menu_path' => '/plugin/lottery/tasks',
            ],
            [
                'pid' => '@抽奖管理', 'menu_name' => '奖项设置', 'sort' => 3,
                'is_show' => 1, 'access' => 1, 'auth_type' => 1,
                'unique_auth' => 'admin-marketing-lottery-prizes',
                'menu_path' => '/plugin/lottery/prizes',
            ],
            [
                'pid' => '@抽奖管理', 'menu_name' => '抽奖记录', 'sort' => 2,
                'is_show' => 1, 'access' => 1, 'auth_type' => 1,
                'unique_auth' => 'admin-marketing-lottery-records',
                'menu_path' => '/plugin/lottery/records',
            ],
            [
                'pid' => '@抽奖管理', 'menu_name' => '兑奖审核', 'sort' => 1,
                'is_show' => 1, 'access' => 1, 'auth_type' => 1,
                'unique_auth' => 'admin-marketing-lottery-audits',
                'menu_path' => '/plugin/lottery/audits',
            ],
        ];
    }

    public function onEnable(): void
    {
        // 首版开发期允许已安装站点通过禁用再启用幂等补齐新增自有表，无需卸载清空奖项。
        $this->runMigrate();
        parent::onEnable();
        app()->make(SystemRoleServices::class)->invalidateAuthCache();
    }

    public function onDisable(): void
    {
        parent::onDisable();
        app()->make(SystemRoleServices::class)->invalidateAuthCache();
    }

    protected function seed(): int
    {
        $count = 0;
        if (!$this->tableHasRows('lottery_config')) {
            $now = time();
            $this->exec("INSERT INTO `{$this->table('lottery_config')}`
                (`id`,`enabled`,`activity_name`,`hero_title`,`hero_subtitle`,`pool_title`,`theme_color`,`accent_color`,`background_color`,`initial_chances`,`winner_count`,`rules`,`add_time`,`update_time`)
                VALUES (1,1,'好运抽奖','源头直达 · 好运到家','购物享千元好礼','今日奖池','#F0442F','#FFB321','#FFF1D0',1,10,'每位用户的抽奖次数以页面显示为准。\n积分和优惠券中奖后自动发放到账户。\n现金红包按活动配置实时到账或审核后到账。\n活动最终解释权归平台所有。',{$now},{$now})");
            $count++;
        }
        $categoryId = $this->ensurePluginPageCategory('抽奖管理');
        $count += $this->seedPageLinks($categoryId, [
            ['name' => '抽奖活动', 'url' => '/pages-modules/lottery/index'],
            ['name' => '任务中心', 'url' => '/pages-modules/lottery/task/index'],
            ['name' => '我的奖品', 'url' => '/pages-modules/lottery/record/index'],
        ]);
        return $count;
    }

    protected function cleanData(): int
    {
        return $this->cleanPluginPageLinks(['抽奖管理'], [
            '/pages-modules/lottery/index',
            '/pages-modules/lottery/task/index',
            '/pages-modules/lottery/record/index',
        ]);
    }

    private function tableHasRows(string $table): bool
    {
        return Db::table($this->table($table))->limit(1)->count() > 0;
    }
}
