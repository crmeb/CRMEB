<?php

declare(strict_types=1);

namespace driver\map\Tencent;

use crmeb\services\map\LegacyClientKeyProvider;

/**
 * 腾讯地图选点和 H5 位置展示。
 */
class Driver implements LegacyClientKeyProvider
{
    /** @var string 腾讯地图浏览器 Key */
    private string $key;

    /**
     * 读取腾讯地图配置。
     * @param array $config 地图配置
     */
    public function __construct(array $config)
    {
        $this->key = trim((string) ($config['key'] ?? ''));
    }

    /**
     * 返回旧版客户端腾讯地图 SDK 使用的浏览器 Key。
     * @return string
     */
    public function legacyClientKey(): string
    {
        return $this->key;
    }

    /**
     * 获取腾讯地图选点器。
     * @return array|null
     */
    public function picker(): ?array
    {
        if ($this->key === '') {
            return null;
        }
        return [
            'url' => 'https://apis.map.qq.com/tools/locpicker?' . http_build_query([
                'type' => 1,
                'key' => $this->key,
                'referer' => 'myapp',
            ], '', '&', PHP_QUERY_RFC3986),
            'message_type' => 'locationPicker',
            // 选点入口跳转后，由该域名回传坐标。
            'message_origins' => ['https://mapapi.qq.com'],
        ];
    }

    /**
     * 获取腾讯地图位置页。
     * @param float $latitude 纬度
     * @param float $longitude 经度
     * @param string $name 地点名称
     * @param string $address 地点地址
     * @return string|null
     */
    public function location(float $latitude, float $longitude, string $name, string $address): ?string
    {
        if ($this->key === '') {
            return null;
        }

        // 分号是 marker 字段分隔符，地点名称和地址中的分号须作为文本显示。
        $name = str_replace(';', '；', $name);
        $address = str_replace(';', '；', $address);
        return 'https://apis.map.qq.com/tools/poimarker?' . http_build_query([
            'type' => 0,
            'marker' => "coord:{$latitude},{$longitude};title:{$name};addr:{$address}",
            'key' => $this->key,
            'referer' => 'myapp',
        ], '', '&', PHP_QUERY_RFC3986);
    }
}
