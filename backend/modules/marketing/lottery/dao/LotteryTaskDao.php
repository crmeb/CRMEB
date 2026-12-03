<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryTask;

/**
 * 抽奖任务配置数据访问层。
 */
class LotteryTaskDao extends BaseDao
{
    protected function setModel(): string
    {
        return LotteryTask::class;
    }
}
