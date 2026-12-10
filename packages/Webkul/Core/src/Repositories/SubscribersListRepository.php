<?php

namespace Webkul\Core\Repositories;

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
}
