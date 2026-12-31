<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Webkul\Core\Models\Channel;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\DataTransfer\Models\Import;
use Webkul\Product\Models\Product;
use Webkul\Tax\Models\TaxCategory;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Create an import record with sensible defaults.
 */
function createImport(array $attributes = []): Import
{
    return Import::create(array_merge([
        'type' => 'products',
        'state' => 'pending',
        'file_path' => 'imports/test.csv',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
    ], $attributes));
}

/**
 * A stored customers import with one row per given email and phone.
 */
function createCustomersImport(array $rows, array $attributes = []): Import
{
    $import = createImport(array_merge([
        'type' => 'customers',
        'file_path' => 'imports/customers-phone.csv',
        'process_in_queue' => false,
    ], $attributes));

    $lines = ['email,customer_group_code,first_name,last_name,phone,gender,date_of_birth'];

    foreach ($rows as [$email, $phone]) {
        $lines[] = $email.',general,John,Doe,'.$phone.',Male,1990-01-01';
    }

    Storage::disk('private')->put($import->file_path, implode("\n", $lines));

    return $import;
}

/**
 * The import fixture's bundle row as a products CSV, every option product at the given quantity.
 */
function bundleImportCsv(int $quantity, array $overrides = []): string
{
    $fixture = fopen(base_path('packages/Webkul/Admin/tests/e2e-pw/data/data-transfer/products.csv'), 'r');

    $header = fgetcsv($fixture, escape: '\\');

    while (($row = fgetcsv($fixture, escape: '\\')) !== false) {
        $product = array_combine($header, $row);

        if ($product['type'] === 'bundle') {
            break;
        }
    }

    fclose($fixture);

    $product['sku'] = 'BP-QTY-'.$quantity;
    $product['url_key'] = 'bundle-option-quantity-'.$quantity;
    $product['images'] = '';
    $product['bundle_options'] = preg_replace('/qty=\d+/', 'qty='.$quantity, $product['bundle_options']);

    $product = array_merge($product, $overrides);

    $csv = fopen('php://temp', 'r+');

    fputcsv($csv, $header, escape: '\\');
    fputcsv($csv, array_values($product), escape: '\\');

    rewind($csv);

    return stream_get_contents($csv);
}

/**
 * The import fixture's grouped row as a products CSV, associating the given products.
 */
function groupedImportCsv(string $associatedSkus): string
{
    $fixture = fopen(base_path('packages/Webkul/Admin/tests/e2e-pw/data/data-transfer/products.csv'), 'r');

    $header = fgetcsv($fixture, escape: '\\');

    while (($row = fgetcsv($fixture, escape: '\\')) !== false) {
        $product = array_combine($header, $row);

        if ($product['type'] === 'grouped') {
            break;
        }
    }

    fclose($fixture);

    $product['sku'] = 'GP-ASSOCIATED';
    $product['url_key'] = 'grouped-associated-products';
    $product['images'] = '';
    $product['associated_skus'] = $associatedSkus;

    $csv = fopen('php://temp', 'r+');

    fputcsv($csv, $header, escape: '\\');
    fputcsv($csv, array_values($product), escape: '\\');

    rewind($csv);

    return stream_get_contents($csv);
}

/**
 * A customers CSV with one row, in the wholesale group, for the given email.
 */
function customerImportCsv(string $email): string
{
    return implode("\n", [
        'email,customer_group_code,first_name,last_name,phone,date_of_birth,gender',
        $email.',wholesale,John,Doe,,1991-05-15,Male',
    ]);
}

/**
 * Two customers with the same email, the one of the current channel and the one of another, registered in either order.
 */
function customersSharingAnEmail(bool $isCurrentFirst): array
{
    $email = fake()->unique()->safeEmail();

    $channelIds = [core()->getCurrentChannel()->id, Channel::factory()->create()->id];

    $customers = collect($isCurrentFirst ? $channelIds : array_reverse($channelIds))
        ->map(fn (int $channelId): Customer => Customer::factory()->create([
            'email' => $email,
            'channel_id' => $channelId,
        ]));

    return $isCurrentFirst ? $customers->all() : $customers->reverse()->values()->all();
}

/**
 * The import fixture's first simple row as a products CSV, naming the given tax category.
 */
