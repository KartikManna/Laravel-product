<?php

namespace App\Notifications;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Queued email notification dispatched when a new product is created.
 */
class ProductCreatedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Product $product,
    ) {
        $this->afterCommit();
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $price = number_format((float) $this->product->price, 2);

        return (new MailMessage)
            ->subject("New Product Created: {$this->product->name}")
            ->greeting('New Catalog Product Added')
            ->line("Product: {$this->product->name} (#{$this->product->id})")
            ->line("Price: \${$price}")
            ->line("Status: {$this->product->status->label()}")
            ->line($this->product->description ?? 'No description provided.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'product_id' => $this->product->id,
            'name' => $this->product->name,
            'price' => (float) $this->product->price,
            'status' => $this->product->status->value,
        ];
    }
}
