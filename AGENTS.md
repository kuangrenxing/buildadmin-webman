# AGENTS.md

本文件为 AGENTS 在当前代码库中工作时提供指导。

## 技术栈

后端：PHP8.2 + Webman（Workerman 常驻内存）+ MySQL + Redis
前端：Vue3 + Element Plus + TypeScript + Vite + Pinia + Axios

## 回答偏好

- 回复使用中文
- 遇到有多种实现方案时，列出选项让我选择，而不是直接选一种

## 关键约定

- **源代码文件**：统一采用 UTF-8（无 BOM）编码；换行符统一使用 LF（\n）；文件末尾保留一个空行，行尾禁止空白空格
- **优先使用 Webman 原生组件与规则**：多应用、env、中间件、异常、事件、限流、Cache、Translation、ThinkORM 均使用 Webman 官方组件实现，禁止照搬 ThinkPHP 运行时写法或自建兼容层（`extend/think` 已删除，不得恢复）
- **常驻内存约束**：禁止在静态属性、单例、容器或控制器属性中保存请求态数据（Request、语言集合、当前用户、临时配置、计数器）；请求级状态统一存放 `support\Context`，随请求结束销毁。静态属性仅可保存进程级只读配置（如已加载语言包文件去重表）。SSE / Timer 延迟回调必须重新绑定当前请求上下文并销毁 Context
- **数据库时间字段**：统一 `DATETIME`，`create_time DEFAULT CURRENT_TIMESTAMP`、`update_time DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP`，由数据库维护时间；ORM 关闭自动写入时间戳（`autoWriteTimestamp => false`），条件查询使用 `Y-m-d H:i:s` 字符串而非 Unix 时间戳
- **模型写法**：所有模型继承 `app\common\model\BaseModel`，公共参数通过 `getBaseOptions()` 定义，子类仅通过 `getOptions()` 覆写 `name` / `append` / `type` 等差异项
- **重写继承的后台 CRUD 方法**：将 `app/admin/library/traits/Backend.php` 中的方法复制到目标控制器后进行改写，不要直接编辑 trait。

## 常用命令

### 后端（PHP，在仓库根目录执行）

- 安装依赖：`composer install`
- 开发服务器：`php start.php start` -> 启动 `http://127.0.0.1:8787`（前端开发环境请求该地址）。常驻内存模式，修改 PHP 代码后需 `php start.php restart` 生效；其他命令：`php start.php stop` / `php start.php status` / `php start.php start -d`（守护模式）。监听地址与进程数由 `config/process.php` 与 `.env` 中的 `WEBMAN_LISTEN` / `WEBMAN_COUNT` / `WEBMAN_MAX_REQUESTS` 控制
- 数据库迁移（通过独立 Phinx 入口 `bin/migrate.php`）：`php bin/migrate.php` 应用全部待执行迁移；`php bin/migrate.php status` 查看状态；`php bin/migrate.php rollback` 回滚最近一批；`php bin/migrate.php target <version>` 迁移到指定版本。迁移记录表为 `ba_migrations`（与 `config/think-orm.php` 的 `migration_table` 一致）

### 前端（在 web/目录执行，pnpm 为当前包管理器，不固定，根据 web/pnpm-lock.yaml、web/package-lock.json 识别）

- 安装依赖：`pnpm install`
- 开发服务：`pnpm dev` -> 执行 `esno ./src/utils/dev.ts`，该脚本会启动 `vite --force`。开发服务器端口为 `1818`（见 `web/.env`）。
- 构建：`pnpm build` -> `vite build`，构建产物输出到 `web/dist`；构建产物需要手动移动到 `public/` 以供生产环境使用。
- 代码检查：`pnpm lint` / `pnpm lint-fix`（ESLint flat config）。格式化：`pnpm format`（Prettier）。类型检查：`pnpm typecheck`（`vue-tsc --noEmit`）。

## 后端架构

### Webman 原生多应用模式

