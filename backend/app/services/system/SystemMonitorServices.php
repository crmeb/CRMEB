<?php

namespace app\services\system;

use crmeb\services\CacheService;
use think\facade\Cache;
use think\facade\Db;

/** 通过只读系统文件、PHP 扩展和已有心跳采集当前节点指标，不启动外部进程。 */
class SystemMonitorServices
{
    /**
     * 快照只在本机缓存，Redis 不可用时仍可采集其他指标。
     * @return array
     */
    public function snapshot(): array
    {
        $key = 'system_monitor';
        $cached = $this->probe(fn() => Cache::store('file')->get($key));
        if ($cached) {
            return $cached;
        }

        $container = @is_file('/.dockerenv') || @is_file('/run/.containerenv')
            || preg_match('/docker|kubepods|containerd|lxc/', $this->read('/proc/1/cgroup'));
        $data = [
            'timestamp' => time(),
            'container' => $container,
            'cpu' => $this->probe(fn() => $this->cpu($container)),
            'memory' => $this->probe(fn() => $this->memory($container)),
            'disk' => $this->probe(fn() => $this->disk()),
            'network' => $this->probe(fn() => $this->network()),
            'redis' => $this->probe(fn() => $this->redis()),
            'mysql' => $this->probe(fn() => $this->mysql()),
            'php' => [
                'version' => PHP_VERSION,
                'os' => PHP_OS_FAMILY === 'Darwin' ? 'macOS' : PHP_OS_FAMILY,
                'memory_limit' => ini_get('memory_limit') ?: null,
                'upload_limit' => ini_get('upload_max_filesize') ?: null,
                'extensions' => array_values(array_filter(['redis', 'pdo_mysql', 'curl', 'openssl', 'gd', 'bcmath'], 'extension_loaded')),
            ],
            'queue_open' => $this->probe(fn() => sys_config('queue_open', null)),
            'heartbeat' => [
                'workerman' => $this->heartbeat('.workerman'),
                'timer' => $this->heartbeat('.timer'),
                'queue' => $this->queueHeartbeat(),
            ],
        ];
        $this->probe(fn() => Cache::store('file')->set($key, $data, 5));
        return $data;
    }

    // 各采集源独立降级，避免将连接异常、服务器路径和凭据返回给前端。
    private function probe(callable $read): mixed
    {
        try {
            return $read();
        } catch (\Throwable) {
            return null;
        }
    }

    private function read(string $file): string
    {
        // PHP 的目录限制可能连 is_readable 都会触发警告。
        return trim((string)$this->probe(fn() => @is_readable($file) ? @file_get_contents($file) : null));
    }

