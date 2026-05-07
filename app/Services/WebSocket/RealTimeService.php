<?php

namespace App\Services\WebSocket;

use App\Models\CodeSubmission;
use Illuminate\Support\Facades\Redis;
use Pusher\Pusher;

class RealTimeService
{
    private $pusher;

    public function __construct()
    {
        $this->pusher = new Pusher(
            config('broadcasting.connections.pusher.key'),
            config('broadcasting.connections.pusher.secret'),
            config('broadcasting.connections.pusher.app_id'),
            [
                'cluster' => config('broadcasting.connections.pusher.options.cluster'),
                'useTLS' => true
            ]
        );
    }

    public function broadcastAnalysisUpdate(CodeSubmission $submission, string $status, array $data = [])
    {
        $channel = 'user.' . $submission->user_id;
        $event = 'analysis.update';

        $payload = array_merge([
            'submission_id' => $submission->id,
            'status' => $status,
            'project_id' => $submission->project_id,
            'timestamp' => now()->toISOString(),
        ], $data);

        $this->pusher->trigger($channel, $event, $payload);

        // Also store in Redis for backup
        Redis::publish('analysis-updates', json_encode($payload));
    }

    public function broadcastNotification(int $userId, string $type, string $message, array $data = [])
    {
        $channel = 'user.' . $userId;
        $event = 'notification';

        $payload = array_merge([
            'type' => $type,
            'message' => $message,
            'timestamp' => now()->toISOString(),
        ], $data);

        $this->pusher->trigger($channel, $event, $payload);
    }

    public function broadcastProjectActivity(int $userId, int $projectId, string $activity)
    {
        $this->broadcastNotification($userId, 'project_activity', $activity, [
            'project_id' => $projectId
        ]);
    }
}
