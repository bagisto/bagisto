<?php

namespace Webkul\Shop\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Webkul\Core\Repositories\SubscribersListRepository;
use Webkul\Customer\Repositories\CustomerRepository;

class SubscriptionController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected SubscribersListRepository $subscriptionRepository,
        protected CustomerRepository $customerRepository
    ) {}

    /**
     * Subscribes email to the email subscription list.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $this->validate(request(), [
            'email' => ['required', 'max:255', 'email'],
        ]);

        $email = request()->input('email');

        Event::dispatch('customer.subscription.before');

        if ($this->isAlreadySubscribed($email)) {
            session()->flash('error', trans('shop::app.subscription.already'));

            return redirect()->back();
        }

        $subscription = $this->upsertSubscription($email);

        $this->syncCustomerNewsletterFlag();

        Event::dispatch('customer.subscription.after', $subscription);

        session()->flash('success', trans('shop::app.subscription.subscribe-success'));

        return redirect()->back();
    }

    /**
     * Unsubscribe the email the token belongs to, saying so when the link no longer names a subscription.
     *
     * @param  string  $token
     * @return Response
     */
    public function destroy($token)
    {
        if ($this->customerRepository->unsubscribeFromNewsletter($token)) {
            session()->flash('success', trans('shop::app.subscription.unsubscribe-success'));
        } else {
            session()->flash('warning', trans('shop::app.subscription.unsubscribe-link-invalid'));
        }

        return redirect()->route('shop.home.index');
    }

    /**
     * Check if the given email is already subscribed to the newsletter. This method checks the subscription repository
     * for an existing record with the given email and subscription status.
     */
    private function isAlreadySubscribed(string $email): bool
    {
        return (bool) $this->subscriptionRepository->findOneWhere([
            'email' => $email,
            'is_subscribed' => 1,
        ]);
    }

    /**
     * Upsert the subscription record for the given email. If a record already exists for the email, it will be updated
     * with the new subscription details. Otherwise, a new record will be created.
     */
    private function upsertSubscription(string $email): mixed
    {
        $customer = auth()->user();

        $payload = [
            'is_subscribed' => true,
            'token' => Str::random(64),
            'customer_id' => $customer?->id,
        ];

        $existing = $this->subscriptionRepository->findOneByField('email', $email);

        if ($existing) {
            $claimsCustomer = ! $existing->customer_id
                && $customer?->email === $email;

            $existing->update(array_merge(
                ['is_subscribed' => 1],
                $existing->token ? [] : ['token' => $payload['token']],
                $claimsCustomer ? ['customer_id' => $customer->id] : [],
            ));

            return $existing;
        }

        return $this->subscriptionRepository->insertOrFirst(array_merge($payload, [
            'email' => $email,
            'channel_id' => core()->getCurrentChannel()->id,
        ]));
    }

    /**
     * Sync the newsletter subscription flag for the customer if they are logged in and subscribing to the newsletter.
     */
    private function syncCustomerNewsletterFlag(): void
    {
        $customer = auth()->user();

        if (! $customer) {
            return;
        }

        $customer->update(['subscribed_to_news_letter' => 1]);
    }
}