- 采用 Webman 官方多应用默认路由（不使用 `topthink/think-multi-app`，也不存在 `app/Dispatch.php`）。应用包括：`admin`（后台管理）、`api`（会员端 API + 安装器）、`common`（共享基类，不可通过 Web 访问）。
- `config/app.php` 设置 `controller_suffix => ''`、`controller_reuse => false`、`request_class => support\Request::class`；`config/route.php` 仅定义前端页面路由（`/`、`/index.html`、`/install`）与 `Route::fallback`，不逐个登记业务路由。
- `/admin/{控制器}/{方法}` 与 `/api/{控制器}/{方法}` 由 Webman 原生默认路由解析，支持多级控制器目录：`/admin/auth/AdminLog/index` -> `app\admin\controller\auth\AdminLog::index`。
- 前端请求 URL 与 CRUD 生成器统一使用斜杠小驼峰路径，如 `/admin/auth/adminLog/index`，与 `ba_admin_rule.name`、`app/admin/lang/{lang}/auth/adminLog.php` 命名保持一致；Webman 原生 `App::getController()` 对路径段大小写不敏感，可正确命中 `app\admin\controller\auth\AdminLog::index`。
- 旧版 BuildAdmin 点号写法（`auth.AdminLog`）与自定义后台入口（`admin_xxxx.php`）仍在 `support\Request::path()` 中归一化为 Webman 多应用路径，仅作向下兼容保留；原始 URI 仍保留在 `uri()` 中供访问日志使用。
- `config/exception.php` 注册全局异常处理器 `app\exception\Handler`，继承 `support\exception\Handler`，将 `HttpResponseException` 及业务异常统一渲染为 BuildAdmin JSON 格式 `{code, msg, time, data}`。
- 启动引导由 `config/bootstrap.php` 加载 `Webman\ThinkOrm\ThinkOrm` 与 `app\ThinkBootstrap`（注册模块服务、通过 `Webman\Event\Event::emit('AppInit', null)` 触发初始化）；进程监听与 worker 配置见 `config/process.php`、`app/process/Http.php`。

### 环境变量与官方组件

- `.env` 采用 Webman 官方 `vlucas/phpdotenv` 扁平格式（`APP_DEBUG`、`APP_DEFAULT_TIMEZONE`、`LANG_DEFAULT_LANG`、`DATABASE_*`、`CACHE_DRIVER`、`REDIS_*`），由原生组件加载，不再自建 `env()` 助手。
- 常用原生组件对照：
  - 数据库：`webman/think-orm`（ThinkORM v4）+ `config/think-orm.php`（含连接池、`migration_table`）
  - 缓存：`support\Cache`（`webman/cache`）+ `config/cache.php`，不使用 `think\facade\Cache`；常驻内存下优先 `file` / `redis`，避免无淘汰机制的 `array` 驱动
  - 事件：`Webman\Event\Event`（`webman/event`）+ `config/event.php`，替代 `app/admin/event.php` 的 `listen` 定义
  - 限流：`Webman\Limiter\Limiter`（`webman/limiter`）+ `config/throttle.php` + `config/plugin/webman/limiter/app.php`（Redis 驱动、IP 白名单）
  - 多语言：`support\Translation`（`symfony/translation`）+ `config/translation.php`，`app\common\Lang` 将请求级语言集合存入 `support\Context`，`ba:<locale>` domain 隔离语言包
  - 异常：`config/exception.php` + `app\exception\Handler`
  - 配置：`config()` 全局助手 / `Webman\Config`，不使用 `think\facade\Config`

### 控制器继承链

- `app/BaseController.php` - Webman 兼容基类。构造时从 `request()` 获取当前 `support\Request`，写入 `controllerPath`（将 `.` 替换为 `/`，如 `auth.Admin` -> `auth/Admin`），再调用 `initialize()`；不接收应用单例，不缓存请求对象。
- `app/common/controller/Api.php` - 继承 `BaseController`。通过 `success()` / `error()` / `result()` 抛出 `HttpResponseException`，由 `app\exception\Handler` 输出 JSON（统一结构 `{code, msg, time, data}`；`code == 1` 表示成功）。`initialize()` 检查数据库连接、执行 `ip_check()` 与时区设定，并加载控制器语言包。
- `app/common/controller/Backend.php`（继承 `Api`）- 所有后台控制器的基类。初始化后台鉴权（`app\admin\library\Auth`），读取 `batoken` 请求头，并通过 `$noNeedLogin` / `$noNeedPermission` 数组强制登录与 RBAC 校验。权限校验的键为 `controllerPath/action`。它 `use` 了 `Backend` trait（`app/admin/library/traits/Backend.php`），该 trait 提供了默认的 `index / add / edit / del / sortable / select` 方法，完全由 `$this->model` 及一组可配置属性驱动（`$preExcludeFields`、`$quickSearchField`、`$dataLimit`、`$dataLimitField`、`$defaultSortField`、`$orderGuarantee`、`$indexField`、`$withJoinTable`、`$modelValidate`、`$modelSceneValidate`）。
- `app/common/controller/Frontend.php`（继承 `Api`）- 会员端控制器基类；使用 `app\common\library\Auth` 与 `ba-user-token` 请求头。

