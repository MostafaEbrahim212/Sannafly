<?php

namespace App\Notifications;

use App\Models\Order;
use App\Support\Money;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderStatusNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Order $order,
        public readonly bool $isNewOrder = false,
    ) {
        $this->afterCommit();
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->isNewOrder
            ? "Order Confirmed: {$this->order->order_number}"
            : "Order {$this->order->order_number} - Status Updated to ".ucfirst($this->order->status);

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$this->order->customer_name},");

        if ($this->isNewOrder) {
            $mail->line("Thank you for your order! Your order **{$this->order->order_number}** has been received.");
        } else {
            $mail->line("Your order **{$this->order->order_number}** status is now **".strtoupper($this->order->status).'**.');
        }

        $trackingUrl = url("/orders/confirmation/{$this->order->order_number}");
        if (config('saas.mode', false) && $this->order->tenant) {
            $host = $this->order->tenant->custom_domain
                ?: $this->order->tenant->subdomain.'.'.config('saas.platform_domain', 'localhost');
            $trackingUrl = "https://{$host}/orders/confirmation/{$this->order->order_number}";
        }

        $mail->line('Total: '.Money::toGateway((string) $this->order->grand_total)." {$this->order->currency}")
            ->line('Payment Status: '.ucfirst($this->order->payment_status))
            ->action('Track Your Order', $trackingUrl)
            ->line('Thank you for shopping with us!');

        return $mail;
    }
}
