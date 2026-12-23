<?php

use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Contracts\Broadcasting\Broadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Webkul\Notification\Models\Notification;

beforeEach(function (): void {
    Broadcast::extend('failing', fn (): object => new class implements Broadcaster
    {
        public function auth($request): void {}

        public function validAuthenticationResponse($request, $result): void {}

        public function broadcast(array $channels, $event, array $payload = [])
        {
            throw new BroadcastException('The broadcaster is unreachable.');
        }
    });

    config([
        'broadcasting.default' => 'failing',
        'broadcasting.connections.failing' => ['driver' => 'failing'],
        'queue.default' => 'sync',
    ]);
});

// ============================================================================
// Unreachable Broadcaster
// ============================================================================

it('should still record the notification when the broadcaster is unreachable', function (): void {
    $order = $this->createOrder();

    Event::dispatch('checkout.order.save.after', $order);

    expect(Notification::query()->where('type', 'order.placed')->get()->contains(fn ($notification): bool => $notification->data['order_id'] === $order->id))->toBeTrue();
});

it('should not let an unreachable broadcaster fail what raised the notification', function (): void {
    notifier()->notify('order.placed', $this->createOrder());
})->throwsNoExceptions();

it('should log the reason a notification was not broadcast', function (): void {
    Log::shouldReceive('error')
        ->once()
        ->withArgs(fn ($message): bool => str_contains($message, 'The broadcaster is unreachable.'));

    notifier()->notify('order.placed', $this->createOrder());
});
