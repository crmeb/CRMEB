<?php
declare(strict_types=1);

namespace modules\product\normal\handler;

use crmeb\trade\order\type\BaseOrderTypeAdapter;
use crmeb\trade\order\type\Button;
use crmeb\trade\order\type\OrderFlowNode;
use app\dao\order\ServiceFulfillmentDao;
use modules\product\normal\dao\NormalOrderDao;
use modules\product\normal\model\NormalOrderModel;
use think\facade\Db;
use think\facade\Event as EventFacade;

/**
 * 实物商品订单流转定义 — 唯一的订单行为数据源
 *
 * ═════════════════════════════ 二开必读 ═════════════════════════════
 *
 * 打开这个文件就能看懂实物商品订单的完整逻辑：
 *
 *   1. 有哪些状态？        → defineStatusTree()  每行一个状态
 *   2. 状态间怎么流转？    → onEnter 回调方法名
 *   3. 每个状态有什么按钮？ → admin_buttons / user_buttons
 *   4. 中台状态码怎么来的？→ center_status 直接标注
 *   5. 列表筛选条件？      → filter 字段
 *
 * ============================== 完整状态流转图 ==============================
 *
 *   pending_payment  待支付 ──────→ 中台 pending_payment
 *     │ 支付成功 → Event → OrderPaidListener → Flow::advance('pending_shipped')
 *     ▼
 *   pending_shipped  待发货 ──────→ 中台 processing
 *     │ 发货 → Event → OrderDeliveryListener → Flow::advance('pending_receive')
 *     ▼
 *   pending_receive  待收货 ──────→ 中台 processing
 *     │ 收货 → Event → OrderTakeListener
 *     ├─ 无需安装 → Flow::advance('pending_review')
 *     └─ 需安装   → Flow::advance('pending_installation')
 *        │ 安装完成 → pending_review
 *        ▼
 *   pending_review  待评价   ────→ 中台 pending_review
 *     │ 评价 → Event → OrderCompleteListener → Flow::advance('completed')
 *     ▼
 *   completed       已完成   ────→ 中台 completed
 *
 *   任意节点可触发：
 *     → canceled    已取消  ────→ 中台 canceled
 *     → after_sale  售后中  ────→ 中台 after_sale
 *     → refunded    已退款  ────→ 中台 refunded
 *
 * ========================== 扩展状态 → 中台状态码映射 ==========================
 *
 * 扩展状态常量                    │ 对应中台 status_code    │ 前端Tab标签
 * ───────────────────────────────┼────────────────────────┼─────────────
 * EXT_STATUS_PENDING_PAYMENT     │ pending_payment        │ 待支付
 * EXT_STATUS_PENDING_SHIPPED     │ processing             │ 待发货
 * EXT_STATUS_PENDING_RECEIVE     │ processing             │ 待收货
 * EXT_STATUS_PENDING_INSTALL     │ processing             │ 待安装
 * EXT_STATUS_PENDING_REVIEW      │ pending_review         │ 待评价
 * EXT_STATUS_COMPLETED           │ completed              │ 已完成
 * EXT_STATUS_CANCELED            │ canceled               │ 已取消
 * ── 以下由 resolveStatusCode 直接处理，不进 defineStatusTree ──
 * refund_status=1                │ after_sale             │ 退换/售后
 * refund_status=2                │ refunded               │ 已退款
 */
class NormalOrderAdapter extends BaseOrderTypeAdapter
{
    // ======================== 扩展状态常量（向后兼容） ========================

    /** 待支付 — 订单刚创建 */
    public const EXT_STATUS_PENDING_PAYMENT = 'pending_payment';

    /** 待发货 — 支付成功，等待管理员发货 */
    public const EXT_STATUS_PENDING_SHIPPED = 'pending_shipped';

    /** 待收货 — 管理员已发货，等待用户确认收货 */
    public const EXT_STATUS_PENDING_RECEIVE = 'pending_receive';

    /** 待安装 — 用户已收货但需要上门安装（特殊流程） */
    public const EXT_STATUS_PENDING_INSTALL = 'pending_installation';

    /** 待评价 — 用户已收货 / 安装已完成，等待用户评价 */
    public const EXT_STATUS_PENDING_REVIEW = 'pending_review';

    /** 已完成 — 用户已评价，订单终结 */
    public const EXT_STATUS_COMPLETED = 'completed';

