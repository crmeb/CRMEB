<?php
declare(strict_types=1);

namespace modules\marketing\lottery\dao;

use crmeb\basic\BaseDao;
use modules\marketing\lottery\model\LotteryPrize;

class LotteryPrizeDao extends BaseDao
{
    protected function setModel(): string { return LotteryPrize::class; }
}
