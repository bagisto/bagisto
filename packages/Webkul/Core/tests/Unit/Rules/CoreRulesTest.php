<?php

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;
use Webkul\Core\Rules\Address;
use Webkul\Core\Rules\AddressLines;
use Webkul\Core\Rules\Code;
use Webkul\Core\Rules\CommaSeparatedInteger;
use Webkul\Core\Rules\Decimal;
use Webkul\Core\Rules\PhoneNumber;
use Webkul\Core\Rules\PostCode;
use Webkul\Core\Rules\Regex;
use Webkul\Core\Rules\Slug;

/**
 * Whether the given value passes the given rule.
 */
function passesRule(ValidationRule $rule, mixed $value): bool
{
    return Validator::make(['value' => $value], ['value' => [$rule]])->passes();
}

// ============================================================================
// Code
// ============================================================================

it('should accept a well formed code', function (string $value): void {
    expect(passesRule(new Code, $value))->toBeTrue();
})->with([
    'letters only' => 'color',
    'letters and digits' => 'size2',
    'letters and underscores' => 'shoe_size',
]);

it('should reject a malformed code', function (string $value): void {
    expect(passesRule(new Code, $value))->toBeFalse();
})->with([
    'starting with a digit' => '2size',
    'starting with an underscore' => '_size',
    'with a hyphen' => 'shoe-size',
    'with a space' => 'shoe size',
    'a single letter' => 'a',
]);

// ============================================================================
// Decimal
// ============================================================================

it('should accept a decimal with up to four decimal places', function (string $value): void {
    expect(passesRule(new Decimal, $value))->toBeTrue();
})->with([
    'an integer' => '10',
    'one decimal place' => '10.5',
    'four decimal places' => '10.1234',
]);

it('should reject a value that is not a decimal', function (string $value): void {
    expect(passesRule(new Decimal, $value))->toBeFalse();
})->with([
    'five decimal places' => '10.12345',
    'a comma separator' => '10,5',
    'letters' => 'ten',
    'a negative sign' => '-10',
]);

// ============================================================================
// Phone Number
// ============================================================================

it('should accept a phone number made of digits with an optional leading plus', function (string $value): void {
    expect(passesRule(new PhoneNumber, $value))->toBeTrue();
})->with([
    'digits only' => '9876543210',
    'leading plus' => '+919876543210',
]);

it('should accept a phone number written with the separators people use', function (string $value): void {
    expect(passesRule(new PhoneNumber, $value))->toBeTrue();
})->with([
    'spaces' => '0412 345 678',
    'hyphens' => '+1-800-555-0199',
    'parentheses' => '(555) 123-4567',
    'dots' => '06.12.34.56.78',
    'a country code and brackets' => '+49 (0) 30 901820',
]);

it('should reject a value that is not a phone number', function (string $value): void {
    expect(passesRule(new PhoneNumber, $value))->toBeFalse();
})->with([
    'letters' => 'CALL-ME',
    'a plus in the middle' => '98+76543210',
    'separators alone' => '--- ()',
    'a leading separator' => '+-5',
    'a trailing word' => '555 ext',
]);

// ============================================================================
// Post Code
// ============================================================================

it('should accept a post code of letters and digits, with spaces or hyphens inside', function (string $value): void {
    expect(passesRule(new PostCode, $value))->toBeTrue();
})->with([
    'digits' => '110001',
    'letters and digits' => 'SW1A1AA',
    'inner space' => 'SW1A 1AA',
    'inner hyphen' => '12345-6789',
]);

it('should reject a post code that starts or ends with a separator or holds other characters', function (string $value): void {
    expect(passesRule(new PostCode, $value))->toBeFalse();
})->with([
    'leading space' => ' 110001',
    'trailing hyphen' => '110001-',
    'a dot' => '110.001',
    'a single character' => '1',
]);

// ============================================================================
// Slug
// ============================================================================

it('should accept a slug of unicode letters and digits joined by single hyphens', function (string $value): void {
    expect(passesRule(new Slug, $value))->toBeTrue();
})->with([
    'ascii words' => 'running-shoes',
    'digits' => 'shoes-2026',
    'accented letters' => 'chaussures-été',
    'devanagari letters' => 'जूते',
]);

