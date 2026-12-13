<?php

namespace App\Events;

use App\Models\Notification;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

// US48: push a notification created by the new-bid trigger to its recipient.
class NewBidNotification implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Notification $notification) {}

    // One private channel per recipient, authorized in routes/channels.php.
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('App.Models.User.'.$this->notification->id_user),
        ];
    }

    public function broadcastAs(): string
    {
        return 'notification.newBid';
    }

    public function broadcastWith(): array
    {
        $auction = $this->notification->relatedAuction();

        return [
            'id' => $this->notification->id,
            'message' => $this->notification->message,
            'type' => $this->notification->type,
            'label' => $this->notification->label(),
            'is_read' => $this->notification->is_read,
            'creation_date' => $this->notification->creation_date->toIso8601String(),
            'auction_url' => $auction?->isPublic() ? route('auctions.show', $auction) : null,
        ];
    }
}
