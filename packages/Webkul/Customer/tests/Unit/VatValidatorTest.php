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
// Numbers that start with another country's code
// ============================================================================

it('should accept a Mexican RFC whose first letters match another country code', function (string $rfc) {
    expect((new VatValidator)->validate($rfc, 'MX'))->toBeTrue();
})->with([
    'starts with SA' => 'SAHM800101AB1',
    'starts with ME' => 'MEJA800101XY2',
    'starts with DE, company' => 'DEM8001015H3',
]);

it('should still reject a malformed number when the prefix and the form country both fail', function (string $number, string $country) {
    expect((new VatValidator)->validate($number, $country))->toBeFalse();
})->with([
    'short Mexican RFC' => ['SAHM800101', 'MX'],
    'short German number' => ['DE12345678', 'DE'],
    'short Saudi number, Mexican form' => ['SA12345', 'MX'],
]);
