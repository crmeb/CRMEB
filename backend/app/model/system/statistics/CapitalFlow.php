<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2026 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\model\system\statistics;

use crmeb\basic\BaseModel;
use crmeb\traits\ModelTrait;

class CapitalFlow extends BaseModel
{
    use ModelTrait;

    /**
     * 数据表主键
     * @var string
     */
    protected $pk = 'id';

    /**
     * 模型名称
     * @var string
     */
    protected $name = 'capital_flow';

    /**
     * 交易类型搜索器
     * @param $query
     * @param $value
     */
    public function searchTradingTypeAttr($query, $value)
    {
        if ($value) $query->where('trading_type', $value);
    }

    /**
     * 关键字搜索器
     * @param $query
     * @param $value
     */
    public function searchKeywordsAttr($query, $value)
    {
        if ($value !== '') $query->where('flow_id|order_id|uid|nickname|phone', 'like', '%' . $value . '%');
    }

    /**
     * 批量id搜索器
     * @param $query
     * @param $value
     */
    public function searchIdsAttr($query, $value)
    {
        // 资金流水页不传 ids；账单明确传入空集合时，不能退回全部流水。
        if ($value !== null) {
            $query->whereIn('id', $value === '' ? [] : $value);
        }
    }

    /**
     * 按账单汇总时的首末交易时间和最大流水 ID 查询，排除汇总后新增的流水。
     * @param Model $query
     * @param array|null $value
     * @return void
     */
    public function searchBillRangeAttr($query, $value)
    {
        if ($value === null) return;
        $start = (int)($value['start'] ?? 0);
        $end = (int)($value['end'] ?? 0);
        $maxId = (int)($value['max_id'] ?? 0);
        if ($start <= 0 || $end < $start || $maxId <= 0) {
            $query->whereIn('id', []);
            return;
        }
        $query->whereBetween('add_time', [$start, $end])->where('id', '<=', $maxId);
    }

    /**
     * 仅现金渠道搜索器
     * 资金流水只统计真实资金进出：余额支付(yue)、后台代付(admin)、0 元单(空) 属于站内结算，
     * 即使历史数据中存在也不在资金流水、账单中展示。
     * @param $query
     * @param $value
     */
    public function searchCashOnlyAttr($query, $value)
    {
        if ($value) {
            $query->whereNotIn('pay_type', ['', 'yue', 'admin']);
        }
    }
}
