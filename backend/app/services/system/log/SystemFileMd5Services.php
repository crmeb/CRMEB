<?php
// +----------------------------------------------------------------------
// | CRMEB [ CRMEB赋能开发者，助力企业发展 ]
// +----------------------------------------------------------------------
// | Copyright (c) 2016~2026 https://www.crmeb.com All rights reserved.
// +----------------------------------------------------------------------
// | Licensed CRMEB并不是自由软件，未经许可不能去掉CRMEB相关版权
// +----------------------------------------------------------------------
// | Author: CRMEB Team <admin@crmeb.com>
// +----------------------------------------------------------------------

namespace app\services\system\log;

use crmeb\basic\BaseService;

/**
 * 文件 MD5 校验服务
 * 快照存放在 config/file_md5.php，升级前对比 app/、crmeb/ 下的 PHP 文件是否被修改
 */
class SystemFileMd5Services extends BaseService
{
    /**
     * 快照文件（相对项目根目录）
     */
    protected const MD5_FILE = 'config' . DIRECTORY_SEPARATOR . 'file_md5.php';

    /**
     * 获取快照文件绝对路径
     * @return string
     */
    protected function getMd5File(): string
    {
        return app()->getRootPath() . self::MD5_FILE;
    }

    /**
     * 读取 MD5 快照
     * @return array<string, string>
     */
    public function getMd5List(): array
    {
        $file = $this->getMd5File();
        if (!is_file($file)) {
            return [];
        }

        $list = include $file;
        return is_array($list) ? $list : [];
    }

    /**
     * 写入 MD5 快照
     * @param array $list [['filename' => 'app/xxx.php', 'md5' => '...'], ...]
     * @return bool
     */
    public function saveMd5List(array $list): bool
    {
        $data = [];
        foreach ($list as $item) {
            if (!is_array($item) || !isset($item['filename'], $item['md5'])) {
                continue;
            }
            $data[(string)$item['filename']] = (string)$item['md5'];
        }
        ksort($data);

        $file = $this->getMd5File();
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }

        $content = "<?php\n// 此文件由系统自动生成，用于升级前校验 app/、crmeb/ 下的 PHP 文件，请勿手工修改。\nreturn "
            . var_export($data, true) . ";\n";
        $result = file_put_contents($file, $content, LOCK_EX) !== false;
        if ($result && function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        return $result;
    }

    /**
     * 删除 MD5 快照
     * @return bool
     */
    public function clearMd5List(): bool
    {
        $file = $this->getMd5File();
        if (is_file($file) && function_exists('opcache_invalidate')) {
            @opcache_invalidate($file, true);
        }
        return !is_file($file) || @unlink($file);
    }

    /**
     * 扫描 app/、crmeb/ 下所有 PHP 文件并写入快照
     * @return bool
     */
    public function writeMd5(): bool
    {
        $rootPath = app()->getRootPath();
        $files = array_merge(
            $this->getDir($rootPath . 'app'),
            $this->getDir($rootPath . 'crmeb')
        );
        $files = array_filter($files, function ($path) {
            return pathinfo($path, PATHINFO_EXTENSION) === 'php';
        });
        $len = strlen($rootPath);
        $list = [];
        foreach ($files as $path) {
            $list[] = [
                'filename' => $this->relativePath($path, $len),
                'md5' => md5_file($path),
            ];
        }

        return $this->saveMd5List($list);
    }

    /**
     * 检查文件是否有改动
     * 快照缺失时返回空数组（首次升级不做拦截）
     * @return array
     */
    public function checkFile(): array
    {
        $list = $this->getMd5List();
        if (empty($list)) {
            return [];
        }

        $rootPath = app()->getRootPath();
        $files = array_merge(
            $this->getDir($rootPath . 'app'),
            $this->getDir($rootPath . 'crmeb')
        );
        $files = array_filter($files, function ($path) {
            return pathinfo($path, PATHINFO_EXTENSION) === 'php';
        });
        $len = strlen($rootPath);
        $currentList = [];
        foreach ($files as $path) {
            $currentList[$this->relativePath($path, $len)] = md5_file($path);
        }

        // 忽略升级控制器自身的改动；已删除的旧表类文件升级包不会删除，忽略其残留
        $ignoreFiles = [
            'app/adminapi/controller/UpgradeController.php',
            'app/dao/system/log/SystemFileMd5Dao.php',
            'app/model/system/log/SystemFileMd5.php',
        ];
        foreach ($ignoreFiles as $ignoreFile) {
            unset($currentList[$ignoreFile], $list[$ignoreFile]);
        }

        $newFiles = array_keys(array_diff_key($currentList, $list));
        $delFiles = array_keys(array_diff_key($list, $currentList));
        $changedFiles = array_keys(array_diff_assoc($currentList, $list));
        return array_values(array_unique(array_merge($newFiles, $delFiles, $changedFiles)));
    }

    /**
     * 相对项目根目录的路径，统一使用 /
     * @param string $path
     * @param int $rootLength
     * @return string
     */
    protected function relativePath(string $path, int $rootLength): string
    {
        return str_replace('\\', '/', substr($path, $rootLength));
    }

    /**
     * 递归读取目录下所有文件
     * @param string $dir
     * @return array
     */
    public function getDir(string $dir): array
    {
        $data = [];
        $this->searchDir($dir, $data);
        return $data;
    }

    /**
     * 递归扫描目录
     * @param string $path
     * @param array $data
     * @return void
     */
    public function searchDir(string $path, array &$data): void
    {
        if (is_dir($path) && !strpos($path, 'uploads')) {
            $files = scandir($path);
            foreach ($files as $file) {
                if ($file != '.' && $file != '..') {
                    $this->searchDir($path . '/' . $file, $data);
                }
            }
        }
        if (is_file($path)) {
            $data[] = $path;
        }
    }
}