    /** 已取消 — 订单已取消 */
    public const EXT_STATUS_CANCELED = 'canceled';

    // ======================== 1. 身份标识 ========================

    public static function getSourceType(): string
    {
        return 'normal_order';
    }

    public static function getOrderCategory(): string
    {
        return 'goods';
    }

    public static function getOrderCategoryLabel(): string
    {
        return '商品订单';
    }

    public static function getModelClass(): string
    {
        return NormalOrderModel::class;
    }

    /**
     * 取消时写扩展表的取消标记。该列只存在于实物扩展表。
     * @param string $orderNo 订单号
     * @param string $extStatus 目标扩展状态
     * @param array $extra 附加字段
     */
    protected function updateExtStatus(string $orderNo, string $extStatus, array $extra = []): void
    {
        if ($extStatus === self::EXT_STATUS_CANCELED) {
            $extra['is_cancel'] = 1;
        }
        parent::updateExtStatus($orderNo, $extStatus, $extra);
    }

    // ======================== 2. 状态树（唯一数据源） ========================

    /**
     * 状态树定义
     *
     * 每个节点：
     * - ext_status:    扩展表 eb_pt_normal_order.status 取值
     * - center_status: 映射到中台 eb_order_center.status_code
     * - label:         中文标签（管理端 Tab / 用户端列表）
     * - badge:         列表页业务状态标签（code / text / detail），可为空
     * - admin_buttons: 管理端详情页操作按钮
     * - user_buttons:  用户端操作按钮
     * - filter:        管理端列表按此状态筛选时的 extra 条件
     * - on_enter:      进入该状态时调用的本类方法名（可选，不填则仅执行中台同步）
     */
    protected function defineStatusTree(): array
    {
        return [
            // ───── 待支付 ─────
            OrderFlowNode::make(self::EXT_STATUS_PENDING_PAYMENT)
                ->centerStatus(self::STATUS_PENDING_PAYMENT)
                ->label('待支付')
                ->adminButtons([
                    Button::make('取消订单', 'cancelOrder'),
                    Button::make('订单改价', 'editPrice'),
                ])
                ->userButtons([
                    Button::make('取消订单', 'cancelOrder'),
                    Button::primary('去支付', 'payOrder'),
                ]),

            // ───── 待发货（进入 processing；到店自提同态展示为「待核销」，见 resolveBusinessStatus） ─────
            OrderFlowNode::make(self::EXT_STATUS_PENDING_SHIPPED)
                ->centerStatus(self::STATUS_PROCESSING)
                ->label('待发货')
                ->badge('pending_delivery', '待发货')
                ->adminButtons([
                    Button::primary('去发货', 'goDelivery'),
                    Button::make('订单改价', 'editPrice'),
                ])
                ->userButtons([
                    Button::make('申请退款', 'applyRefund'),
                ])
                ->filter([['pt_normal_order.status', '=', self::EXT_STATUS_PENDING_SHIPPED]]),

            // ───── 待收货（processing） ─────
            OrderFlowNode::make(self::EXT_STATUS_PENDING_RECEIVE)
                ->centerStatus(self::STATUS_PROCESSING)
                ->label('待收货')
                ->badge('pending_receipt', '待收货', '快递运输中')
                ->adminButtons([
                    Button::make('查看物流', 'viewLogistics'),
                    Button::make('确认收货', 'confirmReceive'),
                ])
                ->userButtons([
                    Button::primary('确认收货', 'confirmReceive'),
                    Button::make('查看物流', 'viewLogistics'),
                    Button::make('申请退款', 'applyRefund'),
                ])
                ->filter([['pt_normal_order.status', '=', self::EXT_STATUS_PENDING_RECEIVE]]),

            // ───── 待安装（特殊流程，processing） ─────
            OrderFlowNode::make(self::EXT_STATUS_PENDING_INSTALL)
                ->centerStatus(self::STATUS_PROCESSING)
                ->label('待安装')
                ->badge('pending_installation', '待安装', '等待师傅上门安装')
                ->adminButtons([
                    Button::primary('安装完成', 'installComplete'),
                ])
                ->userButtons([])
                ->filter([['pt_normal_order.status', '=', self::EXT_STATUS_PENDING_INSTALL]])
                ->onEnter('onTakenForInstall'),

            // ───── 待评价（pending_review） ─────
            OrderFlowNode::make(self::EXT_STATUS_PENDING_REVIEW)
                ->centerStatus(self::STATUS_PENDING_REVIEW)
                ->label('待评价')
                ->badge('pending_comment', '待评价')
                ->adminButtons([
                    Button::make('查看物流', 'viewLogistics'),
                ])
                ->userButtons([
                    Button::primary('去评价', 'goComment'),
                    Button::make('查看物流', 'viewLogistics'),
                    Button::make('申请售后', 'applyAfterSale'),
                ])
                ->filter([['pt_normal_order.status', '=', self::EXT_STATUS_PENDING_REVIEW]]),

            // ───── 已完成（终态） ─────
            OrderFlowNode::make(self::EXT_STATUS_COMPLETED)
                ->centerStatus(self::STATUS_COMPLETED)
                ->label('已完成')
                ->adminButtons([])
                ->userButtons([
                    Button::make('查看物流', 'viewLogistics'),
                    Button::make('申请售后', 'applyAfterSale'),
                    Button::primary('再次购买', 'repurchase'),
                ])
                ->filter([['pt_normal_order.status', '=', self::EXT_STATUS_COMPLETED]]),

            // ───── 已取消（终态） ─────
            OrderFlowNode::make(self::EXT_STATUS_CANCELED)
                ->centerStatus(self::STATUS_CANCELED)
                ->label('已取消')
                ->adminButtons([])
                ->userButtons([
                    Button::make('删除订单', 'deleteOrder'),
                    Button::primary('再次购买', 'repurchase'),
                ]),

            // ───── 售后中（由 resolveStatusCode 直接处理） ─────
            OrderFlowNode::make(self::STATUS_AFTER_SALE)
                ->centerStatus(self::STATUS_AFTER_SALE)
                ->label('退换/售后')
                ->adminButtons([
                    Button::primary('处理售后', 'handleAfterSale'),
                ])
                ->userButtons([
                    Button::primary('查看售后', 'viewAfterSale'),
                ]),

            // ───── 已退款（终态） ─────
            OrderFlowNode::make(self::STATUS_REFUNDED)
                ->centerStatus(self::STATUS_REFUNDED)
                ->label('已退款')
                ->adminButtons([])
                ->userButtons([
                    Button::primary('查看售后', 'viewAfterSale'),
                ]),
        ];
    }

