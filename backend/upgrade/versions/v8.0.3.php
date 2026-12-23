<?php

return [
    'version' => 'CRMEB-KY v8.0.3',
    'code' => 803,
    'description' => '修复商品多选分类保存',
    'update_sql' => [
        [
            'type' => 4,
            'table' => 'product_center',
            'field' => 'cate_id',
            'findSql' => "SHOW COLUMNS FROM `@table` WHERE Field = 'cate_id' AND Type LIKE 'int%'",
            'sql' => "ALTER TABLE `@table` MODIFY COLUMN `cate_id` varchar(2048) CHARACTER SET ascii NOT NULL DEFAULT '0' COMMENT '商品分类ID列表（逗号分隔，0表示未分类）'",
            'rollback_sql' => "ALTER TABLE `@table` MODIFY COLUMN `cate_id` int NOT NULL DEFAULT '0' COMMENT '分类ID（可选，实物必填）'",
        ],
    ],
    'update_file' => [
        'app/dao/product/CenterProductDao.php',
        'app/model/product/CenterProductModel.php',
        'app/services/product/CenterProductServices.php',
        'config/upgrade.php',
        'modules/product/normal/Installer.php',
        'modules/product/normal/service/ProductSaveServices.php',
        'modules/product/normal/service/ProductServices.php',
        'modules/product/virtual/service/ProductSaveServices.php',
        'upgrade/versions/v8.0.3.php',
    ],
];
