<?php

namespace Webkul\DataTransfer\Helpers\Importers\Customer;

use Webkul\Customer\Repositories\CustomerRepository;

class Storage
{
    /**
     * Customer ids keyed by email.
     */
    protected array $items = [];

    /**
     * Customer ids keyed by the phone they use.
     */
    protected array $phones = [];

    /**
     * Columns selected for each customer.
     */
    protected array $selectColumns = [
        'id',
        'email',
        'phone',
        'channel_id',
    ];

    /**
     * Create a new helper instance.
     */
    public function __construct(protected CustomerRepository $customerRepository) {}

    /**
     * Empty the storage and load every customer.
     */
    public function init(): void
    {
        $this->items = [];

        $this->phones = [];

        $this->load();
    }

    /**
     * Load the customer ids by email and by phone. An email can be registered on several channels, so the customer
     * of the current channel is kept over the others, while every phone is kept, as a phone is unique to one customer.
     */
    public function load(array $emails = []): void
    {
        if ($emails === []) {
            $customers = $this->customerRepository->all($this->selectColumns);
        } else {
            $customers = $this->customerRepository->findWhereIn('email', $emails, $this->selectColumns);
        }

        $currentChannelId = core()->getCurrentChannel()->id;

        foreach ($customers as $customer) {
            if ($customer->phone) {
                $this->phones[$customer->phone] = $customer->id;
            }

            if (
                $this->has($customer->email)
                && $customer->channel_id != $currentChannelId
            ) {
                continue;
            }

            $this->set($customer->email, $customer->id);
        }
    }

    /**
     * Store the customer id of an email.
     */
    public function set(string $email, int $id): self
    {
        $this->items[$email] = $id;

        return $this;
    }

    /**
     * Check whether the email has a customer id.
     */
    public function has(string $email): bool
    {
        return isset($this->items[$email]);
    }

    /**
     * Get the customer id of an email.
     */
    public function get(string $email): ?int
    {
        if (! $this->has($email)) {
            return null;
        }

        return $this->items[$email];
    }

    /**
     * Get the id of the customer using the given phone.
     */
    public function getPhoneOwner(string $phone): ?int
    {
        return $this->phones[$phone] ?? null;
    }

    /**
     * Check whether the storage holds no customers.
     */
    public function isEmpty(): int
    {
        return $this->items === [];
    }
}