    // ======================== 3. 状态推导 ========================

    /**
     * 推导统一状态码
     * 优先级：取消 > 退款完成 > 售后中 > 未支付 > 扩展状态映射
     */
    public function resolveStatusCode(array $sourceOrder): string
    {
        $isCancel     = (bool) ($sourceOrder['is_cancel'] ?? 0);
        $refundStatus = (int) ($sourceOrder['refund_status'] ?? 0);
        $paid         = (bool) ($sourceOrder['paid'] ?? 0);
        $status       = (string) ($sourceOrder['status'] ?? '');

        if ($isCancel || $status === self::EXT_STATUS_CANCELED) return self::STATUS_CANCELED;
        if ($refundStatus === 2) {
            $refundPrice = (float)($sourceOrder['refund_price'] ?? 0);
            $payPrice = (float)($sourceOrder['pay_price'] ?? 0);
            if ($payPrice > 0 && $refundPrice >= $payPrice) {
                return self::STATUS_REFUNDED;
            }
            // 部分退款不终止订单原有履约状态。
            return $this->mapPaidStatusToCenter($status);
        }
        if ($refundStatus === 1) return self::STATUS_AFTER_SALE;
        if (!$paid)              return self::STATUS_PENDING_PAYMENT;

        return $this->mapPaidStatusToCenter($status);
    }

    /**
     * 已支付订单的扩展状态 → 中台状态映射
     */
    private function mapPaidStatusToCenter(string $status): string
    {
        $node = $this->extStatusMap[$status] ?? null;
        return $node['center_status'] ?? self::STATUS_PROCESSING;
    }

    /**
     * 推导支付状态
     */
    public function resolvePayStatus(array $sourceOrder): int
    {
        $refundStatus = (int) ($sourceOrder['refund_status'] ?? 0);
        $refundPrice  = isset($sourceOrder['refund_price']) ? (float) $sourceOrder['refund_price'] : 0.0;
        $payPrice     = isset($sourceOrder['pay_price']) ? (float) $sourceOrder['pay_price'] : 0.0;
        $paid         = (bool) ($sourceOrder['paid'] ?? 0);

        if ($refundStatus === 2) {
            return $refundPrice >= $payPrice
                ? self::PAY_FULL_REFUND
                : self::PAY_PARTIAL_REFUND;
        }
        return $paid ? self::PAY_PAID : self::PAY_UNPAID;
    }