一个典型的后台控制器（如 `app/admin/controller/auth/Admin.php`）只需在 `initialize()` 中设置 `$model`，并重写需要自定义逻辑的 CRUD 方法，其余均继承自基类。`Backend::queryBuilder()` 会将前端的 `search` / `quickSearch` / `order` / `limit` / `initKey` 参数转换为 ThinkORM 的 `where` / `order` / `paginate`；`getDataLimitAdminIds()` 负责数据权限范围过滤（`personal` / `allAuth` / `allAuthAndOthers` / `parent` / 分组 id）。

### 模型与数据库

- 模型位于 `app/admin/model/` 与 `app/common/model/`；验证器通过将类名中的 `\model\` 替换为 `\validate\` 自动发现，继承 `think\Validate`（来自 `topthink/think-validate` 官方组件）。
- 公共模型选项定义在 `app\common\model\BaseModel::getBaseOptions()`，`getBaseOptions()` 与子类 `getOptions()` 合并（子类同名键覆盖基类）：

```php
abstract class BaseModel extends Model
{
    protected function getBaseOptions(): array
    {
        return [
            'autoWriteTimestamp' => false,
            'createTime'         => 'create_time',
            'updateTime'         => 'update_time',
            'dateFormat'         => 'Y-m-d H:i:s',
        ];
    }
}

class Attachment extends BaseModel
{
    protected function getOptions(): array
    {
        return [
            'name'   => 'attachment',
            'append' => ['suffix', 'full_url'],
        ];
    }
}
```

- 时间字段统一 `DATETIME`，由数据库默认值与 `ON UPDATE CURRENT_TIMESTAMP` 维护；迁移文件位于 `database/migrations/`（一个 `install` 迁移 + 各版本迁移 + `datetime_columns` + `add_indexes`），通过 `php bin/migrate.php` 执行。

### 中间件链

- 全局（`config/middleware.php` 的 `''`）：`Throttle`（`app\middleware\Throttle`，基于 `webman/limiter` 与 `config/throttle.php`）。
- Admin 应用（`config/middleware.php` 的 `'admin'`）：`AllowCrossDomain` -> `AdminLog` -> `LoadLangPack`。
- API 应用（`config/middleware.php` 的 `'api'`）：`AllowCrossDomain` -> `LoadLangPack`。
- 所有中间件实现 `Webman\MiddlewareInterface`，不要使用 ThinkPHP 中间件写法。
- `AllowCrossDomain`（`app/common/middleware/AllowCrossDomain.php`）：根据 `buildadmin.cors_request_domain` 配置动态设置 `Access-Control-Allow-Origin`。
- `AdminLog`（`app/common/middleware/AdminLog.php`）：当 `auto_write_admin_log` 开启时，自动记录所有 POST/DELETE 请求到 `AdminLogModel`。
- `LoadLangPack`（`app/middleware/LoadLangPack.php`）：解析 `think-lang` 请求头或 `lang` 参数，重置并保存当前请求的语言集合到 `support\Context`，加载应用语言包。
- 添加应用时建议首先添加 `AllowCrossDomain` 中间件，否则前端请求将报跨域。

### CRUD 代码

- 系统有可视化CRUD功能，它是 `app/admin/library/crud/Helper.php` 和 `app/admin/controller/crud/Crud.php` 根据后台 UI 中的图形化拖拽设计器提供的数据，生成：控制器 + 模型 + 验证器 + 视图 + 语言包文件，创建数据表，并写入 `ba_admin_rule` 菜单/权限节点。详细说明见 `docs/CRUD生成逻辑说明.md`。
- 样板代码文件位于 `app/admin/library/stubs/` 与 `app/admin/library/crud/stubs/`。生成的控制器继承 `Backend`，由 Webman 原生多应用默认路由直接访问，无需在 `config/route.php` 登记；生成完毕后会通过 WEB 终端自动对前端代码执行 prettier。
- CRUD 生成器生成的内容包括（`path/name` 是前端自定义的生成路径）：写入到 `ba_admin_rule` 表的菜单/权限节点、`app/admin/controller/path/name.php`（控制器）、`app/admin/model/path/name.php`（模型，还可以生成到 `app/common/model` 目录，统一继承 `BaseModel` 并使用 `getOptions()`）、`app/admin/validate/path/name.php`（验证器）、`web/src/lang/backend/{lang}/path/name.ts`（前端语言包，默认有 en 和 zh-cn 两种语言支持）、`web/src/views/backend/path/name/index.vue`（路由入口文件、CRUD表格组件）、`web/src/views/backend/path/name/popupForm.vue`（表格表单组件）。
- 设计器新建的 `create_time` / `update_time` 字段生成 `DATETIME` 与 `CURRENT_TIMESTAMP`；数据库连接列表读取 `config('think-orm.connections')`。

### 其他要点

- 辅助函数位于 `app/common.php`、`app/functions.php`、`app/compat.php`（由 `config/autoload.php` 的 `files` 加载）：`__()`（多语言）、`get_sys_config()`、`full_url()`、`get_auth_token()`、`filter()` / `clean_xss()`、`hash_password()` / `verify_password()`、`action_in_arr()`、`get_route_remark()`。
- 核心库类集位于 `extend/ba/`（通过 Composer PSR-4 `"ba\\": "./extend/ba/"` 自动加载）：`Auth`、`Captcha`、`ClickCaptcha`、`Filesystem`、`TableManager`、`Terminal`、`Tree`、`Version`、`Random`、`Depends`。
- 请求与响应扩展类位于 `support/`：`Request`（继承 `Webman\Http\Request`，提供 `param()` / `get()` / `post()` / `controllerPath` 等兼容语义与路径归一化）、`Response`、`UploadedFile`。
- 迁移文件位于 `database/migrations/`（一个 `install` 迁移 + 各版本迁移）。
- 配置文件全部位于 `config/` 目录，插件配置位于 `config/plugin/`（如 `config/plugin/webman/limiter/app.php`）。

## 前端核心架构

### 路径别名与入口

- `/@/` → `src/`（tsconfig `paths` 与 vite `resolve.alias` 一致）。
- 入口 `src/main.ts`：注册 pinia（带 `pinia-plugin-persistedstate`）、router、element-plus、i18n、全局 icon。
- 路由用 `hash` 模式（`createWebHashHistory`）。静态路由位于 `src/router/static.ts`（自动加载 `./static/*.ts` 以获取 `adminBase` 与 `memberCenterBase` 基础路由）。菜单路由从后端拉取，并由 `src/utils/router.ts`（`addRouteAll` / `addRouteItem`）在运行时注册，通过 `import.meta.glob('/src/views/{backend,frontend}/**/*.vue')` 匹配组件。权限节点被组装进 `authNode` Map，供 `auth()` 公共函数使用。

