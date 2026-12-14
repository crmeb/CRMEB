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

namespace app\services\system;

use crmeb\basic\BaseService;

/**
 * 后台用户手机号脱敏
 *
 * 非超级管理员（admin.level != 0）登录后台时，用户手机号中间四位统一显示为 ****，
 * 开关见 config/demo.php 的 user_phone_mask。
 * 只改写后台接口出参，不改模型/DAO 取数，短信、物流、支付等业务仍使用真实手机号。
 * 门店电话等非用户手机号不脱敏。
 *
 * Class UserPhoneMaskServices
 * @package app\services\system
 */
class UserPhoneMaskServices extends BaseService
{
    /**
     * 用户手机号字段，命中即脱敏
     * @var string[]
     */
    protected const MASK_FIELDS = [
        'phone', 'user_phone', 'record_phone', 'contact_phone',
        'drawer_phone', 'agent_phone', 'receiver_phone', 'user_mobile',
    ];

    /**
     * 非用户手机号的父级容器，其下的 phone 不脱敏（订单详情中的门店信息）
     * @var string[]
     */
    protected const EXCLUDE_CONTAINERS = ['store', 'store_info', 'storeInfo'];

    /**
     * 非用户手机号的节点特征，命中任一说明该行是门店等后台自有数据
     * @var string[]
     */
    protected const EXCLUDE_NODE_KEYS = ['detailed_address', 'valid_time', 'store_type', 'oblong_image'];

    /**
     * 中国大陆手机号
     * @var string
     */
    protected const PHONE_PATTERN = '/^1[3-9]\d{9}$/';

    /**
     * 是否启用脱敏：演示配置开启且当前后台账号不是超级管理员
     * @return bool
     */
    public function enabled(): bool
    {
        if (!config('demo.user_phone_mask', false)) {
            return false;
        }
        $request = app()->request;
        if (!$request || !$request->hasMacro('adminInfo')) {
            return false;
        }
        $adminInfo = $request->adminInfo();
        return (int)($adminInfo['level'] ?? 0) !== 0;
    }

    /**
     * 单个手机号脱敏（非手机号格式原样返回）
     * @param mixed $phone
     * @return string
     */
    public function maskPhone($phone): string
    {
        $phone = (string)$phone;
        if (!$this->enabled() || !preg_match(self::PHONE_PATTERN, $phone)) {
            return $phone;
        }
        return substr_replace($phone, '****', 3, 4);
    }

    /**
     * 文本中出现的手机号统一脱敏（用于「昵称|手机号|姓名」等拼接串）
     * @param mixed $text
     * @return string
     */
    public function maskText($text): string
    {
        $text = (string)$text;
        if (!$this->enabled() || $text === '') {
            return $text;
        }
        return (string)preg_replace_callback('/(?<!\d)(1[3-9]\d{9})(?!\d)/', function ($matches) {
            return substr_replace($matches[1], '****', 3, 4);
        }, $text);
    }

    /**
     * 是否为已脱敏的手机号，用于回写保护，避免把 **** 写入数据库
     * @param mixed $value
     * @return bool
     */
    public function isMasked($value): bool
    {
        return str_contains((string)$value, '****');
    }

    /**
     * 递归脱敏接口出参
     * @param array $data 待输出数据
     * @return array
     */
    public function maskData(array $data): array
    {
        if (!$this->enabled()) {
            return $data;
        }
        return $this->maskArray($data, '');
    }

    /**
     * 递归处理数组：手机号字段脱敏，其余字段继续下钻
     * @param array $data 当前节点
     * @param string $container 当前节点所在的父级键
     * @return array
     */
    protected function maskArray(array $data, string $container): array
    {
        $excludePhone = in_array($container, self::EXCLUDE_CONTAINERS, true)
            || array_intersect_key(array_flip(self::EXCLUDE_NODE_KEYS), $data);
        foreach ($data as $key => $value) {
            // 模型/集合在 JSON 输出时本身就会 toArray，这里先转数组再脱敏，输出结构不变
            if (is_object($value) && method_exists($value, 'toArray')) {
                $value = $value->toArray();
            } elseif ($value instanceof \stdClass) {
                $value = (array)$value;
            }
            if (is_array($value)) {
                $data[$key] = $this->maskArray($value, is_string($key) ? $key : $container);
                continue;
            }
            if (is_string($value) && in_array($key, self::MASK_FIELDS, true) && !$excludePhone) {
                $data[$key] = $this->maskPhone($value);
            }
        }
        return $data;
    }
}
