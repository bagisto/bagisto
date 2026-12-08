<?php

use Webkul\Customer\Rules\VatValidator;

// ============================================================================
// Indian GSTIN
// ============================================================================

it('should accept a valid Indian GSTIN when the country comes from the form', function (string $gstin) {
    expect((new VatValidator)->validate($gstin, 'IN'))->toBeTrue();
})->with([
    'check character a digit' => '29AAGCB7383J1Z4',
    'check character a letter' => '27AAPFU0939F1ZV',
    'Delhi state code' => '07AABCU9603R1ZM',
    'entity code a letter' => '29AAGCB7383JAZ4',
]);

it('should accept a valid Indian GSTIN prefixed with the country code', function () {
    expect((new VatValidator)->validate('IN29AAGCB7383J1Z4'))->toBeTrue();
});

it('should reject a malformed Indian GSTIN', function (string $gstin) {
    expect((new VatValidator)->validate($gstin, 'IN'))->toBeFalse();
})->with([
    'too short' => '29AAGCB7383J1Z',
    'missing Z at position 14' => '29AAGCB7383J1A4',
    'entity code 0' => '29AAGCB7383J0Z4',
]);

// ============================================================================
// French VAT Numbers
// ============================================================================

it('should accept a French VAT number whatever the mix of letters and digits in its key', function (string $vat) {
    expect((new VatValidator)->validate($vat, 'FR'))->toBeTrue();
})->with([
    'numeric key' => 'FR40303265045',
    'letter then digit' => 'FRK7399859412',
    'digit then letter' => 'FR4Z123456824',
    'two letters' => 'FRXX999999999',
    'without country prefix' => 'K7399859412',
]);

it('should reject a malformed French VAT number', function (string $vat) {
    expect((new VatValidator)->validate($vat, 'FR'))->toBeFalse();
})->with([
    'too short' => 'FRK739985941',
    'letter in the SIREN' => 'FRK739985941A',
    'I in the key' => 'FRI1399859412',
    'O in the key' => 'FRO7399859412',
]);