### 状态管理

Pinia stores 全部位于 `src/stores/`，通过 `pinia-plugin-persistedstate` 持久化：
- `adminInfo` — 管理员 token 与基本信息。
- `userInfo` — 会员 token 与基本信息。
- `siteConfig` — 站点全局配置（站点名、CDN、上传配置、备案号等），从后端加载。
- `config` — 布局/主题/语言配置。包含完整的布局参数（多种布局模式、菜单颜色/宽度、暗黑模式、顶栏配置等），通过 `getColorVal()` 根据 `isDark` 返回配色数组中的对应值。
- `navTabs` — 后台标签页管理。维护 `tabsView`（已打开的标签）、`tabsViewRoutes`（菜单路由树）、`childrenMenus`（次级菜单）、`authNode`（权限节点 Map）。
- `memberCenter` — 会员中心的路由和权限节点。
- `terminal` — WEB 终端相关状态。

### HTTP

- `src/utils/axios.ts` 是自定义的 axios 封装。它会自动注入 `batoken`（后台）/ `ba-user-token`（会员）请求头，在收到 **`code === 409`** 时调用 `refreshToken` 并将进行中的请求排队重放，并根据 `code === 302`（重定向）/ `code === 303`（需登录 -> 清除 token 并跳转登录页）进行路由。重复请求会被自动取消。`VITE_AXIOS_BASE_URL` 为后端地址（开发环境 `http://127.0.0.1:8787`，生产环境 `getCurrentDomain`）。当后台入口路径非默认时，axios 会将 `/admin/...` 重写为 `{path}.php/...`，Webman 侧由 `support\Request::path()` 归一化回 `admin` 应用。业务接口统一使用斜杠小驼峰（如 `/admin/auth/adminLog/index`），不再使用点号写法。
- 新增 `API` 请求函数放 `src/api/`，参考 `src\api\common.ts`。

### 表格

`src\components\table` 基于 Element Plus `el-table` 封装，需与 `src\utils\baTable.ts` 配合使用。

