<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryUserChance;

/**
 * 用户抽奖次数数据访问层。
 */
class LotteryUserChanceDao extends BaseDao
{
    protected function setModel(): string
    {
        return LotteryUserChance::class;
    }
}
