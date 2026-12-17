<?php

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Webkul\Attribute\Models\Attribute;
use Webkul\Category\Models\Category;
use Webkul\Core\Models\Channel;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\getJson;
use function Pest\Laravel\postJson;
use function Pest\Laravel\putJson;

/**
 * Create a category with its translation record via the factory.
 */
function createCategory(array $attributes = []): Category
{
    return Category::factory()
        ->hasTranslations()
        ->create($attributes);
}

/**
 * Get filterable attribute IDs required by the CategoryRequest validation.
 */
function filterableAttributeIds(): array
{
    return Attribute::query()->where('is_filterable', 1)->pluck('id')->toArray();
}

/**
 * Whether a category id appears anywhere in the given tree nodes.
 */
function categoryTreeHas(array $nodes, int $id): bool
{
    foreach ($nodes as $node) {
        if (
            $node['id'] === $id
            || categoryTreeHas($node['children'], $id)
        ) {
            return true;
        }
    }

    return false;
}

// ============================================================================
// Index
// ============================================================================

it('should return the category index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.categories.index'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.index.title'));
});

it('should return category listing via datagrid', function (): void {
    $category = createCategory();

    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.index'), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.category_id', $category->id);
});

it('should deny guest access to the category index page', function (): void {
    get(route('admin.catalog.categories.index'))
        ->assertRedirect(route('admin.session.create'));
});

it('should show the parent category of each category in the listing', function (): void {
    $parent = createCategory();

    $category = createCategory(['parent_id' => $parent->id]);

    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.index', [
        'filters' => ['category_id' => [$category->id]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.category_id', $category->id)
        ->assertJsonPath('records.0.parent_name', $parent->name);
});

it('should leave the parent category empty for the root category in the listing', function (): void {
    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.index', [
        'filters' => ['category_id' => [1]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.category_id', 1)
        ->assertJsonPath('records.0.parent_name', null);
});

it('should offer only parent categories as options in the parent category filter', function (): void {
    $parent = createCategory();

    $category = createCategory(['parent_id' => $parent->id]);

    $category->translate(app()->getLocale())->update(['name' => 'Child of '.$parent->name]);

    $this->loginAsAdmin();

    $column = collect(getJson(route('admin.catalog.categories.index'), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])->assertOk()->json('columns'))->firstWhere('index', 'parent_name');

    $values = collect($column['filterable_options'])->pluck('value')->all();

    expect($column['filterable_type'])->toBe('dropdown')
        ->and($column['filterable_options'])->toContain(['label' => $parent->name, 'value' => $parent->name])
        ->and($values)->not->toContain($category->name);
});

it('should search and filter the category listing by [column]', function (string $column): void {
    $parent = createCategory();

    $category = createCategory([
        'parent_id' => $parent->id,
        'position' => 9,
    ]);

    $value = match ($column) {
        'all', 'name' => $category->name,
        'parent_name' => $parent->name,
        'position' => $category->position,
        'status' => $category->status,
    };

    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.index', [
        'filters' => [$column => [$value]],
    ]), [
        'X-Requested-With' => 'XMLHttpRequest',
    ])
        ->assertOk()
        ->assertJsonPath('records.0.category_id', $category->id);
})->with([
    'search box' => 'all',
    'name' => 'name',
    'parent category' => 'parent_name',
    'position' => 'position',
    'status' => 'status',
]);

// ============================================================================
// Create
// ============================================================================

it('should return the category create page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.categories.create'))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.create.title'));
});

// ============================================================================
// Store
// ============================================================================

it('should store a new category', function (): void {
    $this->loginAsAdmin();

    $slug = fake()->unique()->slug();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => $slug,
        'name' => 'Test Category',
        'position' => 1,
        'description' => 'A test category description.',
        'attributes' => filterableAttributeIds(),
        'logo_path' => [UploadedFile::fake()->image('logo.png')],
        'banner_path' => [UploadedFile::fake()->image('banner.png')],
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    $this->assertDatabaseHas('category_translations', [
        'slug' => $slug,
        'name' => 'Test Category',
    ]);
});

it('should store a category without images', function (): void {
    $this->loginAsAdmin();

    $slug = fake()->unique()->slug();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => $slug,
        'name' => 'No Images Category',
        'position' => 2,
        'attributes' => filterableAttributeIds(),
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    $this->assertDatabaseHas('category_translations', [
        'slug' => $slug,
        'name' => 'No Images Category',
    ]);
});

it('should store a category with display_mode products_only without requiring description', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => fake()->unique()->slug(),
        'name' => 'Products Only',
        'position' => 1,
        'display_mode' => 'products_only',
        'attributes' => filterableAttributeIds(),
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));
});

it('should fail validation when required fields are missing on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('name')
        ->assertJsonValidationErrorFor('slug')
        ->assertJsonValidationErrorFor('position')
        ->assertJsonValidationErrorFor('attributes');
});

it('should fail validation when description is missing for products_and_description display mode', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'display_mode' => 'products_and_description',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('description');
});

it('should fail validation when description is missing for description_only display mode', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'display_mode' => 'description_only',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('description');
});

