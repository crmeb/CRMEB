# 驱动插件开发

驱动（`backend/driver/`）是三层架构中的第三方服务底座（支付、短信、上传、邮件、物流、电子面单、发票、打印、机器人、商品采集），与业务模块插件（`backend/modules/`）并列。清单发现、canonical ID、升级包与生命周期验证等共用约定见 [manifest-and-lifecycle.md](manifest-and-lifecycle.md)，本文只描述驱动专属内容。

## 清单与安装

纯配置型驱动不需要自定义 Installer。`ManifestDriverInstaller` 使用清单元数据将其接入统一生命周期和驱动字典；清单必须包含 `driver` 节点，且 `driver_key` 必填。

服务商类放在 `driver/<category>/<name>/`，目录包含 `Driver.php` 与 `plugin.json`，通过 `driver.config_fields` 描述配置。凭据只在运行时提供。对照现有管理器的方法签名，核对新驱动 key、目录和命名空间均独立。

## Driver 实现契约

Driver 命名空间 `driver\{ext}\{DriverName}`，类名默认 `Driver`，继承 `crmeb` 层对应基类：

| 驱动类型 | 基类/接口 | 关键方法 |
|---------|----------|---------|
| pay | `crmeb\services\pay\BasePay` + `PayInterface` | `create()`/`refund()`/`queryRefund()`/`handleNotify()` |
| sms | `crmeb\services\sms\BaseSms` | `send()` 等发送与模板方法 |
| email/bot/upload/logistics/express/invoice/printer/copyproduct | 各自 `crmeb\services\{ext}` 基类 | 按能力实现 |

字段定义、方法签名与回调流程参照同类别驱动的公开契约。支付回调按 [支付分册](catalog/01-驱动-pay-支付.md) 核对验签、通知入口和幂等，避免在驱动内绕开支付处理直接广播订单成功事件。

## 驱动后台管理

沿已有后台入口检查清单发现、配置保存和业务选用。若需要新增核心控制器、路由或管理器才能使用，按 [总览第 2 节](catalog/00-总览-类型路由与边界.md) 记录受阻环节。

## 驱动类别

当前支持上传的驱动类别包括 pay、sms、upload、express、logistics、invoice、email、bot、copyproduct 和 printer。