    /**
     * 推导退款状态
     */
    public function resolveRefundStatus(array $sourceOrder): int
    {
        return (int) ($sourceOrder['refund_status'] ?? 0);
    }

    /**
     * 推导业务状态（前端 Badge 展示）
     * 到店自提在「待发货」同态下展示「待核销」，避免详情顶部副文案误导
     */
    public function resolveBusinessStatus(array $sourceOrder): ?array
    {
        $isCancel     = (bool) ($sourceOrder['is_cancel'] ?? 0);
        $refundStatus = (int) ($sourceOrder['refund_status'] ?? 0);
        $paid         = (bool) ($sourceOrder['paid'] ?? 0);
        $status       = (string) ($sourceOrder['status'] ?? '');

        if ($isCancel || $refundStatus >= 2 || !$paid) {
            return null;
        }

        // 通过事件允许其他模块覆盖
        $businessStatus = EventFacade::until('OrderCenterBusinessStatusResolve', [
            'source_type' => self::getSourceType(),
            'order'       => $sourceOrder,
        ]);
        if ($businessStatus) {
            return $businessStatus;
        }

        // 到店自提：支付后同为 pending_shipped，文案应为待核销而非待发货
        if ($status === self::EXT_STATUS_PENDING_SHIPPED && $this->isPickupSourceOrder($sourceOrder)) {
            return ['code' => 'pending_verify', 'text' => '待核销', 'detail' => ''];
        }

        // 从 STATUS_TREE 查找 badge
        return $this->getBadge($status);
    }

    /**
     * 判断源订单是否为到店自提
     * 优先 delivery_type（扩展表），兼容 shipping_type=2
     */
    protected function isPickupSourceOrder(array $sourceOrder): bool
    {
        $deliveryType = (string)($sourceOrder['delivery_type'] ?? '');
        if ($deliveryType === 'pickup') {
            return true;
        }
        return (int)($sourceOrder['shipping_type'] ?? 0) === 2;
    }

    // ======================== 4. 按钮逻辑 ========================

    /**
     * 获取指定状态码的操作按钮
     *
     * PROCESSING 状态需要根据 delivery_time 区分按钮：
     *   - 已发货 → 查看物流 + 确认收货
     *   - 未发货 → 申请退款
     *
     * @param string $statusCode 中台统一状态码
     * @param array $detail 订单详情（含 delivery_time）
     * @return array
     */
    public function getStatusButtons(string $statusCode, array $detail = []): array
    {
        if ($statusCode === self::STATUS_PROCESSING) {
            $buttons = $this->getProcessingButtons($detail);
        } else {
            // 其他状态：从 STATUS_TREE 静态读取
            $node = $this->centerStatusMap[$statusCode][0] ?? null;
            if ($node) {
                $buttons = $node['user_buttons'] ?? [];
            } else {
                // 回退：纯扩展状态节点（after_sale / refunded）
                $buttons = $this->extStatusMap[$statusCode]['user_buttons'] ?? [];
            }
        }

        // 非快递履约（自提/上门/虚拟发货/商家送货）不展示「查看物流」
        return $this->filterLogisticsButtons($buttons, $detail);
    }

    public function getOrderButtons(array $detail): array
    {
        $buttons = parent::getOrderButtons($detail);
        // 送礼订单：已支付且未领取时，提供「送给好友」（与申请退款同在底部按钮组）
        if ($this->isGiftOrder($detail) && $this->isGiftShareable($detail)) {
            array_unshift($buttons, [
                'text'    => '送给好友',
                'action'  => 'shareGift',
                'primary' => true,
                'params'  => ['order_no' => (string)($detail['order_no'] ?? '')],
            ]);
        }
        // parent 已走 getStatusButtons 过滤；此处再滤一次，防止后续插入按钮后遗漏
        return $this->filterLogisticsButtons($buttons, $detail);
    }

    /**
     * 无真实快递轨迹时去掉「查看物流」：
     * - 到店自提 / 上门服务
     * - 虚拟发货（fictitious）/ 商家送货（send）
     */
    protected function filterLogisticsButtons(array $buttons, array $detail): array
    {
        if ($this->hasExpressLogistics($detail)) {
            return $buttons;
        }
        return array_values(array_filter(
            $buttons,
            static fn($btn) => ($btn['action'] ?? '') !== 'viewLogistics'
        ));
    }

