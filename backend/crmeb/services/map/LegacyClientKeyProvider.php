<?php

declare(strict_types=1);

namespace crmeb\services\map;

/** 已发布客户端地图 SDK 的兼容契约，由能提供兼容浏览器 Key 的驱动实现。 */
interface LegacyClientKeyProvider extends MapProvider
{
    /**
     * 返回可公开给旧客户端使用的浏览器 Key，未配置时返回空字符串。
     * @return string
     */
    public function legacyClientKey(): string;
}
