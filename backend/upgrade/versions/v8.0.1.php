<?php

// 通过原有菜单定位维护分组，避免存量站点的自增 ID 与扩展菜单冲突。
return [
    'version' => 'CRMEB-KY v8.0.1',
    'code' => 801,
    'description' => '增加维护菜单下的服务监控和只读接口权限',
    'update_sql' => [
        [
            'type' => 7,
            'table' => 'system_menus',
            'sql' => "UPDATE `@table` SET sort = -2 WHERE unique_auth = 'system-crossVersionUpgrade-index' AND sort = -1",
        ],
        [
            'type' => 6,
            'table' => 'system_menus',
            'findSql' => "SELECT id FROM `@table` WHERE unique_auth = 'system-maintain-monitor'",
            'sql' => "INSERT INTO `@table` (pid, icon, menu_name, module, sort, is_show_path, menu_path, path, auth_type, unique_auth, menu_key, mark)
                      SELECT pid, 'CRMEB-166-tongji-xianxing', '服务监控', 'admin', -1, 1, '/system/maintain/monitor', pid, 1, 'system-maintain-monitor', 'core:system-maintain-monitor', '服务监控'
                      FROM `@table` WHERE unique_auth = 'system-maintain-auth' LIMIT 1",
        ],
        [
            'type' => 6,
            'table' => 'system_menus',
            'findSql' => "SELECT id FROM `@table` WHERE unique_auth = 'system-maintain-monitor-read'",
            'sql' => "INSERT INTO `@table` (pid, menu_name, module, api_url, methods, path, auth_type, unique_auth, menu_key, mark)
                      SELECT id, '查看服务监控', 'admin', 'system/monitor', 'GET', CONCAT(pid, '/', id), 2, 'system-maintain-monitor-read', 'core:system-maintain-monitor-read', '服务监控接口权限'
                      FROM `@table` WHERE unique_auth = 'system-maintain-monitor' LIMIT 1",
        ],
    ],
    'update_file' => [
        'app/adminapi/controller/system/SystemMonitorController.php',
        'app/adminapi/route/system.php',
        'app/adminapi/middleware/AdminCheckRoleMiddleware.php',
        'app/services/system/admin/SystemRoleServices.php',
        'app/services/system/SystemMonitorServices.php',
        'config/upgrade.php',
        'upgrade/versions/v8.0.1.php',
    ],
];