it('should fail validation when slug is already taken', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => 'root',
        'name' => 'Duplicate Slug',
        'position' => 1,
        'attributes' => filterableAttributeIds(),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('slug');
});

it('should refuse a slug longer than the slug column holds on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => str_repeat('a', 256),
        'name' => 'Long Slug',
        'position' => 1,
        'attributes' => filterableAttributeIds(),
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['slug']);
});

it('should refuse a slug that is not a slug on store', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => 'casual wear/sale',
        'name' => 'Not A Slug',
        'position' => 1,
        'attributes' => filterableAttributeIds(),
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors(['slug']);

    $this->assertDatabaseMissing('category_translations', ['slug' => 'casual wear/sale']);
});

it('should fail validation when logo_path is not an array of images', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'logo_path' => fake()->word(),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('logo_path');
});

it('should name the logo and banner by their labels when they are not images', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'logo_path' => ['image_0' => UploadedFile::fake()->image('logo.php')],
        'banner_path' => ['image_0' => UploadedFile::fake()->image('banner.php')],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'logo_path.image_0' => 'The Logo field',
            'banner_path.image_0' => 'The Banner field',
        ]);
});

it('should fail validation when image files have invalid extensions', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => fake()->unique()->slug(),
        'name' => 'Bad Images',
        'position' => 1,
        'attributes' => filterableAttributeIds(),
        'logo_path' => [UploadedFile::fake()->image('logo.php')],
        'banner_path' => [UploadedFile::fake()->image('banner.js')],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('logo_path.0')
        ->assertJsonValidationErrorFor('banner_path.0');
});

it('should dispatch events when storing a category', function (): void {
    Event::fake();

    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.store'), [
        'slug' => fake()->unique()->slug(),
        'name' => 'Event Category',
        'position' => 1,
        'attributes' => filterableAttributeIds(),
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    Event::assertDispatched('catalog.category.create.before');
    Event::assertDispatched('catalog.category.create.after');
});

// ============================================================================
// Edit
// ============================================================================

it('should return the category edit page', function (): void {
    $category = createCategory();

    $this->loginAsAdmin();

    get(route('admin.catalog.categories.edit', $category->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.edit.title'));
});

it('should return 404 for a non-existent category edit page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.catalog.categories.edit', 99999))
        ->assertNotFound();
});

// ============================================================================
// Update
// ============================================================================

it('should update a category', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => 'Updated Name',
            'description' => 'Updated description.',
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 3,
        'logo_path' => [UploadedFile::fake()->image('logo.png')],
        'banner_path' => [UploadedFile::fake()->image('banner.png')],
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    $this->assertDatabaseHas('category_translations', [
        'category_id' => $category->id,
        'name' => 'Updated Name',
        'description' => 'Updated description.',
    ]);
});

it('should disable visible in menu when status is set to zero on update', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => $category->name,
            'description' => $category->description ?? 'Test description.',
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
        'status' => 0,
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    expect($category->refresh()->status)->toBeFalse();
});

it('should enable visible in menu when status is set to one on update', function (): void {
    $category = createCategory();

    $category->update(['status' => false]);

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => $category->name,
            'description' => $category->description ?? 'Test description.',
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
        'status' => 1,
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    expect($category->refresh()->status)->toBeTrue();
});

it('should fail validation when required fields are missing on update', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor($localeCode.'.name')
        ->assertJsonValidationErrorFor($localeCode.'.slug')
        ->assertJsonValidationErrorFor('position')
        ->assertJsonValidationErrorFor('attributes');
});

it('should refuse a slug longer than the slug column holds on update', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => 'Long Slug',
            'slug' => str_repeat('a', 256),
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
    ])
        ->assertUnprocessable()
        ->assertOnlyJsonValidationErrors([$localeCode.'.slug'])
        ->assertJsonValidationErrors([
            $localeCode.'.slug' => trans('validation.max.string', [
                'attribute' => trans('admin::app.catalog.categories.edit.slug'),
                'max' => 255,
            ]),
        ]);
});

it('should keep a name longer than 255 characters in full, since the name column is text', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $name = str_repeat('Casual Wear ', 30);

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => $name,
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    $this->assertDatabaseHas('category_translations', [
        'category_id' => $category->id,
        'locale' => $localeCode,
        'name' => trim($name),
    ]);
});

it('should fail validation when description is missing for products_and_description on update', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        'display_mode' => 'products_and_description',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor($localeCode.'.description');
});

it('should fail validation when image files have invalid extensions on update', function (): void {
    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => 'Test',
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
        'logo_path' => [UploadedFile::fake()->image('logo.py')],
        'banner_path' => [UploadedFile::fake()->image('banner.js')],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('logo_path.0')
        ->assertJsonValidationErrorFor('banner_path.0');
});

it('should dispatch events when updating a category', function (): void {
    Event::fake();

    $category = createCategory();

    $localeCode = core()->getRequestedLocaleCode();

    $this->loginAsAdmin();

    putJson(route('admin.catalog.categories.update', $category->id), [
        $localeCode => [
            'name' => 'Updated',
            'slug' => $category->slug,
        ],
        'locale' => $localeCode,
        'attributes' => filterableAttributeIds(),
        'position' => 1,
    ])
        ->assertRedirect(route('admin.catalog.categories.index'));

    Event::assertDispatched('catalog.category.update.before');
    Event::assertDispatched('catalog.category.update.after');
});

