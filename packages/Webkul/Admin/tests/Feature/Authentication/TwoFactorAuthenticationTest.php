<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PragmaRX\Google2FA\Google2FA;
use Webkul\Admin\Mail\Admin\BackupCodesNotification;
use Webkul\User\Models\Admin;

use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\post;

/**
 * Give an admin a fresh secret, the state the setup step leaves behind, and return it.
 */
function twoFactorSecretFor(Admin $admin): string
{
    $secret = (new Google2FA)->generateSecretKey();

    $admin->update(['two_factor_secret' => encrypt($secret)]);

    return $secret;
}

/**
 * Turn two factor authentication on for an admin with the given backup codes, and return its secret.
 */
function enableTwoFactorFor(Admin $admin, array $backupCodes = ['670089', '569097']): string
{
    $secret = (new Google2FA)->generateSecretKey();

    $admin->update([
        'two_factor_secret' => encrypt($secret),
        'two_factor_enabled' => true,
        'two_factor_backup_codes' => array_map(fn ($code) => Hash::make($code), $backupCodes),
        'two_factor_verified_at' => now(),
    ]);

    return $secret;
}

/**
 * The one time password an authenticator app shows right now for a secret.
 */
function currentOtp(string $secret): string
{
    return (new Google2FA)->getCurrentOtp($secret);
}

/**
 * The one time password of the window after this one, which an authenticator shows next.
 */
function nextOtp(string $secret): string
{
    $google2fa = new Google2FA;

    return $google2fa->oathTotp($secret, $google2fa->getTimestamp() + 1);
}

beforeEach(function (): void {
    $this->admin = $this->loginAsAdmin();

    Mail::fake();
});

// ============================================================================
// Setup
// ============================================================================

it('should hand an authenticated admin the 2FA setup', function (): void {
    getJson(route('admin.two_factor.setup'))
        ->assertOk()
        ->assertJsonStructure(['qrCodeSvg', 'qrCodeUrl']);
});

it('should deny a guest the 2FA setup', function (): void {
    auth('admin')->logout();

    getJson(route('admin.two_factor.setup'))
        ->assertUnauthorized();
});

it('should generate a secret for an admin setting up 2FA', function (): void {
    expect($this->admin->two_factor_secret)->toBeNull();

    getJson(route('admin.two_factor.setup'))->assertOk();

    expect($this->admin->fresh()->two_factor_secret)->not->toBeNull();
});

it('should keep the secret an admin already has on setup', function (): void {
    $secret = twoFactorSecretFor($this->admin);

    getJson(route('admin.two_factor.setup'))->assertOk();

    expect(decrypt($this->admin->fresh()->two_factor_secret))->toBe($secret);
});

it('should not expose the secret to a session that has not passed verification', function (): void {
    enableTwoFactorFor($this->admin);

    getJson(route('admin.two_factor.setup'))
        ->assertUnauthorized();
});

// ============================================================================
// Enable
// ============================================================================

it('should enable 2FA with a valid code and hand back the backup codes', function (): void {
    $secret = twoFactorSecretFor($this->admin);

    post(route('admin.two_factor.enable'), [
        'code' => currentOtp($secret),
    ])
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.account.messages.enabled-success'))
        ->assertJsonStructure(['message', 'backup_codes']);

    $this->admin->refresh();

    expect($this->admin->two_factor_enabled)->toBeTrue()
        ->and($this->admin->two_factor_verified_at)->not->toBeNull()
        ->and($this->admin->two_factor_backup_codes)->not->toBeEmpty()
        ->and(session('two_factor_passed_for'))->toBe($this->admin->id);

    Mail::assertQueued(BackupCodesNotification::class, fn ($mail) => $mail->hasTo($this->admin->email));
});

