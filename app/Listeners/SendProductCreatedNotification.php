<?php

namespace App\Listeners;

use App\Events\ProductCreated;
use App\Notifications\ProductCreatedNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Sends an asynchronous notification whenever a new product is created.
 */
class SendProductCreatedNotification
{
    /**
     * Handle the event.
     */
    public function handle(ProductCreated $event): void
    {
        $recipient = (string) config('services.api.notification_email', '');

        if ($recipient === '') {
            return;
        }

        Notification::route('mail', $recipient)
            ->notify(new ProductCreatedNotification($event->product));
    }
}