// ============================================================================
// Destroy
// ============================================================================

it('should delete a category', function (): void {
    $category = createCategory();

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.categories.delete', $category->id))
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.delete-success'));

    $this->assertDatabaseMissing('categories', ['id' => $category->id]);
});

it('should not delete the root category', function (): void {
    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.categories.delete', 1))
        ->assertBadRequest()
        ->assertSeeText(trans('admin::app.catalog.categories.delete-category-root'));

    $this->assertDatabaseHas('categories', ['id' => 1]);
});

it('should not delete a channel root category', function (): void {
    $rootCategory = Category::factory()->hasTranslations()->create(['parent_id' => null]);

    Channel::factory()->create(['root_category_id' => $rootCategory->id]);

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.categories.delete', $rootCategory->id))
        ->assertBadRequest()
        ->assertSeeText(trans('admin::app.catalog.categories.delete-category-root'));

    $this->assertDatabaseHas('categories', ['id' => $rootCategory->id]);
});

it('should return 404 when deleting a non-existent category', function (): void {
    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.categories.delete', 99999))
        ->assertNotFound();
});

it('should dispatch events when deleting a category', function (): void {
    Event::fake();

    $category = createCategory();

    $this->loginAsAdmin();

    deleteJson(route('admin.catalog.categories.delete', $category->id))
        ->assertOk();

    Event::assertDispatched('catalog.category.delete.before');
    Event::assertDispatched('catalog.category.delete.after');
});

// ============================================================================
// Mass Delete
// ============================================================================

it('should mass delete categories', function (): void {
    $categories = Category::factory()->count(3)->hasTranslations()->create();

    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_delete'), [
        'indices' => $categories->pluck('id')->toArray(),
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.delete-success'));

    foreach ($categories as $category) {
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }
});

it('should reject mass delete when root category is included', function (): void {
    $category = createCategory();

    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_delete'), [
        'indices' => [1, $category->id],
    ])
        ->assertBadRequest()
        ->assertSeeText(trans('admin::app.catalog.categories.delete-category-root'));

    $this->assertDatabaseHas('categories', ['id' => 1]);
    $this->assertDatabaseHas('categories', ['id' => $category->id]);
});

it('should fail mass delete validation when indices are missing', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_delete'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('indices');
});

// ============================================================================
// Mass Update
// ============================================================================

it('should mass update category status to active', function (): void {
    $categories = Category::factory()->count(3)->inactive()->hasTranslations()->create();

    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_update'), [
        'indices' => $categories->pluck('id')->toArray(),
        'value' => 1,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.update-success'));

    foreach ($categories as $category) {
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'status' => 1,
        ]);
    }
});

it('should mass update category status to inactive', function (): void {
    $categories = Category::factory()->count(3)->hasTranslations()->create(['status' => 1]);

    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_update'), [
        'indices' => $categories->pluck('id')->toArray(),
        'value' => 0,
    ])
        ->assertOk()
        ->assertSeeText(trans('admin::app.catalog.categories.update-success'));

    foreach ($categories as $category) {
        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'status' => 0,
        ]);
    }
});

it('should fail mass update validation when indices or value are missing', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.catalog.categories.mass_update'))
        ->assertUnprocessable()
        ->assertJsonValidationErrorFor('indices')
        ->assertJsonValidationErrorFor('value');
});

// ============================================================================
// Search
// ============================================================================

it('should search categories by name', function (): void {
    $category = createCategory();

    $this->loginAsAdmin();

    $ids = getJson(route('admin.catalog.categories.search', [
        'query' => $category->name,
    ]))
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toContain($category->id);
});

it('should find a category by name when another one matches the same query', function (): void {
    $category = createCategory();

    $sameName = createCategory();

    $sameName->translations()->update(['name' => $category->name]);

    $this->loginAsAdmin();

    $ids = getJson(route('admin.catalog.categories.search', [
        'query' => $category->name,
    ]))
        ->assertOk()
        ->json('data.*.id');

    expect($ids)->toContain($category->id)
        ->and($ids)->toContain($sameName->id);
});

it('should return empty results for non-matching search query', function (): void {
    $this->loginAsAdmin();

    getJson(route('admin.catalog.categories.search', [
        'query' => 'nonexistent_category_xyz_99999',
    ]))
        ->assertOk()
        ->assertJsonPath('total', 0);
});

// ============================================================================
// Tree
// ============================================================================

it('should return the category tree', function (): void {
    $parent = createCategory();

    $child = createCategory(['parent_id' => $parent->id]);

    $this->loginAsAdmin();

    $tree = getJson(route('admin.catalog.categories.tree'))
        ->assertOk()
        ->json('data');

    expect(categoryTreeHas($tree, $parent->id))->toBeTrue()
        ->and(categoryTreeHas($tree, $child->id))->toBeTrue()
        ->and(collect($tree)->pluck('id'))->not->toContain($child->id);
});