    /**
     * 是否具备可查询的快递物流（仅 express 发货）
     */
    protected function hasExpressLogistics(array $detail): bool
    {
        $shippingType = (int)($detail['shipping_type'] ?? 0);
        if (in_array($shippingType, [2, 3], true)) {
            return false;
        }
        $deliveryType = (string)($detail['delivery_type']
            ?? ($detail['extra_info']['delivery']['delivery_type'] ?? ''));
        if (in_array($deliveryType, ['fictitious', 'send', 'pickup', 'door'], true)) {
            return false;
        }
        // 兼容：发货方式字段被误写成 express，但公司名为「虚拟发货」
        if ((string)($detail['delivery_name'] ?? '') === '虚拟发货') {
            return false;
        }
        // 仅快递发货且已有运单号才展示查看物流
        return $deliveryType === 'express' && (string)($detail['delivery_id'] ?? '') !== '';
    }

    /**
     * 是否送礼订单
     */
    protected function isGiftOrder(array $detail): bool
    {
        $extra = $detail['extra_info'] ?? [];
        if (!is_array($extra)) {
            $extra = [];
        }
        return !empty($extra['gift']) || isset($extra['gift_mark']) || (float)($detail['gift_price'] ?? 0) > 0;
    }

    /**
     * 送礼订单是否可分享（已支付且尚未被领取）
     */
    protected function isGiftShareable(array $detail): bool
    {
        if ((int)($detail['pay_status'] ?? 0) !== 1) {
            return false;
        }
        $extra = $detail['extra_info'] ?? [];
        if (!is_array($extra)) {
            $extra = [];
        }
        // 优先读取实体列 gift_uid（领取索引），历史数据回退 extra_info
        $giftUid = (int)($detail['gift_uid'] ?? $extra['gift']['gift_uid'] ?? ($extra['gift_uid'] ?? 0));
        return $giftUid === 0;
    }

    /**
     * 送礼订单生命周期进度条
     *
     * 节点固定为：提交订单 → 支付成功 → 礼品待领 → 礼品已领 → 订单完成。
     * 领取状态由实体列 gift_uid 判定（非 0 表示已被领取；历史数据回退 extra_info.gift.gift_uid），
     * 领取时间取 extra_info.gift.gift_time（历史订单无该字段时留空）。
     *
     * @param array $detail 订单详情（含 status_code、pay_status、extra_info、add_time、pay_time、take_time 等）
     * @return array 返回 {current, status, nodes}
     */
    protected function buildGiftProgress(array $detail): array
    {
        $statusCode  = (string)($detail['status_code'] ?? '');
        $isCancel    = $statusCode === self::STATUS_CANCELED;
        $isAfterSale = $statusCode === self::STATUS_AFTER_SALE;
        $isRefunded  = $statusCode === self::STATUS_REFUNDED;
        $isCompleted = $statusCode === self::STATUS_COMPLETED;

        $extra    = is_array($detail['extra_info'] ?? null) ? $detail['extra_info'] : [];
        $gift     = is_array($extra['gift'] ?? null) ? $extra['gift'] : [];
        // 优先读取实体列 gift_uid（领取索引），历史数据回退 extra_info
        $giftUid  = (int)($detail['gift_uid'] ?? $gift['gift_uid'] ?? ($extra['gift_uid'] ?? 0));
        $giftTime = (int)($gift['gift_time'] ?? 0);
        $addTime  = (int)($detail['add_time'] ?? 0);
        $payTime  = (int)($detail['pay_time'] ?? 0);
        $takeTime = (int)($detail['take_time'] ?? 0);
        // 已领取：礼品待领/礼品已领两个节点同时完成
        $isClaimed = $giftUid > 0;

        $nodes = [
            ['title' => '提交订单', 'key' => 'submit', 'time' => $addTime ? date('Y-m-d H:i:s', $addTime) : '', 'completed' => $addTime > 0],
            ['title' => '支付成功', 'key' => 'pay', 'time' => $payTime ? date('Y-m-d H:i:s', $payTime) : '', 'completed' => $payTime > 0 || (int)($detail['pay_status'] ?? 0) === 1],
            ['title' => '礼品待领', 'key' => 'gift_pending', 'time' => $isClaimed && $giftTime ? date('Y-m-d H:i:s', $giftTime) : '', 'completed' => $isClaimed],
            ['title' => '礼品已领', 'key' => 'gift_received', 'time' => $isClaimed && $giftTime ? date('Y-m-d H:i:s', $giftTime) : '', 'completed' => $isClaimed],
            ['title' => '订单完成', 'key' => 'complete', 'time' => $isCompleted && $takeTime ? date('Y-m-d H:i:s', $takeTime) : '', 'completed' => $isCompleted],
        ];

        // 当前激活节点：取消停在提交订单、售后/退款中断在支付成功、完成后停在订单完成
        if ($isCancel) {
            $current = 0;
        } elseif ($isRefunded || $isAfterSale) {
            $current = 1;
        } elseif ($isCompleted) {
            $current = 4;
        } elseif ($isClaimed) {
            $current = 3; // 已领取，等待订单完成（收货/自动收货）
        } elseif ($payTime > 0) {
            $current = 2; // 已支付，等待好友领取
        } else {
            $current = 0; // 刚提交，未支付
        }

        foreach ($nodes as $i => &$node) {
            $node['active'] = ($i === $current);
        }
        unset($node);

        return [
            'current' => $current,
            'status'  => $statusCode,
            'nodes'   => $nodes,
        ];
    }

