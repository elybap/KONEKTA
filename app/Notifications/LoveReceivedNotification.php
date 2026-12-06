<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

class LoveReceivedNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly User $sender,
        public readonly string $lovableType,  // 'profile' | 'resource'
        public readonly ?string $resourceTitle = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $isProfile = $this->lovableType === 'profile';

        $message = $isProfile
            ? "{$this->sender->name} sent you love!"
            : "{$this->sender->name} loved your resource: {$this->resourceTitle}.";

        return [
            'type'           => 'love_received',
            'message'        => $message,
            'sender_id'      => $this->sender->id,
            'sender_name'    => $this->sender->name,
            'sender_avatar'  => $this->sender->profile_picture,
            'lovable_type'   => $this->lovableType,
            'resource_title' => $this->resourceTitle,
            'link'           => route('profile.show', $this->sender),
            'sent_at'        => Carbon::now()->toISOString(),
        ];
    }
}
