<?php

namespace App\Notifications;

use App\Models\AcademicResource;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class SharedFileActivityNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly User $actor,
        public readonly AcademicResource $resource,
        public readonly string $action,  // 'viewed' | 'downloaded'
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $actionLabel = $this->action === 'downloaded' ? 'downloaded' : 'viewed';

        return [
            'type'            => 'shared_file_activity',
            'message'         => "{$this->actor->name} {$actionLabel} your shared file: {$this->resource->title}.",
            'actor_id'        => $this->actor->id,
            'actor_name'      => $this->actor->name,
            'actor_avatar'    => $this->actor->profile_picture,
            'resource_id'     => $this->resource->id,
            'resource_title'  => $this->resource->title,
            'action'          => $this->action,
            'link'            => route('resources.preview', $this->resource),
            'sent_at'         => Carbon::now()->toISOString(),
        ];
    }
}
