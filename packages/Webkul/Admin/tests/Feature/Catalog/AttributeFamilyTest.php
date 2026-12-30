<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Models\Attribute;
use Webkul\Attribute\Models\AttributeFamily;
use Webkul\Core\Models\Locale;
use Webkul\Product\Models\Product;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * The attribute groups payload of a family, keyed by group id as the editor sends it.
 */
function buildGroupsPayloadFromFamily(AttributeFamily $family): array
{
    $family->loadMissing('attribute_groups.custom_attributes');

    $payload = [];

    foreach ($family->attribute_groups as $group) {
        $attributes = $group->custom_attributes->map(fn ($attr, $index): array => [
            'id' => (string) $attr->id,
            'position' => (string) ($index + 1),
        ])->values()->toArray();

        $payload[(string) $group->id] = [
            'code' => $group->code,
            'admin_name' => $group->admin_name,
            'position' => (string) $group->position,
            'column' => (string) $group->column,
            'is_user_defined' => $group->is_user_defined,
            'custom_attributes' => $attributes,
        ];
    }

    return $payload;
}

/**
 * Build a full store/update payload using the default family as template.
 *
 * @return array<string, mixed[]|string>
 */
function buildDefaultFamilyPayload(string $code, string $name): array
{
    $defaultFamily = AttributeFamily::with('attribute_groups.custom_attributes')
        ->where('code', 'default')
        ->first();

    $groups = buildGroupsPayloadFromFamily($defaultFamily);

    return [
        'code' => $code,
        'name' => $name,
        'attribute_groups' => $groups,
    ];
}

// ============================================================================
// Index
// ============================================================================

it('should return the attribute family index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.families.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.families.index.title'))
        ->assertSeeText(trans('admin::app.catalog.families.index.add'));
});

it('should return attribute family listing via datagrid', function (): void {
    $family = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    getJson(route('admin.catalog.families.index'), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.id', $family->id)
        ->assertJsonPath('records.0.code', $family->code);
});

it('should deny guest access to the attribute family index page', function (): void {
    get(route('admin.catalog.families.index'))
        ->assertRedirect(route('admin.session.create'));
});

// ============================================================================
// Create
// ============================================================================

it('should return the attribute family create page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.families.create'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.families.create.title'))
        ->assertSeeText(trans('admin::app.catalog.families.create.back-btn'));
});

// ============================================================================
// Store
// ============================================================================

it('should store a new attribute family with all default groups and attributes', function (): void {
    $this->loginAsAdmin();

    $code = fake()->unique()->lexify('family_??????????');
    $payload = buildDefaultFamilyPayload($code, 'Test Family');

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    $family = AttributeFamily::with('attribute_groups.custom_attributes')
        ->where('code', $code)
        ->first();

    expect($family)->not->toBeNull();
    expect($family->name)->toBe('Test Family');
    expect($family->attribute_groups)->toHaveCount(8);

    $general = $family->attribute_groups->where('code', 'general')->first();

    expect($general)->not->toBeNull();
    expect($general->custom_attributes->pluck('code')->toArray())->toContain('sku', 'name');
});

it('should store a family with groups in both columns', function (): void {
    $this->loginAsAdmin();

    $code = fake()->unique()->lexify('family_??????????');
    $payload = buildDefaultFamilyPayload($code, 'Two-Column Family');

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    $family = AttributeFamily::with('attribute_groups')->where('code', $code)->first();
    $columns = $family->attribute_groups->pluck('column')->unique()->sort()->values()->toArray();

    expect($columns)->toBe([1, 2]);
});

it('should store a family with all default groups plus an extra custom group', function (): void {
    $this->loginAsAdmin();

    $code = fake()->unique()->lexify('family_??????????');
    $payload = buildDefaultFamilyPayload($code, 'Extended Family');

    $customAttribute = Attribute::factory()->create(['type' => 'text']);

    $payload['attribute_groups']['group_1_0'] = [
        'code' => 'custom_info',
        'admin_name' => 'Custom Info',
        'position' => '99',
        'column' => '2',
        'is_user_defined' => 1,
        'custom_attributes' => [
            ['id' => (string) $customAttribute->id, 'position' => '1'],
        ],
    ];

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    $family = AttributeFamily::with('attribute_groups.custom_attributes')
        ->where('code', $code)
        ->first();

    expect($family->attribute_groups)->toHaveCount(9);

    $customGroup = $family->attribute_groups->where('code', 'custom_info')->first();

    expect($customGroup)->not->toBeNull();
    expect($customGroup->custom_attributes)->toHaveCount(1);
    expect($customGroup->custom_attributes->first()->id)->toBe($customAttribute->id);
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.families.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code')
        ->assertJsonValidationErrorFor('name');
});

