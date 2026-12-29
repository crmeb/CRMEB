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

namespace app\dao\system\statistics;

use crmeb\basic\BaseDao;
use app\model\system\statistics\CapitalFlow;

class CapitalFlowDao extends BaseDao
{
    /**
     * 设置模型
     * @return string
     */
    protected function setModel(): string
    {
        return CapitalFlow::class;
    }

    /**
     * 资金流水
     * @param $where
     * @param int $page
     * @param int $limit
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getList($where, $page = 0, $limit = 0)
    {
        return $this->search($where)->when($page && $limit, function ($query) use ($page, $limit) {
            $query->page($page, $limit);
        })->order('id desc')->select()->toArray();
    }

    /**
     * 账单记录
     * @param $where
     * @param int $page
     * @param int $limit
     * @return array
     * @throws \think\db\exception\DataNotFoundException
     * @throws \think\db\exception\DbException
     * @throws \think\db\exception\ModelNotFoundException
     */
    public function getRecordList($where, int $page = 0, int $limit = 0)
    {
        $type = (string)($where['type'] ?? 'day');
        $compact = !empty($where['compact']);
        unset($where['type'], $where['compact']);

        $format = match ($type) {
            // 周一作为一周的起点，按周所属年份分组，跨年周只生成一张账单。
            'week' => '%x-%v',
            'month' => '%Y-%m',
            default => '%Y-%m-%d',
        };
        // 按商城时区（东八区）计算本地时间，避免 MySQL 会话使用 UTC 时将凌晨流水归到前一天。
        $epoch = date('Y-m-d H:i:s', 0);
        $group = "DATE_FORMAT(TIMESTAMPADD(SECOND, add_time, '{$epoch}'), '{$format}')";
        $field = "{$group} as day,"
            . "sum(if(price >= 0,price,0)) as income_price,"
            . "sum(if(price < 0,price,0)) as exp_price,"
            . "min(add_time) as first_time,"
            . "max(add_time) as add_time";
        if ($compact) {
            $field .= ",max(id) as max_id";
        }

        // countWithGroup 会把当前查询的 field 改成 count(*)，不能与 select 共用同一条 query
        $count = (int)$this->search($where, false)->field($field)->group($group)->count();
        $list = $this->search($where, false)
            ->field($field)
            ->group($group)
            ->when($page && $limit, function ($query) use ($page, $limit) {
                $query->page($page, $limit);
            })
            ->order('add_time desc')
            ->select()
            ->toArray();

        // 账单页只回传本组实际交易范围，避免大量流水 ID 超出请求参数上限。
        if ($compact) {
            foreach ($list as &$item) {
                $item['bill_range'] = [
                    'start' => $item['first_time'],
                    'end' => $item['add_time'],
                    'max_id' => $item['max_id'],
                ];
                unset($item['first_time'], $item['max_id']);
            }
            return compact('list', 'count');
        }
        if (!$list) {
            return compact('list', 'count');
        }

        // 按本页账单的首末交易时间批量取明细，复用汇总的筛选条件和分组表达式。
        $flows = $this->search($where, false)
            ->whereBetween('add_time', [end($list)['first_time'], $list[0]['add_time']])
            ->fieldRaw("id, {$group} as day")
            ->cursor();
        $ids = [];
        foreach ($flows as $flow) {
            $ids[$flow['day']][] = $flow['id'];
        }
        foreach ($list as &$item) {
            $item['ids'] = $ids[$item['day']] ?? [];
            unset($item['first_time']);
        }
        return compact('list', 'count');
    }
}