function taxCategoryImportCsv(string $taxCategoryName): string
{
    $fixture = fopen(base_path('packages/Webkul/Admin/tests/e2e-pw/data/data-transfer/products.csv'), 'r');

    $header = fgetcsv($fixture, escape: '\\');

    while (($row = fgetcsv($fixture, escape: '\\')) !== false) {
        $product = array_combine($header, $row);

        if ($product['type'] === 'simple') {
            break;
        }
    }

    fclose($fixture);

    $product['sku'] = 'SP-TAX-CATEGORY';
    $product['url_key'] = 'product-with-tax-category';
    $product['images'] = '';
    $product['tax_category_name'] = $taxCategoryName;

    $csv = fopen('php://temp', 'r+');

    fputcsv($csv, $header, escape: '\\');
    fputcsv($csv, array_values($product), escape: '\\');

    rewind($csv);

    return stream_get_contents($csv);
}

beforeEach(function (): void {
    Storage::fake('private');
});

// ============================================================================
// Index
// ============================================================================

it('should return the data transfer imports index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.settings.data_transfer.imports.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.data-transfer.imports.index.title'));
});

it('should deny guest access to the data transfer imports index page', function (): void {
    get(route('admin.settings.data_transfer.imports.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Create
// ============================================================================

it('should return the data transfer import create page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.settings.data_transfer.imports.create'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.data-transfer.imports.create.title'));
});

// ============================================================================
// Store
// ============================================================================

it('should store an import with a CSV file', function (): void {
    $file = UploadedFile::fake()->createWithContent('customers.csv', "email,first_name,last_name\njohn@example.com,John,Doe");

    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'customers',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => $file,
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('imports', [
        'type' => 'customers',
        'action' => 'append',
        'state' => 'pending',
    ]);
});

it('should store an import with an XML file', function (): void {
    $file = UploadedFile::fake()->createWithContent(
        'customers.xml',
        '<?xml version="1.0"?><customers><customer email="test@example.com"/></customers>'
    );

    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'customers',
        'action' => 'delete',
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 5,
        'field_separator' => ',',
        'file' => $file,
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('imports', [
        'type' => 'customers',
        'action' => 'delete',
    ]);
});

it('should accept all supported file formats', function (): void {
    $this->loginAsAdmin();

    $formats = [
        'csv' => 'text/csv',
        'xml' => 'text/xml',
        'xls' => 'application/vnd.ms-excel',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    ];

    foreach ($formats as $extension => $mimeType) {
        postJson(route('admin.settings.data_transfer.imports.store'), [
            'type' => 'products',
            'action' => 'append',
            'validation_strategy' => 'stop-on-errors',
            'allowed_errors' => 10,
            'field_separator' => ',',
            'file' => UploadedFile::fake()->create("test.{$extension}", 100, $mimeType),
        ])
            ->assertRedirect();
    }
});

it('should accept a CSV file with text/plain MIME type', function (): void {
    $file = UploadedFile::fake()->createWithContent('test.csv', "id,name\n1,Test");

    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 0,
        'field_separator' => ',',
        'file' => $file,
    ])
        ->assertRedirect()
        ->assertSessionHas('success');
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('type')
        ->assertJsonValidationErrorFor('action')
        ->assertJsonValidationErrorFor('validation_strategy')
        ->assertJsonValidationErrorFor('allowed_errors')
        ->assertJsonValidationErrorFor('field_separator')
        ->assertJsonValidationErrorFor('file');
});

it('should fail validation with an invalid file type on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => UploadedFile::fake()->create('invalid.txt', 100, 'text/plain'),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('file');
});

it('should fail validation with an invalid action on store', function (): void {
    $file = UploadedFile::fake()->createWithContent('test.csv', 'data');

    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'invalid_action',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => $file,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('action');
});

it('should fail validation with an invalid validation strategy on store', function (): void {
    $file = UploadedFile::fake()->createWithContent('test.csv', 'data');

    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'invalid_strategy',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => $file,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('validation_strategy');
});

it('should handle the process_in_queue option on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'customers',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => UploadedFile::fake()->createWithContent('queue.csv', 'data'),
        'process_in_queue' => 1,
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $queued = Import::query()->where('process_in_queue', true)->latest()->first();

    expect($queued)->not->toBeNull();
    expect($queued->process_in_queue)->toBeTrue();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'delete',
        'validation_strategy' => 'skip-errors',
        'allowed_errors' => 5,
        'field_separator' => ';',
        'file' => UploadedFile::fake()->createWithContent('no_queue.csv', 'data'),
    ])
        ->assertRedirect();

    $notQueued = Import::query()->where('type', 'products')->where('field_separator', ';')->latest()->first();

    expect($notQueued->process_in_queue)->toBeFalse();
});

