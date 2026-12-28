<?php

use Webkul\Customer\Rules\VatValidator;

// ============================================================================
// Indian GSTIN
// ============================================================================

it('should accept a valid Indian GSTIN when the country comes from the form', function (string $gstin): void {
    expect((new VatValidator)->validate($gstin, 'IN'))->toBeTrue();
})->with([
    'check character a digit' => '29AAGCB7383J1Z4',
    'check character a letter' => '27AAPFU0939F1ZV',
    'Delhi state code' => '07AABCU9603R1ZM',
    'entity code a letter' => '29AAGCB7383JAZ4',
]);

it('should accept a valid Indian GSTIN prefixed with the country code', function (): void {
    expect((new VatValidator)->validate('IN29AAGCB7383J1Z4'))->toBeTrue();
});

it('should reject a malformed Indian GSTIN', function (string $gstin): void {
    expect((new VatValidator)->validate($gstin, 'IN'))->toBeFalse();
})->with([
    'too short' => '29AAGCB7383J1Z',
    'missing Z at position 14' => '29AAGCB7383J1A4',
    'entity code 0' => '29AAGCB7383J0Z4',
]);

// ============================================================================
// Numbers Starting With Another Country's Code
// ============================================================================

it('should accept a Mexican RFC whose first letters match another country code', function (string $rfc): void {
    expect((new VatValidator)->validate($rfc, 'MX'))->toBeTrue();
})->with([
    'starts with SA' => 'SAHM800101AB1',
    'starts with ME' => 'MEJA800101XY2',
    'starts with DE, company' => 'DEM8001015H3',
]);

it('should still reject a malformed number when the prefix and the form country both fail', function (string $number, string $country): void {
    expect((new VatValidator)->validate($number, $country))->toBeFalse();
})->with([
    'short Mexican RFC' => ['SAHM800101', 'MX'],
    'short German number' => ['DE12345678', 'DE'],
    'short Saudi number, Mexican form' => ['SA12345', 'MX'],
]);

// ============================================================================
// Patterns With Alternatives
// ============================================================================

it('should accept a number that matches any alternative of its country pattern', function (string $number): void {
    expect((new VatValidator)->validate($number))->toBeTrue();
})->with([
    'Russian, 10 digits' => 'RU1234567890',
    'Russian, 12 digits' => 'RU123456789012',
    'British, 9 digits' => 'GB123456789',
    'British, government department' => 'GBGD123',
]);

it('should reject a number that only matches the start or the end of a pattern with alternatives', function (string $number, ?string $country): void {
    expect((new VatValidator)->validate($number, $country))->toBeFalse();
})->with([
    'Russian number with trailing letters' => ['RU1234567890XYZ', null],
    'German prefix, Russian form' => ['DE12345678901234', 'RU'],
    'French prefix, British form' => ['FRXX999999999999', 'GB'],
    'Spanish prefix, Vietnamese form' => ['ES999999999999999', 'VN'],
]);

// ============================================================================
// French VAT Numbers
// ============================================================================

it('should accept a French VAT number whatever the mix of letters and digits in its key', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'FR'))->toBeTrue();
})->with([
    'numeric key' => 'FR40303265045',
    'letter then digit' => 'FRK7399859412',
    'digit then letter' => 'FR4Z123456824',
    'two letters' => 'FRXX999999999',
    'without country prefix' => 'K7399859412',
]);

it('should reject a malformed French VAT number', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'FR'))->toBeFalse();
})->with([
    'too short' => 'FRK739985941',
    'letter in the SIREN' => 'FRK739985941A',
    'I in the key' => 'FRI1399859412',
    'O in the key' => 'FRO7399859412',
]);

// ============================================================================
// Mexican RFC With & Or Ñ
// ============================================================================

it('should accept a Mexican RFC that contains an ampersand or an Ñ', function (string $rfc): void {
    expect((new VatValidator)->validate($rfc, 'MX'))->toBeTrue();
})->with([
    'ampersand, company' => 'A&B850101AB1',
    'Ñ, company' => 'PEÑ850101AB1',
    'Ñ, person' => 'MUÑO800101AB1',
    'leading Ñ' => 'ÑAA850101AB1',
    'lowercase ñ' => 'muño800101ab1',
    'country prefix and separators' => 'MX A&B-850101-AB1',
    'stray invalid byte' => "A&B\xFF850101AB1",
]);

it('should reject a malformed Mexican RFC that contains an ampersand or an Ñ', function (string $rfc): void {
    expect((new VatValidator)->validate($rfc, 'MX'))->toBeFalse();
})->with([
    'short' => 'A&B850101',
    'Ñ in the homoclave' => 'ABC850101AÑ1',
    'letter in the date' => 'A&B85O101AB1',
]);

it('should reject another country number that contains an ampersand or an Ñ', function (string $number, string $country): void {
    expect((new VatValidator)->validate($number, $country))->toBeFalse();
})->with([
    'German number with an ampersand' => ['DE123&456789', 'DE'],
    'German number with an Ñ' => ['DEÑ123456789', 'DE'],
]);

// ============================================================================
// Norwegian VAT Numbers
// ============================================================================

it('should accept a Norwegian VAT number with or without the MVA suffix', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'NO'))->toBeTrue();
})->with([
    'official format' => 'NO 995 525 828 MVA',
    'suffix without country prefix' => '995525828MVA',
    'digits only' => '995525828',
    'country prefix, no suffix' => 'NO995525828',
]);

it('should reject a malformed Norwegian VAT number', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'NO'))->toBeFalse();
})->with([
    'too short' => 'NO99552582MVA',
    'unknown suffix' => 'NO995525828ABC',
]);

// ============================================================================
// Swiss VAT Numbers
// ============================================================================

