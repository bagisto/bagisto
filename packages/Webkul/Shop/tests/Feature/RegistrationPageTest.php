<?php

use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Webkul\Admin\Mail\Customer\RegistrationNotification as AdminRegistrationNotification;
use Webkul\Customer\Models\Customer;
use Webkul\Shop\Mail\Customer\EmailVerificationNotification;
use Webkul\Shop\Mail\Customer\RegistrationNotification as ShopRegistrationNotification;

use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\postJson;

// ============================================================================
// Registration Page
// ============================================================================

it('should return the customer registration page', function (): void {
    get(route('shop.customers.register.index'))
        ->assertOk()
        ->assertSeeText(trans('shop::app.customers.signup-form.page-title'));
});

// ============================================================================
// Register
// ============================================================================

it('should register a new customer', function (): void {
    $this->setConfig('customer.settings.email.verification', 0);

    post(route('shop.customers.register.store'), [
        'first_name' => fake()->firstName(),
        'last_name' => fake()->lastName(),
        'email' => fake()->safeEmail(),
        'password' => 'admin123',
        'password_confirmation' => 'admin123',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success'));
});

it('should register a customer and send verification email', function (): void {
    Mail::fake();

    $this->setConfig('customer.settings.email.verification', 1);

    post(route('shop.customers.register.store'), [
        'first_name' => fake()->firstName(),
        'last_name' => fake()->lastName(),
        'email' => fake()->safeEmail(),
        'password' => 'admin123',
        'password_confirmation' => 'admin123',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success-verify'));

    Mail::assertQueued(EmailVerificationNotification::class);
});

it('should register and send notification to customer and admin', function (): void {
    Mail::fake();

    $this->setConfig([
        'emails.general.notifications.emails.general.notifications.registration' => 1,
        'emails.general.notifications.emails.general.notifications.customer_registration_confirmation_mail_to_admin' => 1,
        'customer.settings.email.verification' => 0,
    ]);

    post(route('shop.customers.register.store'), [
        'first_name' => fake()->firstName(),
        'last_name' => fake()->lastName(),
        'email' => fake()->safeEmail(),
        'password' => 'admin123',
        'password_confirmation' => 'admin123',
    ])
        ->assertRedirectToRoute('shop.customer.session.index')
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.success'));

    Mail::assertQueued(AdminRegistrationNotification::class);

    Mail::assertQueued(ShopRegistrationNotification::class);
});

it('should fail validation when required fields are missing on register', function (): void {
    postJson(route('shop.customers.register.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('first_name')
        ->assertJsonValidationErrorFor('last_name')
        ->assertJsonValidationErrorFor('email')
        ->assertJsonValidationErrorFor('password');
});

it('should fail validation with invalid email on register', function (): void {
    postJson(route('shop.customers.register.store'), [
        'email' => 'invalid.email.com',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('email');
});

it('should fail validation when password is too short on register', function (): void {
    postJson(route('shop.customers.register.store'), [
        'password' => 'shop',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('password');
});

// ============================================================================
// Verification
// ============================================================================

it('should hand a newly verified customer the guest orders placed with their email', function (): void {
    $customer = Customer::factory()->create(['is_verified' => 0, 'token' => $token = Str::random(64)]);

    $order = $this->createGuestOrder(['customer_email' => $customer->email]);

    get(route('shop.customers.verify', $token))
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.verified'));

    expect($customer->refresh()->is_verified)->toBeTrue()
        ->and($customer->token)->toBeNull()
        ->and($order->refresh()->customer_id)->toBe($customer->id)
        ->and((bool) $order->is_guest)->toBeFalse();
});

it('should leave an order that already belongs to another customer with that customer on verification', function (): void {
    $customer = Customer::factory()->create(['is_verified' => 0, 'token' => $token = Str::random(64)]);

    $order = $this->createOrder(['customer_email' => $customer->email], customer: $owner = Customer::factory()->create());

    get(route('shop.customers.verify', $token));

    expect($customer->refresh()->is_verified)->toBeTrue()
        ->and($order->refresh()->customer_id)->toBe($owner->id);
});

it('should not hand over the guest orders of an email a verified customer switched to', function (): void {
    $customer = Customer::factory()->create(['token' => $token = Str::random(64)]);

    $order = $this->createGuestOrder(['customer_email' => $email = fake()->unique()->safeEmail()]);

    $this->loginAsCustomer($customer);

    postJson(route('shop.customers.account.profile.update'), [
        'first_name' => $customer->first_name,
        'last_name' => $customer->last_name,
        'gender' => 'Male',
        'email' => $email,
        'phone' => fake()->e164PhoneNumber(),
    ])->assertRedirect(route('shop.customers.account.profile.index'));

    expect($customer->refresh()->email)->toBe($email)
        ->and($customer->token)->toBeNull();

    get(route('shop.customers.verify', $token))
        ->assertSessionHas('warning', trans('shop::app.customers.signup-form.verify-failed'));

    expect($order->refresh()->customer_id)->toBeNull();
});

it('should refuse a verification token held by a customer who is already verified', function (): void {
    $customer = Customer::factory()->create(['token' => $token = Str::random(64)]);

    $order = $this->createGuestOrder(['customer_email' => $customer->email]);

    get(route('shop.customers.verify', $token))
        ->assertSessionHas('warning', trans('shop::app.customers.signup-form.verify-failed'));

    expect($order->refresh()->customer_id)->toBeNull();
});

it('should resend the verification email to a customer who is not verified yet', function (): void {
    Mail::fake();

    $customer = Customer::factory()->create(['is_verified' => 0]);

    get(route('shop.customers.resend.verification_email', $customer->email))
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.verification-sent'));

    expect($customer->refresh()->token)->not->toBeNull();

    Mail::assertQueued(EmailVerificationNotification::class);
});

it('should not issue a verification token to a customer who is already verified', function (): void {
    Mail::fake();

    $customer = Customer::factory()->create(['token' => null]);

    get(route('shop.customers.resend.verification_email', $customer->email))
        ->assertSessionHas('success', trans('shop::app.customers.signup-form.verification-sent'));

    expect($customer->refresh()->token)->toBeNull();

    Mail::assertNothingQueued();
});