it('should sanitize the filename on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.settings.data_transfer.imports.store'), [
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 10,
        'field_separator' => ',',
        'file' => UploadedFile::fake()->createWithContent('../../malicious.csv', 'data'),
    ])
        ->assertRedirect();

    $import = Import::query()->latest()->first();

    expect($import->file_path)->toContain('imports/');
    expect($import->file_path)->not()->toContain('../');
});

// ============================================================================
// Edit
// ============================================================================

it('should return the edit page for an existing import', function (): void {
    $import = createImport();

    $this->loginAsAdmin();

    get(route('admin.settings.data_transfer.imports.edit', $import->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.settings.data-transfer.imports.edit.title'));
});

// ============================================================================
// Update
// ============================================================================

it('should update an existing import with a new file', function (): void {
    $import = createImport(['file_path' => 'imports/old.csv']);

    $this->loginAsAdmin();

    putJson(route('admin.settings.data_transfer.imports.update', $import->id), [
        'type' => 'products',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 15,
        'field_separator' => ',',
        'file' => UploadedFile::fake()->createWithContent('products.csv', "sku,name\nSKU-001,Product 1"),
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $import->refresh();

    expect($import->allowed_errors)->toBe(15);
    expect($import->state)->toBe('pending');
});

it('should update an existing import without providing a new file', function (): void {
    $import = createImport(['type' => 'customers', 'file_path' => 'imports/existing.csv']);

    $this->loginAsAdmin();

    putJson(route('admin.settings.data_transfer.imports.update', $import->id), [
        'type' => 'customers',
        'action' => 'append',
        'validation_strategy' => 'stop-on-errors',
        'allowed_errors' => 20,
        'field_separator' => ',',
    ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $import->refresh();

    expect($import->allowed_errors)->toBe(20);
    expect($import->file_path)->toBe('imports/existing.csv');
});

// ============================================================================
// Delete
// ============================================================================

it('should delete an import and its file', function (): void {
    $import = createImport();

    Storage::disk('private')->put($import->file_path, 'test content');

    $this->loginAsAdmin();

    deleteJson(route('admin.settings.data_transfer.imports.delete', $import->id))
        ->assertOk()
        ->assertJsonFragment(['message' => trans('admin::app.settings.data-transfer.imports.delete-success')]);

    $this->assertDatabaseMissing('imports', ['id' => $import->id]);
});

// ============================================================================
// Import
// ============================================================================

it('should return the import page with stats', function (): void {
    $import = createImport(['type' => 'customers', 'processed_rows_count' => 0]);

    $this->loginAsAdmin();

    get(route('admin.settings.data_transfer.imports.import', $import->id))
        ->assertOk()
        ->assertSeeText($import->type);
});

// ============================================================================
// Validate
// ============================================================================

it('should validate an xls import whose sheet reports columns past the header', function (): void {
    $import = createImport([
        'type' => 'customers',
        'file_path' => 'imports/customers.xls',
    ]);

    Storage::disk('private')->put(
        $import->file_path,
        file_get_contents(base_path('packages/Webkul/Admin/tests/e2e-pw/data/data-transfer/customers.xls')),
    );

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);
});

it('should read a CSV row longer than 4096 bytes as a single row', function (): void {
    $import = createImport(['file_path' => 'imports/long-row.csv']);

    Storage::disk('private')->put($import->file_path, bundleImportCsv(1, ['description' => str_repeat('a', 5000)]));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true)
        ->assertJsonPath('import.processed_rows_count', 1)
        ->assertJsonPath('import.invalid_rows_count', 0);
});

it('should only accept a bundle row whose option quantities are at least 1', function (int $quantity, bool $isValid): void {
    $import = createImport(['file_path' => 'imports/bundle-option-quantity.csv']);

    Storage::disk('private')->put($import->file_path, bundleImportCsv($quantity));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', $isValid)
        ->assertJsonPath('import.invalid_rows_count', $isValid ? 0 : 1);
})->with([
    'quantity of 0' => [0, false],
    'quantity of 1' => [1, true],
]);

it('should report a grouped row whose associated product has no quantity as invalid', function (): void {
    $import = createImport(['file_path' => 'imports/grouped-without-quantity.csv']);

    Storage::disk('private')->put($import->file_path, groupedImportCsv('SP-001'));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', false)
        ->assertJsonPath('import.invalid_rows_count', 1);
});

it('should give an imported product the tax category its row names', function (): void {
    $taxCategory = TaxCategory::factory()->create(['name' => 'Reduced rate, books']);

    $import = createImport(['file_path' => 'imports/tax-category.csv', 'process_in_queue' => false]);

    Storage::disk('private')->put($import->file_path, taxCategoryImportCsv($taxCategory->name));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))->assertOk();

    expect((int) Product::firstWhere('sku', 'SP-TAX-CATEGORY')->tax_category_id)->toBe($taxCategory->id);
});

it('should report a product row naming an unknown tax category as invalid', function (): void {
    $import = createImport(['file_path' => 'imports/unknown-tax-category.csv']);

    Storage::disk('private')->put($import->file_path, taxCategoryImportCsv('Unknown'));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', false)
        ->assertJsonPath('import.invalid_rows_count', 1);
});

it('should report a customer row whose phone belongs to another customer', function (string $route): void {
    Customer::factory()->create(['email' => 'owner@example.com', 'phone' => '5551234567']);

    $import = createCustomersImport([
        ['taken@example.com', '5551234567'],
        ['free@example.com', '5557654321'],
    ]);

    $this->loginAsAdmin();

    getJson(route($route, $import->id))->assertOk();

    $import->refresh();

    expect($import->processed_rows_count)->toBe(2)
        ->and($import->invalid_rows_count)->toBe(1)
        ->and(json_encode($import->errors))->toContain(trans('validation.unique', ['attribute' => 'phone']));
})->with([
    'in one pass' => 'admin.settings.data_transfer.imports.validate',
    'in chunks' => 'admin.settings.data_transfer.imports.validate_chunk',
    'in the queue' => 'admin.settings.data_transfer.imports.validate_queued',
]);

it('should import the other customers when a phone is already taken and errors are skipped', function (): void {
    Customer::factory()->create(['email' => 'owner@example.com', 'phone' => '5551234567']);

    $import = createCustomersImport([
        ['taken@example.com', '5551234567'],
        ['free@example.com', '5557654321'],
    ], ['validation_strategy' => 'skip-errors']);

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))->assertOk();

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))->assertOk();

    $this->assertDatabaseHas('customers', ['email' => 'free@example.com', 'phone' => '5557654321']);

    $this->assertDatabaseMissing('customers', ['email' => 'taken@example.com']);
});