    /**
     * PROCESSING 状态动态按钮
     */
    private function getProcessingButtons(array $detail): array
    {
        $extStatus  = $detail['source_status'] ?? '';
        $orderNo    = $detail['order_no'] ?? '';

        // 根据扩展子状态返回对应按钮
        $node = $this->extStatusMap[$extStatus] ?? null;
        if ($node) {
            $buttons = $node['user_buttons'] ?? [];
        } else {
            // 兜底：根据 delivery_time 判断
            $hasShipped = (int)($detail['delivery_time'] ?? 0) > 0;
            $buttons = $hasShipped
                ? [
                    ['text' => '查看物流', 'action' => 'viewLogistics'],
                    ['text' => '确认收货', 'action' => 'confirmReceive', 'primary' => true],
                ]
                : [
                    ['text' => '申请退款', 'action' => 'applyRefund'],
                ];
        }

        // 注入订单号
        foreach ($buttons as &$btn) {
            $btn['params'] = array_merge($btn['params'] ?? [], ['order_no' => $orderNo]);
        }
        unset($btn);
        return $buttons;
    }

    // ======================== 5. 进度条 ========================

    /**
     * 实物商品订单生命周期进度条
     *
     * 根据配送方式展示不同进度节点：
     * - 快递配送（delivery）：提交订单 → 支付成功 → 商品发货 → 确认收货 → 订单评价 → 订单完成
     * - 到店自提（pickup）：  提交订单 → 支付成功 → 到店核销 → 订单评价 → 订单完成
     *
     * @param array $detail 订单详情（含 status_code、source_status、add_time、pay_time、delivery_time、take_time、shipping_type 等）
     * @return array
     */
    public function getProgress(array $detail): array
    {
        $statusCode   = $detail['status_code'] ?? '';
        $sourceStatus = $detail['source_status'] ?? '';
        $isCancel     = $statusCode === self::STATUS_CANCELED;
        $isAfterSale  = $statusCode === self::STATUS_AFTER_SALE;
        $isRefunded   = $statusCode === self::STATUS_REFUNDED;
        $isCompleted  = $statusCode === self::STATUS_COMPLETED;
        $isPendingReview = $statusCode === self::STATUS_PENDING_REVIEW
            || $sourceStatus === self::EXT_STATUS_PENDING_REVIEW;

        // 送礼订单：提交订单 → 支付成功 → 礼品待领 → 礼品已领 → 订单完成
        if ($this->isGiftOrder($detail)) {
            return $this->buildGiftProgress($detail);
        }

        // 判断是否为到店自提（shipping_type=2），默认走快递配送流程
        $isPickup = ($detail['shipping_type'] ?? 0) == 2
            || (($detail['delivery_type'] ?? '') === 'pickup');

        // 根据配送方式定义进度节点（订单完成前固定含「订单评价」）
        if ($isPickup) {
            // 到店自提：提交订单 → 支付成功 → 到店核销 → 订单评价 → 订单完成
            $nodes = [
                ['title' => '提交订单', 'key' => 'submit', 'time_field' => 'add_time'],
                ['title' => '支付成功', 'key' => 'pay', 'time_field' => 'pay_time'],
                ['title' => '到店核销', 'key' => 'verify', 'time_field' => 'delivery_time'],
                ['title' => '订单评价', 'key' => 'review', 'time_field' => ''],
                ['title' => '订单完成', 'key' => 'complete', 'time_field' => ''],
            ];
            $completeIndex = 4;
            $reviewIndex = 3;
        } else {
            // 快递配送：提交订单 → 支付成功 → 商品发货 → 确认收货 → 订单评价 → 订单完成
            $nodes = [
                ['title' => '提交订单', 'key' => 'submit', 'time_field' => 'add_time'],
                ['title' => '支付成功', 'key' => 'pay', 'time_field' => 'pay_time'],
                ['title' => '商品发货', 'key' => 'delivery', 'time_field' => 'delivery_time'],
                ['title' => '确认收货', 'key' => 'receive', 'time_field' => 'take_time'],
                ['title' => '订单评价', 'key' => 'review', 'time_field' => ''],
                ['title' => '订单完成', 'key' => 'complete', 'time_field' => ''],
            ];
            $completeIndex = 5;
            $reviewIndex = 4;
        }

        // 计算每个节点的完成状态和发生时间
        foreach ($nodes as $i => &$node) {
            $time = 0;
            if ($node['time_field']) {
                $time = (int)($detail[$node['time_field']] ?? 0);
            }
            $node['time']      = $time ? date('Y-m-d H:i:s', $time) : '';
            $node['completed'] = $time > 0;
            $node['active']    = false;
        }
        unset($node);

        // 订单评价：评价完成后进入已完成，故已完成即视为评价节点已完成
        $nodes[$reviewIndex]['completed'] = $isCompleted;
        if ($isCompleted) {
            $finishTime = (int)($detail['take_time'] ?? 0) ?: (int)($detail['delivery_time'] ?? 0);
            $nodes[$reviewIndex]['time'] = $finishTime ? date('Y-m-d H:i:s', $finishTime) : '';
        }

        // 订单完成：只有订单真正完成才算完成
        $nodes[$completeIndex]['completed'] = $isCompleted;
        if ($isCompleted) {
            // 到店自提使用核销时间（delivery_time），快递配送使用收货时间（take_time）
            $nodes[$completeIndex]['time'] = $isPickup
                ? ($detail['delivery_time'] ? date('Y-m-d H:i:s', (int)$detail['delivery_time']) : '')
                : ($detail['take_time'] ? date('Y-m-d H:i:s', (int)$detail['take_time']) : '');
        }

        // 重新计算最后一个已完成节点索引
        $lastCompleted = -1;
        foreach ($nodes as $i => $node) {
            if ($node['completed']) {
                $lastCompleted = $i;
            }
        }

        // 确定当前激活节点：
        // 按实际发生的时间字段判断最可靠；状态码作为兜底和终态判断
        $current = -1;
        if ($isCancel) {
            $current = 0; // 已取消：停留在提交订单节点
        } elseif ($isRefunded || $isAfterSale) {
            $current = 1; // 售后/退款：流程中断在支付成功后
        } elseif ($isCompleted) {
            $current = $completeIndex;
        } elseif ($isPendingReview) {
            $current = $reviewIndex; // 待评价：激活「订单评价」
        } elseif ($isPickup) {
            // —— 到店自提 current 映射 ——
            if ($sourceStatus === self::EXT_STATUS_PENDING_SHIPPED
                || $sourceStatus === self::EXT_STATUS_PENDING_RECEIVE
                || (int)($detail['pay_time'] ?? 0) > 0
            ) {
                $current = 2; // 待核销 / 核销环节
            } elseif ((int)($detail['add_time'] ?? 0) > 0) {
                $current = 0; // 刚提交，未支付
            }
        } else {
            // —— 快递配送 current 映射 ——
            if ($sourceStatus === self::EXT_STATUS_PENDING_RECEIVE || $sourceStatus === self::EXT_STATUS_PENDING_INSTALL) {
                $current = 3; // 待收货/待安装：发货已完成
            } elseif ($sourceStatus === self::EXT_STATUS_PENDING_SHIPPED) {
                $current = 2; // 待发货：支付已完成
            } elseif ((int)($detail['delivery_time'] ?? 0) > 0) {
                $current = 3; // 已发货，未收货
            } elseif ((int)($detail['pay_time'] ?? 0) > 0) {
                $current = 2; // 已支付，未发货
            } elseif ((int)($detail['add_time'] ?? 0) > 0) {
                $current = 0; // 刚提交，未支付
            }
        }

        // 兜底：按时间字段顺序取最后一个已完成节点的下一个
        if ($current < 0) {
            $current = min($lastCompleted + 1, count($nodes) - 1);
        }

        // 设置激活状态
        if (isset($nodes[$current])) {
            $nodes[$current]['active'] = true;
        }

        return [
            'current' => $current,
            'status'  => $statusCode,
            'nodes'   => $nodes,
        ];
    }