it('should not enable 2FA with an invalid code', function (): void {
    twoFactorSecretFor($this->admin);

    post(route('admin.two_factor.enable'), [
        'code' => '123456',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code');

    $this->admin->refresh();

    expect($this->admin->two_factor_enabled)->toBeFalse()
        ->and($this->admin->two_factor_verified_at)->toBeNull()
        ->and(session('two_factor_passed_for'))->toBeNull();

    Mail::assertNothingOutgoing();
});

it('should require a six digit code to enable 2FA', function (array $payload): void {
    twoFactorSecretFor($this->admin);

    post(route('admin.two_factor.enable'), $payload)
        ->assertSessionHasErrors('code');

    expect($this->admin->fresh()->two_factor_enabled)->toBeFalse();
})->with([
    'too short' => [['code' => '123']],
    'missing' => [[]],
]);

it('should still enable 2FA when the backup codes email cannot be delivered', function (): void {
    Mail::shouldReceive('to->send')->andThrow(new Exception('Mail server error'));

    $secret = twoFactorSecretFor($this->admin);

    post(route('admin.two_factor.enable'), [
        'code' => currentOtp($secret),
    ])
        ->assertOk()
        ->assertJsonStructure(['message', 'backup_codes']);

    expect($this->admin->fresh()->two_factor_enabled)->toBeTrue();
});

// ============================================================================
// Disable
// ============================================================================

it('should disable 2FA for a session that has passed verification', function (): void {
    enableTwoFactorFor($this->admin);

    $this->withSession(['two_factor_passed_for' => $this->admin->id])
        ->post(route('admin.two_factor.disable'))
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.account.messages.disabled-success'));

    $this->admin->refresh();

    expect($this->admin->two_factor_secret)->toBeNull()
        ->and($this->admin->two_factor_enabled)->toBeFalse()
        ->and($this->admin->two_factor_backup_codes)->toBeNull()
        ->and($this->admin->two_factor_verified_at)->toBeNull();
});

it('should send a guest to the login page rather than disable 2FA', function (): void {
    auth('admin')->logout();

    post(route('admin.two_factor.disable'))
        ->assertRedirect(route('admin.session.create'));
});

it('should not let a session that has not passed verification disable 2FA', function (): void {
    enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.disable'))
        ->assertRedirect(route('admin.two_factor.verify.form'));

    $this->admin->refresh();

    expect($this->admin->two_factor_enabled)->toBeTrue()
        ->and($this->admin->two_factor_secret)->not->toBeNull();
});

// ============================================================================
// Login Verification
// ============================================================================

it('should verify the login with a valid TOTP code', function (): void {
    $secret = enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.verify.store'), [
        'code' => currentOtp($secret),
    ])
        ->assertRedirect(route('admin.dashboard.index'))
        ->assertSessionHas('success', trans('admin::app.account.messages.verified-success'));

    expect(session('two_factor_passed_for'))->toBe($this->admin->id);
});

it('should verify the login with a backup code and spend it', function (): void {
    enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.verify.store'), [
        'code' => '670089',
    ])
        ->assertRedirect(route('admin.dashboard.index'));

    expect(session('two_factor_passed_for'))->toBe($this->admin->id);

    $remaining = collect($this->admin->fresh()->two_factor_backup_codes);

    expect($remaining->contains(fn ($hash) => Hash::check('670089', $hash)))->toBeFalse()
        ->and($remaining->contains(fn ($hash) => Hash::check('569097', $hash)))->toBeTrue();
});

it('should not verify the login with an invalid code', function (): void {
    enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.verify.store'), [
        'code' => '999999',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('code');

    expect(session('two_factor_passed_for'))->toBeNull();
});

it('should require a six digit code to verify the login', function (array $payload): void {
    enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.verify.store'), $payload)
        ->assertSessionHasErrors('code');

    expect(session('two_factor_passed_for'))->toBeNull();
})->with([
    'too short' => [['code' => '123']],
    'missing' => [[]],
]);

it('should accept a backup code only once', function (): void {
    enableTwoFactorFor($this->admin);

    post(route('admin.two_factor.verify.store'), [
        'code' => '670089',
    ])
        ->assertRedirect(route('admin.dashboard.index'));

    session()->forget('two_factor_passed_for');

    post(route('admin.two_factor.verify.store'), [
        'code' => '670089',
    ])
        ->assertRedirect()
        ->assertSessionHasErrors('code');
});

