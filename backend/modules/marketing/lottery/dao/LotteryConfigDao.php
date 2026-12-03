<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryConfig;

/**
 * 抽奖活动配置数据访问层。
 */
class LotteryConfigDao extends BaseDao
{
    protected function setModel(): string
    {
        return LotteryConfig::class;
    }
}
