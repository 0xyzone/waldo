<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OvertimeReportLockdownUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $reportId,
        public ?string $lockdownAtIso = null,
    ) {}

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel("overtime.report.{$this->reportId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'OvertimeReportLockdownUpdated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'report_id' => $this->reportId,
            'lockdown_at' => $this->lockdownAtIso,
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