it('should fail validation when code starts with a number', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.families.store'), [
        'code' => '123invalid',
        'name' => 'Invalid Code',
        'attribute_groups' => [
            '1' => ['code' => 'general', 'admin_name' => 'General', 'column' => '1', 'position' => '1'],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code');
});

it('should fail validation when code already exists on store', function (): void {
    $existing = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    postJson(route('admin.catalog.families.store'), [
        'code' => $existing->code,
        'name' => 'Duplicate',
        'attribute_groups' => [
            '1' => ['code' => 'general', 'admin_name' => 'General', 'column' => '1', 'position' => '1'],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code');
});

it('should fail validation when attribute group column is invalid', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.families.store'), [
        'code' => fake()->unique()->lexify('family_??????????'),
        'name' => 'Invalid Column',
        'attribute_groups' => [
            '1' => ['code' => 'general', 'admin_name' => 'General', 'column' => '5', 'position' => '1'],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('attribute_groups.1.column');
});

it('should fail validation when attribute group name is missing', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.families.store'), [
        'code' => fake()->unique()->lexify('family_??????????'),
        'name' => 'Missing Group Name',
        'attribute_groups' => [
            '1' => ['code' => 'general', 'column' => '1', 'position' => '1'],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('attribute_groups.1.admin_name');
});

it('should dispatch events when storing a family', function (): void {
    Event::fake();

    $this->loginAsAdmin();

    $payload = buildDefaultFamilyPayload(
        fake()->unique()->lexify('family_??????????'),
        'Event Family',
    );

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    Event::assertDispatched('catalog.attribute_family.create.before');
    Event::assertDispatched('catalog.attribute_family.create.after');
});

// ============================================================================
// Edit
// ============================================================================

it('should return the attribute family edit page with all groups', function (): void {
    $this->loginAsAdmin();

    $defaultFamily = AttributeFamily::query()->where('code', 'default')->first();

    get(route('admin.catalog.families.edit', $defaultFamily->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.families.edit.title'))
        ->assertSeeText('General')
        ->assertSeeText('Price')
        ->assertSeeText('Shipping')
        ->assertSeeText('Description')
        ->assertSeeText('Meta Description')
        ->assertSeeText('Settings');
});

it('should return 404 for a non-existent family edit page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.families.edit', 99999))
        ->assertNotFound();
});

// ============================================================================
// Update
// ============================================================================

it('should update a family name while preserving all groups and attributes', function (): void {
    $this->loginAsAdmin();

    $defaultFamily = AttributeFamily::query()->where('code', 'default')->first();
    $originalGroupCount = $defaultFamily->attribute_groups()->count();

    $payload = buildGroupsPayloadFromFamily($defaultFamily);

    putJson(route('admin.catalog.families.update', $defaultFamily->id), [
        'code' => $defaultFamily->code,
        'name' => 'Default Updated',
        'attribute_groups' => $payload,
    ])
        ->assertRedirectToRoute('admin.catalog.families.index');

    $this->assertDatabaseHas('attribute_families', [
        'id' => $defaultFamily->id,
        'name' => 'Default Updated',
    ]);

    expect($defaultFamily->fresh()->attribute_groups()->count())->toBe($originalGroupCount);
});

it('should add a new group to an existing family during update', function (): void {
    $this->loginAsAdmin();

    $defaultFamily = AttributeFamily::query()->where('code', 'default')->first();
    $originalGroupCount = $defaultFamily->attribute_groups()->count();

    $payload = buildGroupsPayloadFromFamily($defaultFamily);

    $payload['group_1_new'] = [
        'code' => 'custom_section',
        'admin_name' => 'Custom Section',
        'column' => '2',
        'position' => '99',
        'is_user_defined' => 1,
    ];

    putJson(route('admin.catalog.families.update', $defaultFamily->id), [
        'code' => $defaultFamily->code,
        'name' => $defaultFamily->name,
        'attribute_groups' => $payload,
    ])
        ->assertRedirectToRoute('admin.catalog.families.index');

    expect($defaultFamily->fresh()->attribute_groups()->count())->toBe($originalGroupCount + 1);

    $this->assertDatabaseHas('attribute_groups', [
        'attribute_family_id' => $defaultFamily->id,
        'code' => 'custom_section',
    ]);
});

it('should remove a user-defined group when omitted from update payload', function (): void {
    $this->loginAsAdmin();

    $code = fake()->unique()->lexify('family_??????????');
    $payload = buildDefaultFamilyPayload($code, 'Removable Groups');

    $payload['attribute_groups']['group_1_0'] = [
        'code' => 'keep_me', 'admin_name' => 'Keep Me', 'column' => '1', 'position' => '90',
        'is_user_defined' => 1,
    ];
    $payload['attribute_groups']['group_2_0'] = [
        'code' => 'remove_me', 'admin_name' => 'Remove Me', 'column' => '2', 'position' => '91',
        'is_user_defined' => 1,
    ];

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    $family = AttributeFamily::with('attribute_groups')->where('code', $code)->first();

    expect($family->attribute_groups)->toHaveCount(10);

    $keepGroup = $family->attribute_groups->where('code', 'keep_me')->first();
    $removeGroup = $family->attribute_groups->where('code', 'remove_me')->first();

    $updatePayload = buildGroupsPayloadFromFamily($family);
    unset($updatePayload[(string) $removeGroup->id]);

    putJson(route('admin.catalog.families.update', $family->id), [
        'code' => $family->code,
        'name' => $family->name,
        'attribute_groups' => $updatePayload,
    ])
        ->assertRedirectToRoute('admin.catalog.families.index');

    expect($family->fresh()->attribute_groups()->count())->toBe(9);

    $this->assertDatabaseMissing('attribute_groups', ['id' => $removeGroup->id]);
    $this->assertDatabaseHas('attribute_groups', ['id' => $keepGroup->id]);
});

it('should fail validation when required fields are missing on update', function (): void {
    $family = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.families.update', $family->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code')
        ->assertJsonValidationErrorFor('name');
});

it('should allow updating a family with its own code', function (): void {
    $this->loginAsAdmin();

    $defaultFamily = AttributeFamily::query()->where('code', 'default')->first();
    $payload = buildGroupsPayloadFromFamily($defaultFamily);

    putJson(route('admin.catalog.families.update', $defaultFamily->id), [
        'code' => $defaultFamily->code,
        'name' => $defaultFamily->name,
        'attribute_groups' => $payload,
    ])
        ->assertRedirectToRoute('admin.catalog.families.index');
});

it('should keep the code of an attribute family unchanged on update', function (): void {
    $family = AttributeFamily::factory()->create();

    $defaultFamily = AttributeFamily::query()->where('code', AttributeFamily::DEFAULT_CODE)->firstOrFail();

    $this->loginAsAdmin();

    foreach ([$family, $defaultFamily] as $attributeFamily) {
        putJson(route('admin.catalog.families.update', $attributeFamily->id), [
            'code' => 'submitted_code_'.$attributeFamily->id,
            'name' => $attributeFamily->name,
            'attribute_groups' => buildGroupsPayloadFromFamily($attributeFamily),
        ])
            ->assertRedirectToRoute('admin.catalog.families.index');

        $this->assertDatabaseHas('attribute_families', [
            'id' => $attributeFamily->id,
            'code' => $attributeFamily->code,
        ]);
    }
});

it('should fail validation when code conflicts with another family on update', function (): void {
    $familyA = AttributeFamily::factory()->create();
    $familyB = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.families.update', $familyB->id), [
        'code' => $familyA->code,
        'name' => 'Conflict',
        'attribute_groups' => [
            'group_1' => [
                'code' => 'general', 'admin_name' => 'General', 'column' => '1', 'position' => '1',
                'is_user_defined' => 1,
            ],
        ],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('code');
});

it('should dispatch events when updating a family', function (): void {
    Event::fake();

    $this->loginAsAdmin();

    $defaultFamily = AttributeFamily::query()->where('code', 'default')->first();
    $payload = buildGroupsPayloadFromFamily($defaultFamily);

    putJson(route('admin.catalog.families.update', $defaultFamily->id), [
        'code' => $defaultFamily->code,
        'name' => 'Updated',
        'attribute_groups' => $payload,
    ])
        ->assertRedirectToRoute('admin.catalog.families.index');

    Event::assertDispatched('catalog.attribute_family.update.before');
    Event::assertDispatched('catalog.attribute_family.update.after');
});

// ============================================================================
// Group Names By Locale
// ============================================================================

it('should store a group with its name in each locale', function (): void {
    $this->loginAsAdmin();

    $locale = Locale::factory()->create();

    $code = fake()->unique()->lexify('family_??????????');

    $payload = buildDefaultFamilyPayload($code, 'Localized Family');

    $payload['attribute_groups']['group_1_0'] = [
        'code' => 'custom_info',
        'admin_name' => 'Custom Info',
        'position' => '99',
        'column' => '1',
        'en' => ['name' => 'Custom Information'],
        $locale->code => ['name' => 'Informations personnalisées'],
    ];

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertRedirectToRoute('admin.catalog.families.index');

    $group = AttributeFamily::query()->where('code', $code)->first()
        ->attribute_groups->firstWhere('code', 'custom_info');

    expect($group->admin_name)->toBe('Custom Info')
        ->and($group->translate('en')->name)->toBe('Custom Information')
        ->and($group->translate($locale->code)->name)->toBe('Informations personnalisées');
});

it('should change one locale of a group name on update and keep the others', function (): void {
    $this->loginAsAdmin();

    $locale = Locale::factory()->create();

    $family = AttributeFamily::factory()->create();

    $group = $family->attribute_groups()->create([
        'code' => 'custom_info',
        'admin_name' => 'Custom Info',
        'column' => 1,
        'position' => 1,
        'en' => ['name' => 'Custom Information'],
        $locale->code => ['name' => 'Informations'],
    ]);

    putJson(route('admin.catalog.families.update', $family->id), [
        'code' => $family->code,
        'name' => $family->name,
        'attribute_groups' => [
            (string) $group->id => [
                'code' => 'custom_info',
                'admin_name' => 'Custom Info',
                'position' => '1',
                'column' => '1',
                'en' => ['name' => 'Custom Information'],
                $locale->code => ['name' => 'Informations personnalisées'],
            ],
        ],
    ])->assertRedirectToRoute('admin.catalog.families.index');

    $group->refresh();

    expect($group->translate('en')->name)->toBe('Custom Information')
        ->and($group->translate($locale->code)->name)->toBe('Informations personnalisées');
});

it('should name a group in the current locale, falling back to the default locale', function (): void {
    $translated = Locale::factory()->create();

    $untranslated = Locale::factory()->create();

    $group = AttributeFamily::factory()->create()->attribute_groups()->create([
        'code' => 'custom_info',
        'admin_name' => 'Custom Info',
        'column' => 1,
        'position' => 1,
        'en' => ['name' => 'Custom Information'],
        $translated->code => ['name' => 'Informations'],
    ]);

    app()->setLocale($translated->code);

    expect($group->fresh()->name)->toBe('Informations');

    app()->setLocale($untranslated->code);

    expect($group->fresh()->name)->toBe('Custom Information');
});

it('should refuse a group name in a locale that is longer than the column holds', function (): void {
    $this->loginAsAdmin();

    $payload = buildDefaultFamilyPayload(fake()->unique()->lexify('family_??????????'), 'Long Name');

    $groupId = array_key_first($payload['attribute_groups']);

    $payload['attribute_groups'][$groupId]['en'] = ['name' => str_repeat('a', 65536)];

    postJson(route('admin.catalog.families.store'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor("attribute_groups.{$groupId}.en.name");
});

it('should hand the edit screen each group with its names by locale', function (): void {
    $this->loginAsAdmin();

    $family = AttributeFamily::factory()->create();

    $family->attribute_groups()->create([
        'code' => 'custom_info',
        'admin_name' => 'Custom Info',
        'column' => 1,
        'position' => 1,
        'en' => ['name' => 'Custom Information'],
    ]);

    get(route('admin.catalog.families.edit', $family->id))
        ->assertOk()
        ->assertSee('"admin_name":"Custom Info"', false)
        ->assertSee('"names":{"en":"Custom Information"}', false);
});

it('should head a product section with the group name of the current locale', function (): void {
    $this->loginAsAdmin();

    $product = $this->createSimpleProduct();

    $group = $product->attribute_family->attribute_groups->firstWhere('code', 'general');

    $group->update(['en' => ['name' => 'Localized General Heading']]);

    get(route('admin.catalog.products.edit', $product->id))
        ->assertOk()
        ->assertSeeText('Localized General Heading');
});

// ============================================================================
// Destroy
// ============================================================================

it('should delete an attribute family', function (): void {
    $family = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.families.delete', $family->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.families.delete-success'));

    $this->assertDatabaseMissing('attribute_families', [
        'id' => $family->id,
    ]);
});

it('should not delete a family that has associated products', function (): void {
    $family = AttributeFamily::factory()->create();

    Product::factory()->create([
        'attribute_family_id' => $family->id,
    ]);

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.families.delete', $family->id))
        ->assertBadRequest()
        ->assertSeeText(trans('admin::app.catalog.families.attribute-product-error'));

    $this->assertDatabaseHas('attribute_families', [
        'id' => $family->id,
    ]);
});

it('should return 404 when deleting a non-existent family', function (): void {
    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.families.delete', 99999))
        ->assertNotFound();
});

it('should dispatch events when deleting a family', function (): void {
    Event::fake();

    $family = AttributeFamily::factory()->create();

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.families.delete', $family->id))
        ->assertOk();

    Event::assertDispatched('catalog.attribute_family.delete.before');
    Event::assertDispatched('catalog.attribute_family.delete.after');
});

it('should refuse to delete the default attribute family', function (): void {
    $attributeFamily = AttributeFamily::query()
        ->where('code', AttributeFamily::DEFAULT_CODE)
        ->firstOrFail();

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.families.delete', $attributeFamily->id))
        ->assertBadRequest()
        ->assertJsonPath('message', trans('admin::app.catalog.families.default-delete-error'));

    $this->assertDatabaseHas('attribute_families', ['id' => $attributeFamily->id]);
});

it('should still open the create family screen when the default family is missing', function (): void {
    AttributeFamily::factory()->create();

    AttributeFamily::query()
        ->where('code', AttributeFamily::DEFAULT_CODE)
        ->update(['code' => fake()->unique()->lexify('family_??????????')]);

    $this->loginAsAdmin();

    get(route('admin.catalog.families.create'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.families.create.title'));
});

// ============================================================================
// Compatibility With v2.5.1
// ============================================================================

it('should store a group posted with a name and no admin name, as the form posted it before groups were translated', function (): void {
    $this->loginAsAdmin();

    $code = fake()->unique()->lexify('family_??????????');

    postJson(route('admin.catalog.families.store'), [
        'code' => $code,
        'name' => 'Legacy Family',
        'attribute_groups' => [
            'group_0' => ['code' => 'legacy_info', 'name' => 'Legacy Info', 'column' => '1', 'position' => '1'],
        ],
    ])->assertRedirectToRoute('admin.catalog.families.index');

    $group = AttributeFamily::query()->where('code', $code)->first()
        ->attribute_groups->firstWhere('code', 'legacy_info');

    expect($group->admin_name)->toBe('Legacy Info')
        ->and($group->name)->toBe('Legacy Info');

    $this->assertDatabaseHas('attribute_groups', [
        'id' => $group->id,
        'name' => 'Legacy Info',
        'admin_name' => 'Legacy Info',
    ]);
});

it('should keep the name column holding the admin name when a group is renamed', function (): void {
    $family = AttributeFamily::factory()->create();

    $group = $family->attribute_groups()->create(['code' => 'renamed', 'admin_name' => 'Before', 'column' => 1, 'position' => 1]);

    $group->update(['admin_name' => 'After']);

    $this->assertDatabaseHas('attribute_groups', ['id' => $group->id, 'name' => 'After', 'admin_name' => 'After']);
});

it('should read a group written with only a name, and name it in a locale it has no translation in', function (): void {
    $family = AttributeFamily::factory()->create();

    $id = DB::table('attribute_groups')->insertGetId([
        'code' => 'raw_group',
        'name' => 'Raw Group',
        'column' => 1,
        'position' => 1,
        'attribute_family_id' => $family->id,
    ]);

    $group = $family->attribute_groups()->find($id);

    expect($group->admin_name)->toBe('Raw Group')
        ->and($group->name)->toBe('Raw Group')
        ->and($group->toArray()['name'])->toBe('Raw Group');
});
