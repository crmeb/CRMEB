<?php

declare(strict_types=1);

namespace app\services\driver\map;

use app\dao\driver\DriverDao;
use app\model\driver\Driver;
use app\services\system\module\ModuleInstaller;
use crmeb\exceptions\AdminException;
use crmeb\plugin\ModuleStateChecker;
use crmeb\plugin\PluginManager;
use crmeb\services\driver\DriverRegistry;

/**
 * 地图驱动配置管理。
 */
class MapDriverServices
{
    /** @var DriverDao 驱动字典 */
    protected DriverDao $dao;

    /**
     * 注入驱动字典。
     * @param DriverDao $dao 驱动字典
     */
    public function __construct(DriverDao $dao)
    {
        $this->dao = $dao;
    }

    /**
     * 获取已安装的地图驱动，包含已停用的驱动。
     * @return array
     */
    public function getList(): array
    {
        return array_map(static fn (array $driver): array => [
            'key' => $driver['driver_key'],
            'name' => $driver['driver_name'],
            'enabled' => ModuleStateChecker::isDriverActive($driver['owner_plugin_id']),
        ], $this->dao->getList('map'));
    }

    /**
     * 更新地图插件状态并返回最新列表。
     */
    public function setStatus(string $key, bool $enabled): array
    {
        $pluginId = $this->findDriver($key)->owner_plugin_id;
        $installer = app()->make(ModuleInstaller::class);
        if ($enabled) {
            $installer->enable($pluginId);
        } else {
            $installer->disable($pluginId);
        }

        PluginManager::resetCache();
        return $this->getList();
    }

    /**
     * 获取指定地图插件的配置表单，允许编辑已停用的插件。
     * @param string $key 驱动标识
     * @return array
     */
    public function getConfigFields(string $key): array
    {
        return $this->findDriver($key)->config_fields;
    }

    /**
     * 保存插件声明的地图配置字段。
     * @param string $key 驱动标识
     * @param array $values 表单值
     * @return void
     */
    public function saveConfig(string $key, array $values): void
    {
        $driver = $this->findDriver($key);
        $fields = $driver->config_fields;
        foreach ($fields as &$field) {
            $value = $values[$field['field']] ?? $field['value'] ?? $field['default'] ?? '';
            if (!is_string($value) || strlen($value) > 2048) {
                throw new AdminException('地图配置格式错误');
            }
            $value = trim($value);
            if (!empty($field['required']) && $value === '') {
                throw new AdminException('请填写' . $field['label']);
            }
            $field['value'] = $value;
        }
        unset($field);

        $this->dao->update((int) $driver->id, ['config_fields' => $fields]);
        DriverRegistry::resetCache();
    }

    /**
     * 查询已安装的地图驱动记录。
     * @param string $key 驱动标识
     * @return Driver
     */
    private function findDriver(string $key): Driver
    {
        $driver = $this->dao->getByTypeAndKey('map', $key);
        if (!$driver || !$driver->owner_plugin_id) {
            throw new AdminException('请先安装地图插件');
        }
        return $driver;
    }
}