it('should accept a Swiss VAT number with or without the tax suffix', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'CH'))->toBeTrue();
})->with([
    'German suffix' => 'CHE-107.787.577 MWST',
    'French suffix' => 'CHE-107.787.577 TVA',
    'Italian suffix' => 'CHE-107.787.577 IVA',
    'Romansh suffix' => 'CHE-107.787.577 TPV',
    'suffix without country prefix' => 'E-107.787.577 MWST',
    'no suffix' => 'CHE-107.787.577',
]);

it('should reject a malformed Swiss VAT number', function (string $vat): void {
    expect((new VatValidator)->validate($vat, 'CH'))->toBeFalse();
})->with([
    'too short' => 'CHE-107.787.57 MWST',
    'unknown suffix' => 'CHE-107.787.577 ABC',
]);

// ============================================================================
// Chinese Unified Social Credit Codes
// ============================================================================

it('should accept a Chinese unified social credit code that contains letters', function (string $uscc): void {
    expect((new VatValidator)->validate($uscc, 'CN'))->toBeTrue();
})->with([
    'check character a letter' => '91100000100003962T',
    'letter in the organization code' => '91350100M000100Y43',
    'digits only' => '911100001000044477',
    'lowercase' => '91100000100003962t',
    'country prefix' => 'CN91100000100003962T',
]);

it('should reject a malformed Chinese unified social credit code', function (string $uscc): void {
    expect((new VatValidator)->validate($uscc, 'CN'))->toBeFalse();
})->with([
    'too short' => '91100000100003962',
    'too long' => '91100000100003962TT',
    'I is never used' => '91100000100003962I',
    'O is never used' => '9110000010000396O2',
    'S is never used' => '91100000S00003962T',
    'V is never used' => '91100000V00003962T',
    'Z is never used' => '91100000100003962Z',
]);

// ============================================================================
// Japanese Invoice Registration Numbers
// ============================================================================

it('should accept a Japanese qualified invoice registration number', function (string $number): void {
    expect((new VatValidator)->validate($number, 'JP'))->toBeTrue();
})->with([
    'T and the corporate number' => 'T7000012050002',
    'lowercase t' => 't7000012050002',
    'with hyphens' => 'T7-0000-1205-0002',
    'country prefix' => 'JPT7000012050002',
    'corporate number alone' => '7000012050002',
]);

it('should reject a malformed Japanese qualified invoice registration number', function (string $number): void {
    expect((new VatValidator)->validate($number, 'JP'))->toBeFalse();
})->with([
    'too short' => 'T700001205000',
    'too long' => 'T70000120500021',
    'another letter' => 'X7000012050002',
]);

// ============================================================================
// Brazilian CNPJ
// ============================================================================

it('should accept a Brazilian CNPJ in the numeric or the alphanumeric format', function (string $cnpj): void {
    expect((new VatValidator)->validate($cnpj, 'BR'))->toBeTrue();
})->with([
    'numeric' => '11.222.333/0001-81',
    'alphanumeric' => '12.ABC.345/01DE-35',
    'alphanumeric, lowercase' => '12.abc.345/01de-35',
    'alphanumeric, country prefix' => 'BR12ABC34501DE35',
]);

it('should reject a malformed Brazilian CNPJ', function (string $cnpj): void {
    expect((new VatValidator)->validate($cnpj, 'BR'))->toBeFalse();
})->with([
    'too short' => '12.ABC.345/01DE-3',
    'too long' => '12.ABC.345/01DE-356',
    'letter in the check digits' => '12.ABC.345/01DE-3A',
]);

// ============================================================================
// Montenegrin PIB
// ============================================================================

it('should accept a Montenegrin PIB as the VAT number', function (string $pib): void {
    expect((new VatValidator)->validate($pib, 'ME'))->toBeTrue();
})->with([
    'PIB' => '02655284',
    'another PIB' => '02239108',
    'country prefix' => 'ME02655284',
    'personal number (JMBG)' => '0101990210013',
]);

it('should reject a malformed Montenegrin PIB', function (string $pib): void {
    expect((new VatValidator)->validate($pib, 'ME'))->toBeFalse();
})->with([
    'seven digits' => '0265528',
    'nine digits' => '026552841',
    'letter' => '0265528A',
]);

// ============================================================================
// Malaysian TIN
// ============================================================================

it('should accept a Malaysian TIN with its category code', function (string $tin): void {
    expect((new VatValidator)->validate($tin, 'MY'))->toBeTrue();
})->with([
    'company' => 'C20880050010',
    'partnership' => 'D4800990020',
    'employer' => 'E91005500060',
    'association' => 'F10234567090',
    'individual, 9 digits' => 'IG115002000',
    'individual, 11 digits' => 'IG56003500070',
    'lowercase' => 'c20880050010',
    'NRIC number' => '900101145678',
]);

it('should reject a malformed Malaysian TIN', function (string $tin): void {
    expect((new VatValidator)->validate($tin, 'MY'))->toBeFalse();
})->with([
    'unknown category code' => 'X20880050010',
    'too few digits' => 'C20880050',
    'too many digits' => 'C208800500100',
    'no digits' => 'IG',
]);

// ============================================================================
// Turkish tax numbers
// ============================================================================

it('should accept a Turkish VKN and an individual taxpayer\'s identity number', function (string $number): void {
    expect((new VatValidator)->validate($number, 'TR'))->toBeTrue();
})->with([
    'VKN' => '4540536920',
    'T.C. Kimlik No' => '10000000146',
    'country prefix' => 'TR10000000146',
]);

it('should reject a malformed Turkish tax number', function (string $number): void {
    expect((new VatValidator)->validate($number, 'TR'))->toBeFalse();
})->with([
    'nine digits' => '454053692',
    'twelve digits' => '100000001460',
]);