it('should accept customer rows whose phone is kept, empty or released earlier in the file', function (string $route): void {
    Customer::factory()->create(['email' => 'keeps@example.com', 'phone' => '5550000001']);
    Customer::factory()->create(['email' => 'moves@example.com', 'phone' => '5550000002']);

    $import = createCustomersImport([
        ['keeps@example.com', '5550000001'],
        ['moves@example.com', '5550000003'],
        ['takes@example.com', '5550000002'],
        ['first-empty@example.com', ''],
        ['second-empty@example.com', ''],
    ]);

    $this->loginAsAdmin();

    getJson(route($route, $import->id))->assertOk();

    expect($import->refresh()->errors)->toBeEmpty()
        ->and($import->invalid_rows_count)->toBe(0);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))->assertOk();

    $this->assertDatabaseHas('customers', ['email' => 'moves@example.com', 'phone' => '5550000003']);

    $this->assertDatabaseHas('customers', ['email' => 'takes@example.com', 'phone' => '5550000002']);
})->with([
    'in one pass' => 'admin.settings.data_transfer.imports.validate',
    'in chunks' => 'admin.settings.data_transfer.imports.validate_chunk',
    'in the queue' => 'admin.settings.data_transfer.imports.validate_queued',
]);

it('should report only the missing email of a customer row with a phone when its spreadsheet cell is null', function (string $route): void {
    $import = createCustomersImport([], ['file_path' => 'imports/customers-phone.xlsx']);

    $spreadsheet = new Spreadsheet;

    $spreadsheet->getActiveSheet()->fromArray([
        ['email', 'customer_group_code', 'first_name', 'last_name', 'phone', 'gender', 'date_of_birth'],
        [null, 'general', 'John', 'Doe', '5551234567', 'Male', '1990-01-01'],
        ['free@example.com', 'general', 'John', 'Doe', '5557654321', 'Male', '1990-01-01'],
    ]);

    (new Xlsx($spreadsheet))->save(Storage::disk('private')->path($import->file_path));

    $this->loginAsAdmin();

    getJson(route($route, $import->id))->assertOk();

    $import->refresh();

    expect($import->processed_rows_count)->toBe(2)
        ->and($import->invalid_rows_count)->toBe(1)
        ->and($import->errors)->toHaveCount(1)
        ->and($import->errors[0])->toContain(trans('validation.required', ['attribute' => 'email']));
})->with([
    'in one pass' => 'admin.settings.data_transfer.imports.validate',
    'in chunks' => 'admin.settings.data_transfer.imports.validate_chunk',
    'in the queue' => 'admin.settings.data_transfer.imports.validate_queued',
]);