// ============================================================================
// End To End
// ============================================================================

it('should walk an admin through setup, enabling, verification and disabling', function (): void {
    getJson(route('admin.two_factor.setup'))
        ->assertOk()
        ->assertJsonStructure(['qrCodeSvg', 'qrCodeUrl']);

    $secret = decrypt($this->admin->fresh()->two_factor_secret);

    post(route('admin.two_factor.enable'), [
        'code' => currentOtp($secret),
    ])
        ->assertOk()
        ->assertJsonStructure(['message', 'backup_codes']);

    expect($this->admin->fresh()->two_factor_enabled)->toBeTrue();

    /**
     * Enabling spent the code of the current window, so the login is verified with the next one.
     */
    post(route('admin.two_factor.verify.store'), [
        'code' => nextOtp($secret),
    ])
        ->assertRedirect(route('admin.dashboard.index'));

    expect(session('two_factor_passed_for'))->toBe($this->admin->id);

    post(route('admin.two_factor.disable'))
        ->assertOk();

    expect($this->admin->fresh()->two_factor_enabled)->toBeFalse();
});

it('should not accept a verification another admin passed in the same session', function (): void {
    enableTwoFactorFor($this->admin);

    $otherAdmin = Admin::factory()->create();

    $this->withSession(['two_factor_passed_for' => $otherAdmin->id])
        ->post(route('admin.two_factor.disable'))
        ->assertRedirect(route('admin.two_factor.verify.form'));

    expect($this->admin->refresh()->two_factor_enabled)->toBeTrue();
});

it('should drop a passed verification when someone logs in again', function (): void {
    enableTwoFactorFor($this->admin);

    $password = 'admin123';

    $victim = Admin::factory()->create(['password' => Hash::make($password), 'status' => 1]);

    $this->withSession(['two_factor_passed_for' => $this->admin->id])
        ->post(route('admin.session.store'), [
            'email' => $victim->email,
            'password' => $password,
        ]);

    expect(session('two_factor_passed_for'))->toBeNull();
});

it('should refuse a code that has already been used', function (): void {
    $secret = enableTwoFactorFor($this->admin);

    $code = currentOtp($secret);

    post(route('admin.two_factor.verify.store'), ['code' => $code])
        ->assertRedirect(route('admin.dashboard.index'));

    session()->forget('two_factor_passed_for');

    post(route('admin.two_factor.verify.store'), ['code' => $code])
        ->assertSessionHasErrors('code');

    expect(session('two_factor_passed_for'))->toBeNull();
});

// ============================================================================
// Reaching The Verification Screen
// ============================================================================

it('should show the verification screen to an admin who still has to verify', function (): void {
    enableTwoFactorFor($this->admin);

    get(route('admin.two_factor.verify.form'))->assertOk();
});

it('should send a guest away from the verification screen', function (): void {
    auth('admin')->logout();

    get(route('admin.two_factor.verify.form'))
        ->assertRedirect(route('admin.session.create'));
});

it('should send a guest away rather than fail on a posted code', function (): void {
    auth('admin')->logout();

    post(route('admin.two_factor.verify.store'), ['code' => '123456'])
        ->assertRedirect(route('admin.session.create'));
});

it('should send an admin with two factor authentication off away from the verification screen', function (): void {
    get(route('admin.two_factor.verify.form'))
        ->assertRedirect(route('admin.dashboard.index'));
});

it('should send an admin with two factor authentication off away from a posted code', function (): void {
    post(route('admin.two_factor.verify.store'), ['code' => '123456'])
        ->assertRedirect(route('admin.dashboard.index'));
});

it('should send an admin who has already verified away from the verification screen', function (): void {
    enableTwoFactorFor($this->admin);

    session()->put('two_factor_passed_for', $this->admin->id);

    get(route('admin.two_factor.verify.form'))
        ->assertRedirect(route('admin.dashboard.index'));
});