it('should reject a slug with a separator in the wrong place or an unsupported character', function (string $value): void {
    expect(passesRule(new Slug, $value))->toBeFalse();
})->with([
    'leading hyphen' => '-shoes',
    'trailing hyphen' => 'shoes-',
    'double hyphen' => 'running--shoes',
    'a space' => 'running shoes',
    'an underscore' => 'running_shoes',
    'a slash' => 'running/shoes',
]);

// ============================================================================
// Address
// ============================================================================

it('should accept a street address in any supported script', function (string $value): void {
    expect(passesRule(new Address, $value))->toBeTrue();
})->with([
    'latin' => '221B Baker Street, Marylebone',
    'with parentheses' => 'Flat 4 (rear entrance)',
    'devanagari' => 'नई दिल्ली 110001',
    'arabic' => 'شارع الملك فهد',
    'han' => '北京市朝阳区',
    'greek' => 'Λεωφόρος Βασιλίσσης Σοφίας 12',
    'hangul' => '세종대로 110',
    'thai' => 'ถนนสุขุมวิท 21',
    'tamil' => 'அண்ணா சாலை 12',
    'georgian' => 'რუსთაველის გამზირი 8',
    'japanese with full-width digits and dash' => '丸の内１－１－１',
    'abbreviation with a full stop' => 'Apt. 5, 221B Baker St.',
    'slash in the house number' => '12/3 Main Road',
    'hash in the unit number' => '#12-34 Orchard Road',
    'ampersand' => 'Corner of King & Queen',
    'typographic apostrophe' => 'Rue de l’Église 4',
]);

it('should reject a street address that is too long or holds unsupported characters', function (string $value): void {
    expect(passesRule(new Address, $value))->toBeFalse();
})->with([
    'sixty-one characters' => str_repeat('a', 61),
    'an at sign' => 'Baker Street @ Marylebone',
    'angle brackets' => '<script>alert(1)</script>',
    'a double quote' => 'Baker "Street"',
    'a semicolon' => 'Baker Street; Marylebone',
    'an equals sign' => 'street=Baker',
    'sixty-one greek characters' => str_repeat('Α', 61),
]);

// ============================================================================
// Address Lines
// ============================================================================

it('should accept street lines that fit the address column once joined', function (array $value): void {
    expect(passesRule(new AddressLines, $value))->toBeTrue();
})->with([
    'one short line' => [['221B Baker Street']],
    'two lines filling the column' => [[str_repeat('a', 200), str_repeat('b', 54)]],
    'multibyte characters counted as characters' => [[str_repeat('न', 255)]],
]);

it('should reject street lines that run past the address column once joined', function (array $value): void {
    expect(passesRule(new AddressLines, $value))->toBeFalse();
})->with([
    'one over-long line' => [[str_repeat('a', 256)]],
    'two lines that each fit alone' => [[str_repeat('a', 200), str_repeat('b', 55)]],
]);

// ============================================================================
// Comma Separated Integer
// ============================================================================

it('should accept a comma separated list of integers', function (string $value): void {
    expect(passesRule(new CommaSeparatedInteger, $value))->toBeTrue();
})->with([
    'a single integer' => '12',
    'a list' => '12,24,36',
    'a list with spaces after the commas' => '12, 24, 36',
]);

it('should reject a comma separated list holding anything but integers', function (string $value): void {
    expect(passesRule(new CommaSeparatedInteger, $value))->toBeFalse();
})->with([
    'a decimal' => '12,24.5',
    'a word' => '12,twenty-four',
    'a trailing comma' => '12,24,',
    'a negative integer' => '12,-24',
]);

// ============================================================================
// Regex
// ============================================================================

it('should accept a regular expression both the server and the browser can compile', function (string $value): void {
    expect(passesRule(new Regex, $value))->toBeTrue()
        ->and(Regex::isUsable($value))->toBeTrue();
})->with([
    'no modifiers' => '/^[a-z]+$/',
    'shared modifiers' => '/^[a-z]+$/imsu',
]);

it('should reject a regular expression the browser could not compile', function (mixed $value): void {
    expect(passesRule(new Regex, $value))->toBeFalse()
        ->and(Regex::isUsable($value))->toBeFalse();
})->with([
    'a hash delimiter' => '#^[a-z]+$#',
    'no delimiters' => '^[a-z]+$',
    'a pcre only modifier' => '/^[a-z]+$/x',
    'an unbalanced group' => '/^([a-z]+$/',
    'not a string' => [['/a/']],
]);
