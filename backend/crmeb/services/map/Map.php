<?php

declare(strict_types=1);

namespace crmeb\services\map;

use crmeb\services\driver\DriverRegistry;

/**
 * 从已启用的地图驱动获取选点和位置展示能力。
 */
class Map
{
    /**
     * 获取后台选点配置。
     * @return array|null
     */
    public static function picker(): ?array
    {
        foreach (self::providers() as $provider) {
            if ($picker = $provider->picker()) {
                return $picker;
            }
        }
        return null;
    }

    /**
     * 获取 H5 位置展示地址。
     * @param float $latitude 纬度
     * @param float $longitude 经度
     * @param string $name 地点名称
     * @param string $address 地点地址
     * @return string|null
     */
    public static function location(float $latitude, float $longitude, string $name, string $address): ?string
    {
        foreach (self::providers() as $provider) {
            if ($url = $provider->location($latitude, $longitude, $name, $address)) {
                return $url;
            }
        }
        return null;
    }

    /**
     * 获取兼容已发布客户端的浏览器 Key。
     * @return string
     */
    public static function legacyClientKey(): string
    {
        foreach (self::providers() as $provider) {
            if ($provider instanceof LegacyClientKeyProvider) {
                $key = $provider->legacyClientKey();
                if ($key !== '') {
                    return $key;
                }
            }
        }
        return '';
    }

    /**
     * 按驱动优先级遍历处于启用状态的插件实例。
     * @return iterable<MapProvider>
     */
    private static function providers(): iterable
    {
        foreach (DriverRegistry::scan('map') as $key => $driver) {
            $class = DriverRegistry::getDriverClass('map', $key);
            if ($class && is_subclass_of($class, MapProvider::class)) {
                yield new $class(self::values($driver['config_fields']));
            }
        }
    }

    /**
     * 将驱动配置字段转换为键值。
     * @param array $fields 驱动配置字段
     * @return array
     */
    private static function values(array $fields): array
    {
        $values = [];
        foreach ($fields as $field) {
            $values[$field['field']] = $field['value'] ?? $field['default'] ?? '';
        }
        return $values;
    }
}