- **`baTable.ts`**：表格管家类，它是表格数据管理器，其中封装好了一个表格应有的 属性 和 方法，预设了 查看前、查看后、编辑前 等钩子，在需要表格的组件中实例化后，`provide` 给子组件
- **`index.vue`**：表格主体，遍历 `baTable.table.column` 渲染列，支持 `slot` 自定义渲染
- **`header/index.vue`**：表头工具栏，支持刷新、编辑、删除、公共搜索、快速搜索、列显示等按钮
- **`comSearch/index.vue`**：公共搜索组件，支持多字段组合条件搜索
- **`types\table.d.ts`**：表格类型定义（表格列可用属性定义、各种操作前后钩子、公共搜索可用操作符号、表格表单数据等）
- **`fieldRender/`**：单元格渲染器，一个文件等于一个渲染器，使用列配置的 `render` 属性指定渲染器（`buttons,color,customRender,customTemplate,datetime,icon,image,images,switch,tag,tags,url,slot`）

`baTable` 列配置（`column` 数组）关键属性：

| 属性                    | 说明                                     |
|-----------------------|----------------------------------------|
| `prop`                | 字段名，支持 `.` 嵌套（如 `user.nickname`        |
| `label`               | 列标题                                    |
| `render`              | 渲染器类型（`image`、`tag`、`switch`、`slot` 等） |
| `operator`            | 搜索操作符（`eq`、`LIKE`、`RANGE`、`IN` 等）      |
| `formatter`           | 自定义格式化函数                               |
| `showOverflowTooltip` | 超出显示 `tooltip`                         |

### 输入组件

我们封装了 `src\components\baInput\index.vue` 输入组件和 `src\components\formItem\index.vue` 表单项组件，都可以通过传递 `type` 属性渲染对应的输入框，如：`<FormItem label="array" type="array" v-model="state.array" />`，支持的所有 type 可以查阅：`src\components\baInput\index.ts` 中的 `inputTypes`

### 国际化（vue-i18n）

语言包位于 `src/lang/`——`globs-{locale}.ts`（全局根层）、`common/{locale}/`（公共语言包，总是加载）、`backend/{locale}/`（后台语言包，仅后台加） + `backend/{locale}.ts`、`frontend/{locale}/`（前台语言包，仅前台加载） + `frontend/{locale}.ts`。关键流程：

1. **初始化**（`lang/index.ts` 的 `loadLang()`）：加载 Element Plus 语言包 + 全局 `globs-{locale}.ts` + 所有 `common/{locale}/` 下的语言包文件（eager import），合并后创建 i18n 实例。同时将 `backend/{locale}/**` 和 `frontend/{locale}/**` 的 glob 句柄存入 `window.loadLangHandle`，供后续按需加载。
2. **按需加载**（`router/index.ts` 的 `beforeEach`）：每次路由切换时，根据 `langAutoLoadMap`（`src/lang/autoload.ts`）的静态映射 + 路由 path 推导的命名空间，调用 `loadAndMergeMessages()` 异步加载对应语言包文件并合并到 i18n 实例。

### 样式

`src/styles/` 使用 SCSS 管理样式，入口 `index.scss`。

- **`var.scss`**：CSS 变量定义（`--ba*` 前缀）
- **`element.scss`**：Element Plus 组件样式覆盖
- **`dark.scss`**：暗黑模式样式
- **`loading.scss`**：全局加载样式
- **`app.scss`**：应用基础样式

总是优先使用 element plus 的 `--el` 开头和框架自定义的 `--ba` 开头的 CSS 变量。

### 前端鉴权

`utils/common.ts` 中的 `auth()` 函数根据当前路由 path 在 `authNode` Map 中查找权限节点；也可以提供路由的 name 对象进行鉴权。

### 工具

`src/utils/` 存放通用工具函数。

- **`axios.ts`**：axios 封装
- **`common.ts`**：通用工具（`fullURL` 资源地址拼接、`auth` 鉴权等）
- **`router.ts`**：路由工具（`handleAdminRoute` 动态路由注册、`openMenu` 菜单打开、菜单处理、权限节点组装）
- **`layout.ts`**：布局工具（`mainHeight` 计算内容区高度、`setNavTabsWidth` 设置导航标签宽度）
- **`storage.ts`**：本地存储封装（`localStorage` 和 `sessionStorage`）
- **`validate.ts`**：表单验证规则
- **`random.ts`**：随机数生成
- **`horizontalScroll.ts`**：横向滚动辅助
