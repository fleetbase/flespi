<?php

namespace Fleetbase\Flespi\Notifications;

use Fleetbase\FleetOps\Models\VehicleDevice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;

/**
 * Class FlespiEventNotification
 *
 * @package Fleetbase\Flespi\Notifications
 *
 * Notification for when a flespi event is triggered.
 */
class FlespiEventNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public VehicleDevice $device;
    public string $event;
    public string $message;

    /**
     * The time the notification was sent.
     *
     * @var string|null
     */
    public ?string $sentAt;

    /**
     * The ID of the notification.
     *
     * @var string|null
     */
    public ?string $notificationId;

    /**
     * Create a new notification instance.
     *
     * @param string $message
     *
     * @return void
     */
    public function __construct(VehicleDevice $device, string $event, string $message)
    {
        $this->device = $device;
        $this->event = $event;
        $this->message = $message;
        $this->sentAt  = Carbon::now()->toDateTimeString();
        $this->notificationId = uniqid('notification_');
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array
     */
    public function via($notifiable)
    {
        return ['mail', 'database', 'broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     *
     * @return \Illuminate\Notifications\Messages\MailMessage
     */
    public function toMail($notifiable)
    {
        return (new MailMessage())
            ->subject($this->event)
            ->line($this->message);
    }

    /**
     * Get the broadcastable representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return \Illuminate\Notifications\Messages\BroadcastMessage
     */
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage($this->toArray($notifiable));
    }

    /**
     * Get the array representation of the notification.
     *
     * @param  mixed  $notifiable
     * @return array
     */
    public function toArray($notifiable)
    {
        return [
            'notification_id' => $this->notificationId,
            'subject' => $this->event,
            'message' => $this->message,
            'sent_at'  => $this->sentAt,
            'vehicle_device_uuid' => $this->device->uuid,
            'vehicle_uuid' => $this->device->vehicle_uuid,
            'device_id' => $this->device->device_id,
        ];
    }
}
