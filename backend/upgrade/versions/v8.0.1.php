<?php
declare(strict_types=1);

return [
    'version' => 'CRMEB-KY v8.0.1',
    'code' => 801,
    'description' => '补齐订单服务履约表，兼容 MySQL 默认严格模式',
    'update_sql' => [
        [
            'type' => 1,
            'table' => 'service_fulfillment',
            'findSql' => "SELECT 1 FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '@table'",
            'sql' => <<<'SQL'
CREATE TABLE IF NOT EXISTS `@table` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '履约单主键',
  `fulfillment_no` varchar(32) NOT NULL DEFAULT '' COMMENT '履约单号',
  `order_center_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '订单中台主键',
  `order_no` varchar(32) NOT NULL DEFAULT '' COMMENT '订单号',
  `uid` int unsigned NOT NULL DEFAULT '0' COMMENT '用户ID',
  `type` varchar(32) NOT NULL DEFAULT 'installation' COMMENT '服务类型（installation 上门安装）',
  `status` varchar(32) NOT NULL DEFAULT 'pending_assign' COMMENT '履约状态（pending_assign 待派单）',
  `add_time` int NOT NULL DEFAULT '0' COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_fulfillment_no` (`fulfillment_no`),
  KEY `idx_order_center_id` (`order_center_id`),
  KEY `idx_order_no` (`order_no`),
  KEY `idx_uid` (`uid`),
  KEY `idx_status_add_time` (`status`,`add_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='订单服务履约单';
SQL,
        ],
    ],
    'update_file' => [
        'app/dao/order/ServiceFulfillmentDao.php',
        'app/dao/user/UserOrderCenterDao.php',
        'app/services/system/UpgradeServices.php',
        'app/services/user/UserStoreOrderServices.php',
        'modules/aiagent/Installer.php',
        'modules/product/normal/handler/NormalOrderAdapter.php',
        'config/upgrade.php',
        'upgrade/versions/v8.0.1.php',
    ],
];