    // ======================== 6. 生命周期回调 ========================

    /**
     * 后台和用户端共用待安装入口，履约单写入失败时一起回滚订单状态。
     */
    public function advance(string $orderNo, string $extStatus, array $extra = [], array $centerExtra = []): void
    {
        if ($extStatus !== self::EXT_STATUS_PENDING_INSTALL) {
            parent::advance($orderNo, $extStatus, $extra, $centerExtra);
            return;
        }

        Db::transaction(function () use ($orderNo, $extStatus, $extra, $centerExtra) {
            parent::advance($orderNo, $extStatus, $extra, $centerExtra);
        });
    }

    /**
     * 收货后 → 待安装（创建服务履约记录）
     */
    protected function onTakenForInstall(string $orderNo, array $extra = []): void
    {
        $order = app(NormalOrderDao::class)->getOne(['order_no' => $orderNo], 'uid');
        $center = app(\app\services\order\OrderCenterServices::class)->getOne(['order_no' => $orderNo], 'id');
        if (!$order || !$center) {
            throw new \RuntimeException('未找到安装服务对应的实物订单或中台订单');
        }

        $fulfillmentDao = app(ServiceFulfillmentDao::class);
        if ($fulfillmentDao->be(['order_center_id' => $center['id'], 'type' => 'installation'])) {
            return;
        }
        $fulfillmentDao->create([
            'fulfillment_no'  => 'INS' . date('YmdHis') . bin2hex(random_bytes(7)),
            'order_center_id' => $center['id'],
            'order_no'        => $orderNo,
            'uid'             => (int)$order['uid'],
            'type'            => 'installation',
            'status'          => 'pending_assign',
            'add_time'        => time(),
        ]);
    }

