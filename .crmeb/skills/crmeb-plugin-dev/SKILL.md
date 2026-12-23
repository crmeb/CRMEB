---
name: crmeb-plugin-dev
description: 创建、修改和整改 CRMEB 可安装插件、第三方驱动与 backend/modules 业务模块。按插件开发规范第九节 17 项标准执行开发自查和交付验收。开发前与交付前检查 H1 零侵入、移动端自有 H5 接入和 H3 事件异常隔离。选定类型时先读 references/catalog/00-总览-类型路由与边界.md，再读对应 01-驱动或 02-模块分册。覆盖 plugin.json 清单、Installer 生命周期、菜单种子、消息通知与渠道种子、DIY 声明、打包升级、admin UMD 资源、uni-app pages-modules 独立页放入后的跳转与装修链接、小程序 webview 插件页（壳页面、一次性票据、插件页面分类）；以及产品类型、交易模式、营销观察者、渠道、分销模块的领域归属、Handler 注册、事件、路由、定时任务、数据分层与前端契约；含插件向 MCP 服务贡献工具（McpToolInterface 契约、McpToolsRegister 事件）。凡涉及插件管理或模块业务行为均适用。
---

# CRMEB 插件开发

插件通过 `backend/modules/` 和 `backend/driver/` 下通过校验的 `plugin.json` 自动发现。模块插件通常提供 `App.php` 和 `Installer.php`；纯配置型驱动可以使用通用清单安装器。每个模块都可独立安装，并且必须与同级模块保持隔离。

## 开工前先做 H1 零侵入与 H3 异常隔离检查

