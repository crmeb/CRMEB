<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use crmeb\exceptions\AdminException;
use modules\marketing\lottery\dao\LotteryTaskDao;

/**
 * 抽奖任务中心配置服务。
 */
class LotteryTaskServices
{
    public function __construct(protected LotteryTaskDao $dao)
    {
    }

    /**
     * 获取后台任务列表。
     * @param int $page
     * @param int $limit
     * @return array
     */
    public function list(int $page, int $limit): array
    {
        $query = $this->dao->getDb()->where('is_del', 0);
        $rows = $query->order('sort desc,id desc')->page($page, $limit)->select()->toArray();
        return [
            'list' => $rows,
            'count' => $this->dao->getDb()->where('is_del', 0)->count(),
        ];
    }

    /**
     * 获取单条任务。
     * @param int $id
     * @return array|null
     */
    public function get(int $id): ?array
    {
        $model = $this->dao->getOne(['id' => $id, 'is_del' => 0]);
        return $model ? $model->toArray() : null;
    }

    /**
     * 保存任务配置。
     * @param int $id
     * @param array $input
     * @return void
     */
    public function save(int $id, array $input): void
    {
        $title = trim((string)($input['title'] ?? ''));
        $linkUrl = trim((string)($input['link_url'] ?? ''));
        if ($title === '') {
            throw new AdminException('请输入任务名称');
        }
        if ($linkUrl === '') {
            throw new AdminException('请输入任务跳转页面');
        }
        if (!str_starts_with($linkUrl, '/') && !preg_match('#^https?://#i', $linkUrl)) {
            throw new AdminException('跳转页面须填写以 / 开头的页面路径或 http(s) 地址');
        }

        $data = [
            'title' => mb_substr($title, 0, 100),
            'description' => mb_substr(trim((string)($input['description'] ?? '')), 0, 180),
            'icon' => mb_substr(trim((string)($input['icon'] ?? '')) ?: '🎯', 0, 32),
            'button_text' => mb_substr(trim((string)($input['button_text'] ?? '')) ?: '去完成', 0, 30),
            'link_url' => mb_substr($linkUrl, 0, 500),
            'status' => (int)!empty($input['status']),
            'sort' => (int)($input['sort'] ?? 0),
            'update_time' => time(),
        ];
        if ($id > 0) {
            if (!$this->get($id)) {
                throw new AdminException('任务不存在');
            }
            $this->dao->update($id, $data);
            return;
        }
        $data['is_del'] = 0;
        $data['add_time'] = time();
        $this->dao->save($data);
    }

    /**
     * 更新任务启用状态。
     * @param int $id
     * @param int $status
     * @return void
     */
    public function status(int $id, int $status): void
    {
        if (!$this->get($id)) {
            throw new AdminException('任务不存在');
        }
        $this->dao->update($id, ['status' => $status ? 1 : 0, 'update_time' => time()]);
    }

    /**
     * 软删除任务。
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        if (!$this->get($id)) {
            throw new AdminException('任务不存在');
        }
        $this->dao->update($id, ['is_del' => 1, 'status' => 0, 'update_time' => time()]);
    }

    /**
     * 获取用户端可见任务。
     * @return array
     */
    public function publicList(): array
    {
        return $this->dao->getDb()
            ->where(['is_del' => 0, 'status' => 1])
            ->field('id,title,description,icon,button_text,link_url')
            ->order('sort desc,id desc')
            ->select()
            ->toArray();
    }
}
