# 插件移动端纯 HTML 页面与 WebView 接入

新插件的移动端页面放在 H5 里，由小程序里的一个固定壳页面用 `<web-view>` 打开。壳页面随小程序发过一次之后，后续插件只安装后端、发布 H5，不用为每个插件重新打包小程序。

核心已经提供、插件不要改的入口：

- 壳页面：`frontend/uni-app/src/pages/annex/plugin_web_view/index.vue`
- 票据：`POST /api/webview/ticket`、`POST /api/webview/ticket/exchange`

纯 HTML 插件先看第 2.1 节。第 4、7 节的 Vue 源码和 `@/` 导入仅适用于 uni-app 分包开发。独立 H5 使用自己的页面、请求封装和成品资源。交付边界见[插件开发规范第 21 条](../../../rules/插件开发规范.md)，清单与卸载见 [生命周期](manifest-and-lifecycle.md)。

## 1. 什么时候用

用 webview 模式：

- 列表、详情、表单、领券、多页跳转
- 要跟随后台主题色
- 要登录后的用户接口
- 希望插件上线时不再发一版小程序

不用 webview 模式，仍把页面打进小程序分包：

- 微信支付、订阅消息、手机号授权、小程序分享卡片
- 必须调用只存在于小程序端的接口

这些能力要回到壳外面的原生页完成。`#ifdef MP` 在 H5 构建里会被删掉，不要把小程序 API 写进插件页。

已经按分包发布的旧插件（秒杀、抽奖等）保持原路径，不要改成这条壳链接。它们的装修分类仍在「商城页面 / 营销链接」。

## 2. 打开时实际发生的事

```text
装修选中的链接
  /pages/annex/plugin_web_view/index?path=%2Fpages-modules%2F<目录>%2Findex
        │
        ▼
壳页面（小程序原生页，包里只有这一页）
  未登录 → 现有登录页，登录后回到壳页面
  已登录 → POST /api/webview/ticket { path }
        │
        ▼
<web-view src="{H5 域名}/pages-modules/<目录>/index?ticket=...">
        │
        ▼
插件页
  POST /api/webview/ticket/exchange { ticket, path }
  写入本页 token，地址栏去掉 ticket
  再请求本插件自己的接口
        │
        ▼
页内 uni.navigateTo 到详情
  不再签发票据，沿用刚换到的 token
```

H5 开发时，壳页面和插件页在同一个源，web-view 就是一个 iframe。小程序里，web-view 打开的是 `HTTP_REQUEST_URL` 上的已发布 H5，这个域名必须已经配进小程序业务域名。

### 2.1 纯 HTML 页面按余额互转流程交付

以「余额互转」1.0.0 为例。新插件将 `balance_transfer` 换成自己的模块目录名，独立定义页面标识。以下路径和方法足以说明接入方式，无需取得示例安装包。

| 用途 | 示例值 |
| --- | --- |
| 包内静态成品 | `<插件根目录>/frontend/h5/index.html` |
| 插件自有部署类 | `H5Page.php`，集中定义 `PATH`、`deploy()` 和 `remove()` |
| `H5Page::PATH` 与插件列表的 `mobile_path` | `/pages-modules/balance_transfer/index` |
| 安装后生成的文件（相对 `backend/public/`） | `pages-modules/balance_transfer/index/index.html` |
| 装修「选择链接」保存的 URL | `/pages/annex/plugin_web_view/index?path=%2Fpages-modules%2Fbalance_transfer%2Findex` |

#### 安装器怎样管理页面

1. 在插件目录准备可直接运行的 HTML、样式和脚本。纯 HTML 交付只依赖包内成品，即使包内另附 Vue 分包源码，商家也无需复制源码或重新编译商城。
2. `runMigrate()` 和 `onEnable()` 调用 `H5Page::deploy()`。用 `public_path(self::PATH)` 定位独占目录。核对源文件和插件专属标记，拒绝符号链接及不属于本插件的同名文件。在目标目录写临时文件，确认完整后再重命名替换。部署失败给出明确错误。启用时保留 `parent::onEnable()`，由父类再次执行 `seed()`。
3. `seed()` 用 `ensurePluginPageCategory($this->getName())` 建分类，用 `seedPageLinks()` 登记下方 `webviewPageUrl()`。每个可选页面各一条，详情参数编码方式见第 5 节。升级已有站点时按[插件开发规范第 38、39 条](../../../rules/插件开发规范.md)补齐链接并验证新资源。
4. `onDisable()` 保留 `parent::onDisable()`，撤下页面和本插件装修链接。卸载时由 `cleanData()` 调用 `cleanPluginPageLinks()`，由 `rollbackMigrate()` 调用 `H5Page::remove()`。删除前再次核对文件归属，只移除匹配的文件和已空的自有目录。禁用时只清理入口，若 `cleanData()` 还负责清空业务数据，应单独提取撤下链接的方法。

