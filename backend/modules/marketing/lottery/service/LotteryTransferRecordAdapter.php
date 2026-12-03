<?php
declare(strict_types=1);

namespace modules\marketing\lottery\service;

use ArrayAccess;
use modules\marketing\lottery\dao\LotteryRecordDao;
use modules\marketing\lottery\dao\LotteryTransferAttemptDao;

/**
 * 适配核心 PayTransferNotifyServices 的历史红包回调对象协议。
 */
class LotteryTransferRecordAdapter implements ArrayAccess
{
    public string $state;
    public string $fail_reason;

    public function __construct(
        protected array $record,
        protected LotteryRecordDao $recordDao,
        protected LotteryTransferAttemptDao $attemptDao,
        protected string $attemptOutBillNo
    ) {
        $this->state = (string)($record['transfer_state'] ?? '');
        $this->fail_reason = (string)($record['failure_reason'] ?? '');
    }

    public function save(): bool
    {
        $state = strtoupper($this->state);
        $success = $state === 'SUCCESS';
        if ((string)$this->record['transfer_no'] === $this->attemptOutBillNo) {
            $this->recordDao->update((int)$this->record['id'], [
                'delivery_status' => $success ? 2 : 3,
                'transfer_state' => $state,
                'failure_reason' => $this->fail_reason,
                'delivery_time' => $success ? time() : 0,
                'update_time' => time(),
            ]);
        }
        $this->attemptDao->getDb()->where('out_bill_no', $this->attemptOutBillNo)->update([
            'status' => $state ?: ($success ? 'SUCCESS' : 'FAILED'),
            'error_message' => $this->fail_reason,
            'update_time' => time(),
        ]);
        return true;
    }

    public function offsetExists(mixed $offset): bool { return $offset === 'state' || array_key_exists((string)$offset, $this->record); }
    public function offsetGet(mixed $offset): mixed { return $offset === 'state' ? $this->state : ($this->record[(string)$offset] ?? null); }
    public function offsetSet(mixed $offset, mixed $value): void { $this->record[(string)$offset] = $value; }
    public function offsetUnset(mixed $offset): void { unset($this->record[(string)$offset]); }
}
