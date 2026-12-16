<?php

declare(strict_types=1);

namespace crmeb\services\map;

/**
 * 地图服务商契约。门店坐标沿用 GCJ-02，其他坐标系由驱动在接入边界适配。
 */
interface MapProvider
{
    /**
     * 读取驱动配置。
     * @param array $config 配置项名称和值
     */
    public function __construct(array $config);

    /**
     * 获取选点 iframe 地址及消息类型，消息坐标通过 latlng.lat 和 latlng.lng 回传。
     * 选点入口跨域跳转时，通过 message_origins 声明额外的可信回传来源。
     * @return array{url: string, message_type: string, message_origins?: list<string>}|null
     */
    public function picker(): ?array;

    /**
     * 获取 H5 位置展示地址。
     * @param float $latitude 纬度
     * @param float $longitude 经度
     * @param string $name 地点名称
     * @param string $address 地点地址
     * @return string|null
     */
    public function location(float $latitude, float $longitude, string $name, string $address): ?string;
}