#### 两个入口怎样填写

在插件的 `Installer.php` 中分别返回直达路径和壳链接。插件卡片从 `exportClientEntries()` 取入口并拼接商城 H5 域名。管理端入口由 `getMenuConfig()` 的可见页面解析，余额互转示例没有管理页，返回空菜单。

```php
protected function resolveMobileEntryPath(): string
{
    return H5Page::PATH;
}

private function webviewPageUrl(): string
{
    return '/pages/annex/plugin_web_view/index?path=' . rawurlencode(H5Page::PATH);
}
```

#### HTML 打开后怎样识别用户

| 进入方式 | 页面处理 |
| --- | --- |
| 装修 WebView，URL 含 `ticket` | 读取票据，立即从地址栏移除，保留业务参数。用票据和签发时的原始目标路径调用 `POST /api/webview/ticket/exchange`。成功后按商城 H5 缓存格式同步 `token` 和 `expires_time`，清除旧账号的 `UID`、`USER_INFO` 残留。兑换失败时停止业务请求，提示从商城入口重新打开。 |
| 插件列表直开，URL 不含 `ticket` | 读取同源商城 H5 的 `LOGIN_STATUS_TOKEN`，按 `UNI-APP-CRMEB:TAG` 中对应的 `expire` 检查秒级过期时间。无有效登录态时显示「前往商城登录」，跳转 `/pages/users/login/index`。示例将 `login_back_url` 设为个人中心 `/pages/user/index`。 |

商城 H5 的缓存格式以 `frontend/uni-app/src/config/cache.js` 和 `frontend/uni-app/src/utils/cache.js` 为准。更新单个标签时保留其他缓存项。独立 HTML 用同源 `/api/` 请求插件接口，按宿主约定在请求头带 `Authori-zation: Bearer <token>`。服务端通过登录中间件识别用户。遇到登录失效时隐藏个人数据，提示重新登录。主题色可从 `/api/theme_info/theme` 获取，主题请求失败仍显示默认页面。

#### 上线前分别验证两个入口