    private function cpu(bool $container): array
    {
        $stat = $this->read('/proc/stat');
        $cores = preg_match_all('/^cpu\d+\s/m', $stat) ?: null;
        $cpu = ['cores' => $cores, 'busy' => null, 'total' => null, 'load' => null];
        if ($container) {
            // cgroup v2 提供微秒计数，v1 的 cpuacct.usage 单位为纳秒。
            $base = '/sys/fs/cgroup/';
            $quota = $this->read($base . 'cpu.max');
            if ($quota !== '') {
                [$limit, $period] = explode(' ', $quota);
                $usage = preg_match('/^usage_usec (\d+)/m', $this->read($base . 'cpu.stat'), $m) ? (int)$m[1] : null;
            } else {
                $limit = $this->read($base . 'cpu/cpu.cfs_quota_us');
                $period = $this->read($base . 'cpu/cpu.cfs_period_us');
                $nanos = $this->read($base . 'cpuacct/cpuacct.usage');
                $usage = is_numeric($nanos) ? (int)($nanos / 1000) : null;
            }
            // 没有明确的容器配额时，不用宿主机的 CPU 使用率代替。
            $cpu['cores'] = (int)$limit > 0 && (int)$period > 0 ? $limit / $period : null;
            if ($cpu['cores'] && $usage !== null) {
                $cpu['busy'] = $usage;
                $cpu['total'] = (int)(microtime(true) * 1000000 * $cpu['cores']);
            }
            return $cpu;
        }

        $cpu['load'] = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: null) : null;
        // guest 已包含在 user / nice 中，仅汇总前八项；前端使用相邻快照的增量。
        if (preg_match('/^cpu\s+([\d ]+)$/m', $stat, $m)) {
            $ticks = array_map('intval', preg_split('/\s+/', trim($m[1])));
            if (count($ticks) >= 4) {
                $cpu['total'] = array_sum(array_slice($ticks, 0, 8));
                $cpu['busy'] = $cpu['total'] - $ticks[3] - ($ticks[4] ?? 0);
            }
        }
        return $cpu;
    }

    private function memory(bool $container): ?array
    {
        if ($container) {
            $base = '/sys/fs/cgroup/';
            $limit = $this->read($base . 'memory.max') ?: $this->read($base . 'memory/memory.limit_in_bytes');
            $used = $this->read($base . 'memory.current');
            if ($used === '') {
                $used = $this->read($base . 'memory/memory.usage_in_bytes');
            }
            // v2 的 max 与 v1 的极大整数都代表没有设置内存上限。
            $total = is_numeric($limit) && $limit > 0 && $limit < 2 ** 60 ? (int)$limit : null;
            return is_numeric($used) ? ['total' => $total, 'used' => (int)$used] : null;
        }

        $info = $this->read('/proc/meminfo');
        if (!preg_match('/^MemTotal:\s+(\d+)/m', $info, $total) || !preg_match('/^MemAvailable:\s+(\d+)/m', $info, $available)) {
            return null;
        }
        return ['total' => $total[1] * 1024, 'used' => ($total[1] - $available[1]) * 1024];
    }

    private function disk(): ?array
    {
        $total = @disk_total_space(root_path());
        $free = @disk_free_space(root_path());
        return $total && $free !== false ? ['total' => $total, 'used' => $total - $free] : null;
    }

    private function network(): ?array
    {
        $received = $sent = 0;
        $found = false;
        foreach (explode("\n", $this->read('/proc/net/dev')) as $line) {
            if (!preg_match('/^\s*([^:]+):\s*(.+)$/', $line, $m) || $m[1] === 'lo') {
                continue;
            }
            $fields = preg_split('/\s+/', trim($m[2]));
            if (isset($fields[8]) && is_numeric($fields[0]) && is_numeric($fields[8])) {
                $received += (int)$fields[0];
                $sent += (int)$fields[8];
                $found = true;
            }
        }
        return $found ? ['received' => $received, 'sent' => $sent] : null;
    }

    private function redis(): ?array
    {
        if (!class_exists(\Redis::class)) {
            return null;
        }
        $conf = config('cache.stores.redis');
        $redis = new \Redis();
        if (!$redis->connect($conf['host'], (int)$conf['port'], 1, null, 0, 1)) {
            return null;
        }
        try {
            if ($conf['password'] !== '' && !$redis->auth($conf['password'])) {
                return null;
            }
            if (!$redis->ping()) {
                return null;
            }
            // 部分托管服务允许 PING 但禁用 INFO，仍能确认连接。
            $stats = $this->probe(fn() => $redis->info()) ?: [];
            $hits = $stats['keyspace_hits'] ?? null;
            $misses = $stats['keyspace_misses'] ?? null;
            return [
                'used' => isset($stats['used_memory']) ? (int)$stats['used_memory'] : null,
                'total' => isset($stats['maxmemory']) ? (int)$stats['maxmemory'] : null,
                'clients' => $stats['connected_clients'] ?? null,
                'ops' => $stats['instantaneous_ops_per_sec'] ?? null,
                'hit_rate' => isset($hits, $misses) && $hits + $misses > 0 ? round(100 * $hits / ($hits + $misses), 1) : null,
            ];
        } finally {
            $redis->close();
        }
    }

    // 仅查询数据库运行元数据，不读取业务表。
    private function mysql(): array
    {
        $version = Db::query('SELECT VERSION() AS version')[0]['version'];
        $rows = $this->probe(fn() => Db::query("SHOW GLOBAL STATUS WHERE Variable_name IN ('Threads_connected','Slow_queries','Uptime')"));
        $stats = array_column($rows ?: [], 'Value', 'Variable_name');
        return [
            'version' => $version,
            'connections' => $stats['Threads_connected'] ?? null,
            'slow_queries' => $stats['Slow_queries'] ?? null,
            'uptime' => $stats['Uptime'] ?? null,
        ];
    }

    // 目录可访问但尚无心跳文件时返回 0，读取失败或时间戳无效时返回 null。
    private function heartbeat(string $name): ?int
    {
        $dir = root_path('runtime');
        $path = $dir . $name;
        if (!@file_exists($path)) {
            return @is_readable($dir) ? 0 : null;
        }
        $time = $this->read($path);
        return ctype_digit($time) && $time > 0 && $time <= time() ? (int)$time : null;
    }

    private function queueHeartbeat(): ?int
    {
        $probe = $this->probe(fn() => CacheService::get('queue_heartbeat_at', []));
        $beat = (int)($probe['beat'] ?? 0);
        $file = $this->heartbeat('.queue_heartbeat');
        if ($beat > 0 && $beat <= time()) {
            return max($beat, $file ?? 0);
        }
        // 仅当缓存与文件都能检查且均无记录时，才判断队列未启动。
        return $file === 0 && $probe !== [] ? null : $file;
    }
}
