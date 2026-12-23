<?php

// 各站点的菜单 ID 可能不同，先按权限标识或路径定位，再清理角色中的对应 ID。
$updateSql = [];
foreach ([
    "module = 'admin' AND auth_type = 2 AND api_url = 'system/info' AND methods = 'GET'",
    "module = 'admin' AND auth_type = 1 AND (unique_auth = 'system-maintain-auth' OR menu_path = '/system/maintain/auth')",
] as $condition) {
    $updateSql[] = [
        'type' => 7,
        'table' => 'system_role',
        'whereTable' => 'system_menus',
        'whereSql' => "SELECT id AS tabId FROM `@whereTable` WHERE {$condition} LIMIT 1",
        'sql' => "UPDATE `@table` SET rules = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', rules, ','), ',@tabId,', ','))
                  WHERE FIND_IN_SET('@tabId', rules)",
    ];
    $updateSql[] = [
        'type' => 8,
        'table' => 'system_menus',
        'sql' => "DELETE FROM `@table` WHERE {$condition}",
    ];
}
$updateSql[] = [
    'type' => 8,
    'table' => 'system_route',
    'sql' => "DELETE FROM `@table` WHERE app_name = 'adminapi' AND path = 'system/info' AND method = 'GET'",
];

return [
    'version' => 'CRMEB-KY v8.0.2',
    'code' => 802,
    'description' => '移除旧系统信息菜单及其接口',
    'update_sql' => $updateSql,
    'update_file' => [
        'app/adminapi/controller/PublicController.php',
        'app/adminapi/route/route.php',
        'config/upgrade.php',
        'upgrade/versions/v8.0.2.php',
    ],
];