- 对照[交付验收第 14 项](../../../rules/插件开发规范.md#九插件交付验收清单)逐页点击「返回首页」。浏览器直开时确认到达商城首页，WebView 内确认通过宿主支持的导航方式回到商城首页。分别测试无历史记录的入口，不能只检查是否有返回箭头。
- 插件列表点击「前往移动端」，在实际 H5 域名打开无扩展名的 `PATH`。检查响应正文有插件专属标记和页面标题。即使 HTTP 为 200，也可能返回商城首页。检查静态目录的 `index.html` 是否优先于应用路由，目录重定向是否保留查询参数。
- 在装修组件「选择链接 → 插件页面 → 插件名」选中页面并保存，重新打开核对回显，再从移动端点击。测试无登录态、已有登录态、切换账号、过期或重复票据。核对打开的用户和业务参数，失败时显示可操作提示。
- 本地 uni-app 开发服务默认不会提供后端 `public/pages-modules/` 的静态文件。按实际域名核对插件列表使用的 `h5BaseURL`、H5 壳使用的当前源和小程序使用的 `HTTP_REQUEST_URL`。确认目标站点同时能访问插件静态页和 `/api/`。
- 反复禁用、启用，检查文件和选择器链接同步撤下与恢复，链接数量不增加。升级后对照新版本页面内容，卸载后检查其他插件页面仍可打开。

## 3. 核心已提供的部分

插件不要复制或修改这些文件：

| 能力 | 位置 |
| --- | --- |
| 壳页面 | `frontend/uni-app/src/pages/annex/plugin_web_view/index.vue` |
| 签发、兑换 | `backend/app/api/controller/v1/WebviewTicketController.php` |
| 票据规则 | `backend/app/services/user/WebviewTicketServices.php` |
| 装修弹窗读链接 | `diy/get_page_category` 把链接挂在末级分类的 `links` 上 |
| 未安装提示 | 用户端 miss 路由。插件路由未加载时返回「插件 [名称] 未安装或未启用，请先安装/启用后再访问」 |

票据规则：

- 只有已登录用户能签发，有效期 120 秒，使用一次后作废
- `path` 只能是 `/pages-modules/<目录>/<页面>`，可带查询参数，不能带 `ticket`
- 兑换时的 `path` 必须和签发时完全一致，否则票据作废
- 不能用票据打开商城原有页面或任意网址

## 4. 使用 uni-app 分包时的源码示例

目录名用后端模块路径的最后一段。清单 key 仍是 `marketing_xxx` 这种复合标识，不要拿来当页面目录名。

```text
backend/modules/marketing/example/
├── plugin.json
├── App.php
├── Installer.php
├── route/user.php
└── controller/user/v1/ExampleController.php

frontend/uni-app/src/pages-modules/example/
├── routes.js
├── api.js
├── session.js          换票据，见下文
├── pages.json
├── index.vue
└── detail/index.vue
```

`App.php` 没有自己的注册逻辑时，`register()` / `boot()` 留空。有事件时在 `boot()` 里加载本模块 `event.php`。

## 5. 清单和安装器

`plugin.json` 至少包含 `key`、`name`、`type`、`version`、`path`。`path` 与目录一致，例如 `modules/marketing/example`。`name` 会用在未安装提示和装修分类名上，写成商家能看懂的插件名。

Installer 继承 `crmeb\module\BaseModuleInstaller`，实现 `getKey()`、`getName()`、`getType()`、`getMenuConfig()`、`runMigrate()`、`rollbackMigrate()`。没有后台菜单就让 `getMenuConfig()` 返回 `[]`。没有自有表，迁移方法留空。

装修链接挂在一级分类「插件页面」下，每个插件一个子分类。子分类名用插件名，不要再挂到「营销链接」。

写入的 `url` 不是 `routes.js` 里的页面路径，而是壳页面地址。`path` 参数把插件路径编码一次：

```php
private const LINKS = [
    [
        'name' => '示例首页',
        'url'  => '/pages/annex/plugin_web_view/index?path=%2Fpages-modules%2Fexample%2Findex',
    ],
    [
        'name' => '示例详情',
        'url'  => '/pages/annex/plugin_web_view/index?path=%2Fpages-modules%2Fexample%2Fdetail%2Findex',
    ],
];

protected function seed(): int
{
    $cateId = $this->ensurePluginPageCategory($this->getName());
    $count = $this->seedPageLinks($cateId, self::LINKS);
    // 链接以前写错过分类时，按 url 归到现在的子分类
    $count += $this->claimPageLinks($cateId, array_column(self::LINKS, 'url'));
    return $count;
}

protected function cleanData(): int
{
    return $this->cleanPluginPageLinks([$this->getName()], array_column(self::LINKS, 'url'));
}
```

`seedPageLinks()` 按 url 全局查重，已存在的不重复插入。`claimPageLinks()` 只把这几条 url 挪到本插件分类。`cleanPluginPageLinks()` 删掉这些链接；子分类空了才删分类；「插件页面」下没有其他插件时才删这个一级分类。

`onEnable()` 会再跑一遍 `seed()`。改了链接或分类后，对已安装插件执行一次禁用再启用即可，不必卸掉重装。

详情若还要带业务参数，编码进 `path`，不要另写一个未编码的 `?id=` 在壳地址外面：

```text
/pages/annex/plugin_web_view/index?path=%2Fpages-modules%2Fexample%2Fdetail%2Findex%3Fid%3D1
```

插件页 `onLoad` 从 `options.id` 读取。`path` 里不要自己加 `ticket`。

## 6. 用户接口

路由放在本模块 `route/user.php`，加载器不会补中间件，文件里自己写上跨域、站点开关和登录：

```php
Route::group('v2', function () {
    Route::get('example/profile', [ExampleController::class, 'profile']);
})->middleware(\app\http\middleware\AllowOriginMiddleware::class)
    ->middleware(\app\api\middleware\StationOpenMiddleware::class)
    ->middleware(\app\api\middleware\AuthTokenMiddleware::class, true);
```

路径里要有模块目录名 `example`。未安装或未启用时，路由不会加载，miss 会按这一段目录名找到插件并返回可读说明。第一段是 `v2` 时也要能对上，不要只把插件名放在查询参数里。

控制器只返回当前登录用户自己的数据，用户 id 用 `$request->uid()`，不要信任前端传来的 uid。

## 7. uni-app 分包页面示例

`routes.js` 只保存插件页自己的路径，不写壳地址：

```js
const MODULE_NAME = 'example';

export default {
  index: `/pages-modules/${MODULE_NAME}/index`,
  detail: `/pages-modules/${MODULE_NAME}/detail/index`,
};
```

模块根 `pages.json` 的 `path` 写 `index`、`detail/index`，不要带 `pages-modules/example/` 前缀。

页面打开时先换票据，再请求业务接口。没有票据时沿用页内已经换到的 token，这样详情页不用再要一次票据。两种都没有，就提示从插件入口打开，不要在插件页里调用 `toLogin()`。登录只由壳页面处理，登录页会按 `login_back_url` 回到壳页面。

```js
import { onLoad } from '@dcloudio/uni-app';
import { applyTheme } from '@/utils/theme.js';
import routes from './routes.js';
import { acceptWebviewTicket } from './session.js';
import { getExampleProfile } from './api.js';

onLoad(async (option) => {
  applyTheme();
  const ready = await acceptWebviewTicket(option.ticket || '', routes.index);
  if (!ready) {
    errorText.value = '请从插件入口打开';
    return;
  }
  const res = await getExampleProfile();
  profile.value = res.data;
});
```

`session.js` 写成：

```js
import { exchangeWebviewTicket } from '@/api/webview.js';
import { useAppStore } from '@/store/modules/app';

export async function acceptWebviewTicket(ticket, path) {
  if (!ticket) {
    return !!useAppStore().token;
  }
  const res = await exchangeWebviewTicket(ticket, path);
  useAppStore().LOGIN({
    token: res.data.token,
    time: res.data.expires_time,
  });
  // #ifdef H5
  if (window.history && window.location.search.indexOf('ticket=') !== -1) {
    const current = new URL(window.location.href);
    current.searchParams.delete('ticket');
    const search = current.searchParams.toString();
    window.history.replaceState({}, '', current.pathname + (search ? `?${search}` : '') + current.hash);
  }
  // #endif
  return true;
}
```

`exchangeWebviewTicket` 所在的 `@/api/webview.js` 由核心提供，兑换请求带 `noAuth: true`。业务接口不带 `noAuth`，路径写成 `v2/example/profile`，不要自己加 `/api/`。

请求失败时展示接口返回的 `msg`。未安装时用户看到的是「插件 [示例插件] 未安装或未启用，请先安装/启用后再访问」，不是「系统错误」。

页内跳转：

```js
uni.navigateTo({ url: routes.detail });
```

主题色用 `applyTheme()` 拉 `theme_info/theme`，样式写 `var(--view-theme)`。webview 读不到小程序本地缓存里的主题色，不要假设 `viewColor` 已经存在。

## 8. 装修里怎么被选到

后台 DIY「选择链接」读取 `diy/get_page_category`。弹窗左侧出现一级分类「插件页面」，点进插件名，右侧是 `seedPageLinks()` 写入的名称。选中后组件里保存的就是壳页面地址。

商家从首页点进去时，客户端打开壳页面，壳页面再打开对应插件页。不需要商家理解 `pages-modules`。

## 9. 发布和小程序入口

第一次使用前，小程序包里必须已经有 `pages/annex/plugin_web_view/index`，H5 也要发布到小程序业务域名。这是一次性的。

之后新增插件：

1. 安装并启用后端插件
2. 只发布本插件自有 H5 资源，验证 `/pages-modules/<目录>/...` 在已配置的业务域名可访问，检查不会覆盖整站入口或其他插件资源。
3. 不用重新提交小程序

开发者工具里直接看壳页面时，启动页填：

```text
pages/annex/plugin_web_view/index
```

启动参数：

```text
path=%2Fpages-modules%2Fexample%2Findex
```

不带前导 `/` 的是启动页，`path` 的值要编码。必须先处于登录态。

H5 本地确认时打开：

```text
http://localhost:5173/pages/annex/plugin_web_view/index?path=%2Fpages-modules%2Fexample%2Findex
```

以上地址用于 uni-app 分包开发，端口以终端输出为准。接口地址要指向已经装了这个插件的后端。纯 HTML 页按第 2.1 节在实际提供插件静态文件的站点验证。

## 10. 验收

按[交付验收 01–17](../../../rules/插件开发规范.md#九插件交付验收清单)记录结果。以下是 WebView 专项测试，示例中的详情页、主题色和相应链接按插件实际提供的能力核对。

1. 未登录调用 `POST /api/webview/ticket` 得到「请登录」。
2. `path` 写成站外地址、商城原页面，或自己带 `ticket`，签发失败。
3. 已登录签发的票据是 32 位；用别的路径兑换后，原票据不能再用；正确路径只能兑换一次。
4. 兑换得到的 token 能访问本插件需要登录的接口；不带 token 访问得到「请登录」。
5. 停用插件后再访问该接口，返回「插件 [名称] 未安装或未启用」；重新启用后恢复。
6. 装修分类树是「插件页面 / 插件名」，下面能看到首页和详情；「营销链接」下没有这个插件。
7. 卸载后这两条链接和空的插件分类消失；再安装写回去；连续安装第二次不重复插入。
8. 浏览器打开壳链接：未登录进入登录页，登录后回到壳页面；已登录能看到插件内容。地址栏里的 `ticket` 被去掉。
9. 插件页点进详情，仍然是同一用户。标题颜色来自主题色。
10. 不带票据、也没有登录态时，纯 HTML 直达页显示「前往商城登录」。仅供壳打开的 uni-app 分包示例提示「请从插件入口打开」。
11. 壳链接的 `path` 不是插件页时，页面提示「插件页面路径不正确」，不会去打开那个地址。
