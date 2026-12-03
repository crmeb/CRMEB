<?php
declare(strict_types=1);

namespace modules\marketing\lottery\model;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

/**
 * 用户抽奖次数模型。
 */
class LotteryUserChance extends BaseModel
{
    use ModelTrait;

    protected $pk = 'id';
    protected $name = 'lottery_user_chance';
}
