<?php

namespace Webkul\Core\Repositories;

use Illuminate\Support\Str;
use Webkul\Core\Contracts\SubscribersList;
use Webkul\Core\Eloquent\Repository;

class SubscribersListRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return SubscribersList::class;
    }

    /**
     * Delete the subscriber with the given id.
     *
     * @param  int  $id
     * @return int
     */
    public function destroy($id)
    {
        return $this->model->destroy($id);
    }

    /**
     * Insert the subscriber unless its email already has a row on the channel, returning the stored
     * row either way, so a request running at the same moment cannot add a second one.
     */
    public function insertOrFirst(array $attributes): SubscribersList
    {
        $this->getModel()->newQuery()->insertOrIgnore([
            ...$attributes,
            'created_at' => $now = now(),
            'updated_at' => $now,
        ]);

        return $this->getModel()->newQuery()
            ->where('email', $attributes['email'])
            ->where('channel_id', $attributes['channel_id'])
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * The token that unsubscribes the email, adding a subscriber row, for the given customer, where the email
     * is subscribed only through a customer account.
     */
    public function tokenFor(string $email, int $channelId, ?int $customerId = null): string
    {
        $subscriber = $this->findOneByField('email', $email)
            ?? $this->insertOrFirst([
                'email' => $email,
                'channel_id' => $channelId,
                'customer_id' => $customerId,
                'is_subscribed' => true,
                'token' => Str::random(64),
            ]);

        if (! $subscriber->token) {
            $subscriber = $this->update(['token' => Str::random(64)], $subscriber->id);
        }

        return $subscriber->token;
    }
}