先读 [插件开发规范第一至五节及第八节](../../rules/插件开发规范.md)、[第九节 17 项交付验收标准](../../rules/插件开发规范.md#九插件交付验收清单) 和 [类型总览](references/catalog/00-总览-类型路由与边界.md)。用 `git status --short` 记录已有改动。新增、整改、升级都先按下表核对方案，发现依赖改核心的步骤就先调整方案，再写代码。

开工时按 01–17 建立验收记录。列出入口、菜单、角色、各端页面和所有路由，逐页标明目标平台与是否需要打包。按实际交付内容更新记录，保留原编号。

| 核对项 | 开工前要查清的内容 |
| --- | --- |
| 核心表 | 列出建表、写入、清理目标。业务数据用插件自有表关联核心 ID，逐项指出系统写入所用的公开 Service 或 Installer 标准方法，核对共享表准入。 |
| 核心文件与驱动 | 从真实调用方追到扩展点，列出本插件 key、目录、文件部署目标及清理范围。核对驱动发现、实际选用和返回值解析是否都支持新 key。 |
| 核心前端 | 先试已有展示契约和装修链接。独立交互优先选自有 H5 与现有 webview 壳，原生需求核对自动分包，后台核对 UMD。逐步演练商家安装，排查要求改核心前端或复制核心源码的步骤。 |
| 共享事件与启动 | 按 [事件规范 §2.4](../../rules/事件规范.md) 逐个标注关键校验或旁路职责、异常由谁隔离、失败后的返回和日志。按 [注册与契约](references/registration-and-contracts.md) 核对启动、任务和监听器。 |

若缺少扩展点，说明受阻功能、调用位置、当前能独立交付的范围和替代路径。整改重投时逐条对照驳回意见，连同脚本、旧产物和说明一起修正。

**移动端整改示例**

要在商品详情展示活动入口，先核对 `ProductDetailExtend` 和现有 `display_sections` 能否表达该入口。若缺少合适的展示区块，可改为在装修中选择插件链接，跳转到自有 H5。明确说明入口位置变化。若需求指定必须在原位置展示且没有扩展点，将该位置列为未支持，不能把改详情页或复制详情页源码作为安装步骤。

## 确定插件类型

按类型总览中的表格打开对应 `01-驱动-*` 或 `02-模块-*` 分册。

- 业务模块插件：放在 `backend/modules/{category}/{name}/`，或采用现有的扁平结构 `backend/modules/{name}/`。先读 [references/domain-selection.md](references/domain-selection.md) 确定领域归属（product/trade/marketing/channel/agent），再读 [references/registration-and-contracts.md](references/registration-and-contracts.md) 了解注册中心、事件、路由、数据层、定时任务与前端契约。
- 插件需要让 AI 客户端通过 `/api/mcp` 调用本插件能力（新增 MCP 工具、覆盖内置工具）时，阅读 [references/mcp-tools.md](references/mcp-tools.md)。
- 插件需要发送站内信/短信/邮件/机器人等消息通知，或注册自有消息渠道时，阅读 [../crmeb-dev/references/10-消息通知/notice.md](../crmeb-dev/references/10-消息通知/notice.md)（Notice 门面、`getNoticeDefinitions()` / `getNoticeChannelDefinitions()` 种子与渠道契约）。
- 第三方驱动插件：放在 `backend/driver/{category}/{name}/`，其中 category 必须是驱动发现服务已支持的类别。
- Admin 扩展资源：需要协调后端插件生命周期与 Vue 管理端 UMD 产物，阅读 [references/admin-extension.md](references/admin-extension.md)。
- 用户端独立页面优先读 [自有 H5 与 WebView](references/webview-plugin.md)。开发纯 HTML 页面时，使用其中第 2.1 节的余额互转流程，分别核对插件列表直开和装修选链接。需要 uni-app 原生能力时，核对 [自动分包与页面跳转](references/uniapp-pages.md)。

创建清单、修改安装/卸载行为、新增菜单或数据、打包升级版本前，阅读 [references/manifest-and-lifecycle.md](references/manifest-and-lifecycle.md)。

## 必需结构

普通分组模块包含 `App.php`、`Installer.php`、`plugin.json`，需要监听事件时还包括 `event.php`。只创建功能实际需要的目录：`controller/`、`route/`、`service/`、`dao/`、`model/`、`validate/`、`listener/`、`handler/`、`jobs/`、`crontab/`、`pipeline/` 或 `sdk/`。

命名空间使用 `modules\{category}\{name}`。控制器使用 `controller/admin` 和/或相近模块已经采用的用户端结构。路由放在 `route/admin.php`、`route/user.php` 或 `route/manage.php`；路由加载器不会自动补充中间件，因此文件必须自行声明。

## 开发流程

1. 选择同类型、同领域中最接近的现有插件，端到端追踪注册、安装生命周期、路由、Service、事件、admin 页面和 uni-app 调用方，再有意识地修改身份、路径、类和资源归属。
2. 先定义稳定的 Handler 或事件契约，再在其后实现持久化、履约和 UI 细节。在模块 `App::register()` 中注册 Handler，在 `App::boot()` 中加载 `event.php`。
3. 业务逻辑放入 `service/`，查询放入 `dao/`，搜索器/关联放入 `model/`，请求验证放入 `validate/`。与 `app/` 和同级扩展通信时使用核心接口、注册中心或字符串事件；模块可以调用 `app/` 和 `crmeb/`，`app/` 及其他模块均不得直接引用本模块。
4. 确保 `plugin.json` 能通过 `PluginManifest::fromFile()`：`key`、`name`、`type`、`version` 和 `path` 必须是有效字符串，声明路径必须与实际目录一致。模块 key 遵循相近模块约定（如 `product_cardkey`、`activity_seckill` 下划线格式），`plugin.json`、Installer、事件、菜单权限和前端扩展 key 必须一致。
5. `Installer::getKey()` 必须兼容现有记录使用的清单旧 key/path。当旧 key 可能产生歧义时，管理边界优先使用 canonical ID。
6. 安装、种子写入、菜单插入、启用和禁用操作必须幂等；基类 `onEnable()` 默认会重新执行 `seed()`，种子逻辑必须经得起重复调用；清理范围只能覆盖本插件拥有的资源。
7. 移动端按 [10–17 项](../../rules/插件开发规范.md#九插件交付验收清单)设计入口。[免打包 HTML](references/webview-plugin.md) 分开生成插件卡片直达地址和装修 WebView 地址。[需打包分包](references/uniapp-pages.md) 将实际注册路径交给装修选择器，并在随包说明中填写第 16 项各字段。为每个页面核对「返回首页」的目标，按宿主实际首页路由跳转，避免只调用历史返回。插件自带 DIY 组件时在清单声明 `diy.components`（见 manifest-and-lifecycle.md 的 DIY 两节）。
8. 依赖关系写入清单 `require`，不得用分散的运行时判断重复实现。
9. 使用插件间共享表时，覆写 `sharedTables()` 声明准入，卸载用 `dropSharedTableIfUnclaimed()` 仲裁删表，`cleanTable()` 只按归属条件清理自身数据行（表需同步声明进 `getOwnedTables()`）；协议细则见 [.crmeb/rules/架构规范详解.md](../../rules/架构规范详解.md)「插件间共享表准入协议」。
10. 保持前端契约数据驱动：商品 `display_sections`、订单 `page_config`、订单按钮/状态和扩展载荷，应让 admin/uni-app 无需增加中央类型分支即可渲染新能力。新增产品类型或交易模式时，优先向现有前端契约添加数据，不修改核心前端。
11. 先判断改动是否影响已安装实例。对新增菜单、种子等变更检查存量迁移路径，覆盖直接升级。发布前按[插件开发规范第七节](../../rules/插件开发规范.md)核对版本、迁移和产物。
12. 验证发现、安装、启用、禁用、重新启用、卸载和重新安装，再测试领域生命周期。涉及生产数据的插件只能在隔离数据库中测试破坏性生命周期操作。涉及订单时，覆盖该模块参与的创建、支付、取消、履约、退款/售后、列表和详情流程。

## 安全与边界

> 插件二开的强制红线（禁改系统表与框架代码、自有目录与自有表、扩展方式、卸载可还原）真源为 [.crmeb/rules/插件开发规范.md](../../rules/插件开发规范.md)，本节只列高频操作注意项。

- `cleanData()` 中绝不能使用无条件范围的 `DELETE`、`UPDATE` 或清理查询。
- 不得删除共享核心表，也不得删除其他插件拥有的共享菜单或配置记录。
- 覆盖生命周期钩子时必须调用 `parent::onEnable()`/`parent::onDisable()`。
- 驱动设置使用驱动清单和驱动配置存储，按 [插件开发规范第三节](../../rules/插件开发规范.md) 检查写入路径。
- 不得通过手工修改插件安装日志或缓存来模拟成功；应调用公开的生命周期 Service 或管理 API。
- 插件自有缓存使用 `crmeb\services\PluginCacheService`，由服务自动隔离 key 与 tag；不得调用 `CacheService::clear()` / `clearAll()` 清理共享缓存池。修改核心共享数据后，通过对应核心 Service 的精确失效接口清理相关 key。
- 事件调用使用不带 `Listener` 后缀的业务字符串 key。监听器类保留该后缀，并在 `event.php` 中注册。监听器扩展共享载荷时，使用现有引用数据结构和命名空间 key；不得在 `app/` Service 中把模块专属字段摊平。
- 队列任务放在复数 `jobs/`，不得使用已废弃的单数 `job/` 目录。
- 产品类型与交易模式互相正交。只发奖励的观察者不得放入 trade，履约类型也不得实现为营销活动。
- 绝不能向 `app/AppService.php` 添加硬编码模块映射；模块 `App.php` 和注册事件才是扩展机制。
- 上传、安装、卸载和升级会修改文件或数据。只有任务明确授权对应生命周期操作时才能执行。

## 完成检查

交付前逐项执行[第九节 01–17](../../rules/插件开发规范.md#九插件交付验收清单)，同时检查[第八节红线](../../rules/插件开发规范.md)。在获准的隔离环境中先做 01–02，再做各端和接口测试，最后做 03。缺陷修复后复测受影响的编号。

- **04–07** 对照安装器导出的入口与插件卡片，分别用授权和受限账号核对菜单、页面和操作结果。
- **08–09** 从路由表建立「方法、路径、角色、正常用例、异常用例、实际结果」明细。按第九节汇总，核对总数等于已测加未测，已测等于通过加未通过。
- **10–14** 从链接表追到装修选择、保存回显和设备上的实际页面。逐页用无历史记录的独立入口验证返回商城首页，记录登录失效和切换账号的结果。
- **15–17** 对照交付方式核对实际链接和最终页面。需打包时按随包说明从头操作，记录测试版本与实际落地路径。

交付报告按「编号、验收项、结果、证据或原因」列出全部 17 项，附接口明细与统计、待处理问题、复测结果和验收结论。下面的 H1、H3 检查可引用同一份证据。

- [ ] **H1 文件与接入步骤**。对照开工前的 `git status --short`、本次变更和 `unzip -Z1 <插件包>` 清单，复查新增文件、构建产物、README、SQL 和脚本。追踪安装、升级、运行、卸载时的实际写入与删除路径。逐项核对自有目录和扩展目录归属。
- [ ] **H1 数据与前端**。在未打补丁的目标版本和隔离库按随包说明安装。核对表结构及数据变更来源、驱动实际调用、移动端入口和后台页面，禁用或卸载后复查核心与其他插件仍可用。
- [ ] **H3 故障验证**。按 [事件异常验证步骤](references/registration-and-contracts.md) 模拟旁路失败和关键校验失败，分别核对主流程、后续监听器、日志和事务结果。没有对应入口的项目标明不适用。

验证 PHP 和 JSON 语法、清单发现、依赖解析、清单/Installer 身份、菜单/API 权限一致性、路由到控制器解析、安装幂等性、Handler 注册、事件加载、DAO 查询、自有资源清理和前端资源路径。涉及订单时覆盖完整业务流程。打包内容只能是包含唯一有效 `plugin.json` 的插件根目录，绝不能包含本地密钥、运行时数据或无关仓库文件。