    // ======================== 6. 扩展表筛选 ========================

    /**
     * 根据扩展表 filter 条件查询匹配的 order_no 列表
     * 供管理端 OrderController 按扩展状态筛选时使用
     *
     * @param array $filter 筛选条件 [['status', '=', 'pending_review']]
     * @return array 匹配的订单号列表，无结果返回 ['__NONE__']
     */
    public static function resolveExtensionFilter(array $filter): array
    {
        /** @var NormalOrderDao $dao */
        $dao = app()->make(NormalOrderDao::class);
        return $dao->columnByFilters($filter, 'order_no') ?: ['__NONE__'];
    }

    /**
     * 获取状态树（向后兼容 NormalOrderAdapter::getStatusTree()）
     * 返回以前端 Tab 展示为维度的状态分组结构
     * 结构: { centerStatus: { label, children: { extStatus: { code, label, filter } }, buttons } }
     *
     * @return array
     */
    public static function getStatusTree(): array
    {
        $flow = self::instance();
        $tree = [];

        foreach ($flow->statusTree as $node) {
            $centerStatus = $node['center_status'] ?? '';
            $extStatus    = $node['ext_status'] ?? '';
            if (!$centerStatus || !$extStatus) continue;

            if (!isset($tree[$centerStatus])) {
                $tree[$centerStatus] = [
                    'label'    => $node['label'],
                    'children' => [],
                    'buttons'  => $node['user_buttons'] ?? [],
                ];
            }

            // 有 filter 条件的子节点才加入 children（用于 Tab 子筛选）
            if ($node['filter'] ?? null) {
                $tree[$centerStatus]['children'][$extStatus] = [
                    'code'   => $node['badge']['code'] ?? ($centerStatus === self::STATUS_COMPLETED ? 50 : 0),
                    'label'  => $node['badge']['text'] ?? $node['label'],
                    'filter' => $node['filter'],
                ];
            }

            // 合并 admin_buttons（管理端专用，不在 STATUS_TREE 中暴露）
            // 这里保持与旧 NormalOrderAdapter 的兼容性
        }

        return $tree;
    }
}