it('should report a phone that the same email uses on another channel', function (bool $isCurrentFirst): void {
    [$current, $other] = customersSharingAnEmail($isCurrentFirst);

    $other->update(['phone' => '5550001111']);

    $import = createCustomersImport([[$current->email, '5550001111']]);

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))->assertOk();

    $import->refresh();

    expect($import->invalid_rows_count)->toBe(1)
        ->and(json_encode($import->errors))->toContain(trans('validation.unique', ['attribute' => 'phone']));
})->with([
    'current channel registered first' => [true],
    'current channel registered last' => [false],
]);

// ============================================================================
// Start
// ============================================================================

it('should keep the channel of an existing customer when an import updates it', function (): void {
    $customer = Customer::factory()->create([
        'channel_id' => Channel::factory()->create()->id,
    ]);

    $import = createImport([
        'type' => 'customers',
        'file_path' => 'imports/customer-update.csv',
        'process_in_queue' => false,
    ]);

    Storage::disk('private')->put($import->file_path, customerImportCsv($customer->email));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();

    $this->assertModelWise([
        Customer::class => [
            [
                'id' => $customer->id,
                'channel_id' => $customer->channel_id,
                'customer_group_id' => CustomerGroup::query()->where('code', 'wholesale')->value('id'),
            ],
        ],
    ]);
});

it('should set the current channel on an imported customer without one', function (bool $isExisting): void {
    $email = $isExisting
        ? Customer::factory()->create(['channel_id' => null])->email
        : fake()->unique()->safeEmail();

    $import = createImport([
        'type' => 'customers',
        'file_path' => 'imports/customer-without-channel.csv',
        'process_in_queue' => false,
    ]);

    Storage::disk('private')->put($import->file_path, customerImportCsv($email));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();

    $this->assertModelWise([
        Customer::class => [
            [
                'email' => $email,
                'channel_id' => core()->getCurrentChannel()->id,
            ],
        ],
    ]);
})->with([
    'new customer' => [false],
    'existing customer' => [true],
]);

it('should update the customer of the current channel when the email is on two channels', function (bool $isCurrentFirst): void {
    [$current, $other] = customersSharingAnEmail($isCurrentFirst);

    $import = createImport([
        'type' => 'customers',
        'file_path' => 'imports/customer-on-two-channels.csv',
        'process_in_queue' => false,
    ]);

    Storage::disk('private')->put($import->file_path, customerImportCsv($current->email));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();

    $this->assertModelWise([
        Customer::class => [
            [
                'id' => $current->id,
                'channel_id' => $current->channel_id,
                'customer_group_id' => CustomerGroup::query()->where('code', 'wholesale')->value('id'),
            ],
            [
                'id' => $other->id,
                'channel_id' => $other->channel_id,
                'customer_group_id' => $other->customer_group_id,
            ],
        ],
    ]);
})->with([
    'current channel registered first' => [true],
    'current channel registered last' => [false],
]);

it('should delete the customer of the current channel when the email is on two channels', function (bool $isCurrentFirst): void {
    [$current, $other] = customersSharingAnEmail($isCurrentFirst);

    $import = createImport([
        'type' => 'customers',
        'action' => 'delete',
        'file_path' => 'imports/customer-delete-on-two-channels.csv',
        'process_in_queue' => false,
    ]);

    Storage::disk('private')->put($import->file_path, customerImportCsv($current->email));

    $this->loginAsAdmin();

    getJson(route('admin.settings.data_transfer.imports.validate', $import->id))
        ->assertOk()
        ->assertJsonPath('is_valid', true);

    getJson(route('admin.settings.data_transfer.imports.start', $import->id))
        ->assertOk();

    $this->assertModelMissing($current);

    $this->assertModelExists($other);
})->with([
    'current channel registered first' => [true],
    'current channel registered last' => [false],
]);
