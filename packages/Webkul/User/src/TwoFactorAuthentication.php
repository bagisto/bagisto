<?php

namespace Webkul\User;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthentication
{
    /**
     * Create a new instance.
     */
    public function __construct(protected Google2FA $google2fa) {}

    /**
     * Generate or retrieve 2FA secret for admin.
     */
    public function generateSecretKey(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * Generate QR code data for 2FA setup.
     *
     * @return array<string, string>
     */
    public function generateQrCode(string $email, string $secret): array
    {
        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $email,
            $secret
        );

        $qrCodeSvg = (new Writer(new ImageRenderer(new RendererStyle(200), new SvgImageBackEnd)))
            ->writeString($qrCodeUrl);

        $qrCodeSvg = $this->cleanSvgString($qrCodeSvg);

        return [
            'qrCodeSvg' => $qrCodeSvg,
            'qrCodeUrl' => $qrCodeUrl,
        ];
    }

    /**
     * Disable 2FA for admin.
     *
     * @return array<string, bool|null>
     */
    public function getDisableValues(): array
    {
        return [
            'two_factor_secret' => null,
            'two_factor_enabled' => false,
            'two_factor_backup_codes' => null,
            'two_factor_verified_at' => null,
        ];
    }

    /**
     * Hash backup codes for storage so they are never persisted in plain text.
     */
    public function hashBackupCodes(array $backupCodes): array
    {
        return array_map(fn ($code) => Hash::make($code), $backupCodes);
    }

    /**
     * Verify a backup code against the stored hashes and return the remaining
     * hashed codes (with the used one removed), or null when no code matches.
     */
    public function verifyBackupCode(array $backupCodes, string $code): ?array
    {
        foreach ($backupCodes as $index => $storedCode) {
            if (Hash::check($code, $storedCode)) {
                unset($backupCodes[$index]);

                return array_values($backupCodes);
            }
        }

        return null;
    }

    /**
     * Verify a given 2FA code against the stored secret, refusing a code from a window that has
     * already been used so the same code cannot be presented twice.
     *
     * @return int|null The window the code belongs to, or null when it is not accepted.
     */
    public function verifyQrCode(string $decryptedSecret, string $requestedCode, ?int $lastUsedWindow = null): ?int
    {
        try {
            $window = $this->google2fa->verifyKeyNewer($decryptedSecret, $requestedCode, $lastUsedWindow);
        } catch (\Exception) {
            return null;
        }

        if ($window === false) {
            return null;
        }

        return is_int($window)
            ? $window
            : $this->google2fa->getTimestamp();
    }

    /**
     * Generate the given number of six-digit backup codes for 2FA.
     */
    public function generateBackupCodes(int $count = 8): array
    {
        return collect(range(1, $count))
            ->map(fn (): string => str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT))
            ->toArray();
    }

    /**
     * Clean SVG string from invalid characters.
     */
    protected function cleanSvgString(string $svg): string
    {
        $svg = mb_convert_encoding($svg, 'UTF-8', 'UTF-8');

        return str_replace(["\0", "\x00"], '', $svg);
    }
}
