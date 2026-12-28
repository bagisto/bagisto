<?php

use Illuminate\Http\UploadedFile;
use Webkul\Category\Models\Category;
use Webkul\Core\Models\Channel;
use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\Models\Section;
use Webkul\Theme\SectionSchema;

use function Pest\Laravel\deleteJson;
use function Pest\Laravel\get;
use function Pest\Laravel\postJson;

/**
 * A channel with no footer yet, so the single footer rule can be exercised from a known
 * starting point rather than whatever the seeder left behind.
 */
function channelWithoutFooter(): Channel
{
    $channel = core()->getDefaultChannel();

    Section::query()->where('type', SectionTypeEnum::FOOTER_LINKS->value)->get()->each->delete();

    return $channel;
}

/**
 * One filter a section type offers, found by the key it is stored under rather than by where it
 * happens to sit in the schema.
 */
function sectionFilterKey(string $type, string $key): array
{
    $filters = collect(app(SectionSchema::class)->all()[$type])->firstWhere('key', 'filters');

    $filter = collect($filters['keys'] ?? [])->firstWhere('value', $key);

    expect($filter)->not->toBeNull("{$type} offers no {$key} filter");

    return $filter;
}

// ============================================================================
// Index
// ============================================================================

it('should return the section index page', function (): void {
    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->assertOk()
        ->assertSeeText(trans('admin::app.components.layouts.sidebar.sections'))
        ->assertSeeText(trans('admin::app.appearance.sections.index.create-btn'));
});

// ============================================================================
// Store
// ============================================================================

it('should fail the validation with errors when certain field not provided when store the section', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.store', ['code' => core()->getDefaultChannel()->theme]))
        ->assertJsonValidationErrorFor('name')
        ->assertJsonValidationErrorFor('type')
        ->assertUnprocessable();
});

it('should fail the validation with errors when correct type not provided when store the section', function (): void {
    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.store', ['code' => core()->getDefaultChannel()->theme]), [
        'type' => 'INVALID_TYPE',
    ])
        ->assertJsonValidationErrorFor('name')
        ->assertJsonValidationErrorFor('type')
        ->assertUnprocessable();
});

it('should store a newly created section', function (): void {
    $this->loginAsAdmin();

    $response = postJson(route('admin.appearance.sections.store', ['code' => core()->getDefaultChannel()->theme]), [
        'type' => $type = fake()->randomElement([
            SectionTypeEnum::PRODUCT_CAROUSEL->value,
            SectionTypeEnum::CATEGORY_CAROUSEL->value,
            SectionTypeEnum::IMAGE_CAROUSEL->value,
        ]),
        'name' => $name = fake()->name(),
    ])
        ->assertOk()
        ->assertJsonPath('section.name', $name)
        ->assertJsonPath('section.type', $type);

    $channelId = core()->getDefaultChannel()->id;

    $themeCode = core()->getDefaultChannel()->theme;

    $this->assertModelWise([
        Section::class => [
            [
                'id' => $response->json('section.id'),
                'type' => $type,
                'name' => $name,
                'channel_id' => $channelId,
                'theme_code' => $themeCode,
            ],
        ],
    ]);
});

// ============================================================================
// Update
// ============================================================================

it('should fail the validation with errors when correct type not provided when update the section', function (): void {
    $section = Section::factory()->create();

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id))
        ->assertJsonValidationErrorFor('name')
        ->assertJsonValidationErrorFor('sort_order')
        ->assertJsonValidationErrorFor('type')
        ->assertJsonValidationErrorFor('channel_id')
        ->assertJsonValidationErrorFor('theme_code')
        ->assertUnprocessable();
});

it('should update the sections', function (): void {
    $section = Section::factory()->create();

    $data = [];

    switch ($section->type) {
        case SectionTypeEnum::PRODUCT_CAROUSEL->value:
            $data[app()->getLocale()] = [
                'options' => [
                    'title' => fake()->title(),
                    'filters' => [
                        'sort' => 'name-desc',
                        'limit' => '12',
                        'new' => '1',
                    ],
                ],
            ];

            break;

        case SectionTypeEnum::CATEGORY_CAROUSEL->value:
            $data[app()->getLocale()] = [
                'options' => [
                    'title' => fake()->title(),
                    'filters' => [
                        'sort' => 'desc',
                        'limit' => '10',
                        'parent_id' => '1',
                    ],
                ],
            ];

            break;

        case SectionTypeEnum::IMAGE_CAROUSEL->value:
            $data[app()->getLocale()] = [
                'options' => [
                    [
                        'title' => fake()->title(),
                        'link' => fake()->url(),
                        'image' => UploadedFile::fake()->image(fake()->word().'.png', 640, 480, 'png'),
                    ],
                ],
            ];

            break;

        case SectionTypeEnum::FOOTER_LINKS->value:
            $data[app()->getLocale()] = [
                'options' => [
                    'column_1' => [
                        [
                            'url' => fake()->url(),
                            'title' => fake()->title(),
                            'sort_order' => '1',
                        ],
                    ],
                ],
            ];

            break;

        case SectionTypeEnum::SERVICES_CONTENT->value:
            $data[app()->getLocale()] = [
                'options' => [
                    [
                        'title' => fake()->title(),
                        'description' => fake()->paragraph(),
                        'service_icon' => 'icon-truck',
                    ],
                ],
            ];

            break;
    }

    $data['locale'] = app()->getLocale();
    $data['type'] = $section->type;
    $data['name'] = $name = fake()->name();
    $data['sort_order'] = '1';
    $data['channel_id'] = core()->getDefaultChannel()->id;
    $data['theme_code'] = core()->getDefaultChannel()->theme;
    $data['status'] = 'on';

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $this->assertModelWise([
        Section::class => [
            [
                'id' => $section->id,
                'type' => $section->type,
                'name' => $name,
            ],
        ],
    ]);
});

// ============================================================================
// Static Content Sanitizing
// ============================================================================

it('should sanitize malicious script tags from static content HTML when updating theme', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $maliciousHtml = '<div>Safe content</div><script>alert("XSS")</script><p>More safe content</p>';

    $safeCss = 'body { color: red; }';

    $data = [
        app()->getLocale() => [
            'options' => [
                'html' => $maliciousHtml,
                'css' => $safeCss,
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
        'name' => $name = fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();
    $translation = $section->translate(app()->getLocale());

    expect($translation->options['html'])->not->toContain('<script>');
    expect($translation->options['html'])->not->toContain('alert("XSS")');
    expect($translation->options['html'])->toContain('Safe content');
    expect($translation->options['html'])->toContain('More safe content');
});

it('should sanitize iframe tags from static content HTML when updating theme', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $maliciousHtml = '<div>Content</div><iframe src="https://malicious.com"></iframe><p>More content</p>';

    $data = [
        app()->getLocale() => [
            'options' => [
                'html' => $maliciousHtml,
                'css' => '',
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
        'name' => fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();
    $translation = $section->translate(app()->getLocale());

    expect($translation->options['html'])->not->toContain('<iframe');
    expect($translation->options['html'])->not->toContain('malicious.com');
    expect($translation->options['html'])->toContain('Content');
    expect($translation->options['html'])->toContain('More content');
});

it('should sanitize form tags from static content HTML when updating theme', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $maliciousHtml = '<div>Safe content</div><form action="/submit" method="post"><input name="data"></form><p>More content</p>';

    $data = [
        app()->getLocale() => [
            'options' => [
                'html' => $maliciousHtml,
                'css' => '',
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
        'name' => fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();
    $translation = $section->translate(app()->getLocale());

    expect($translation->options['html'])->not->toContain('<form');
    expect($translation->options['html'])->not->toContain('</form>');
    expect($translation->options['html'])->toContain('Safe content');
    expect($translation->options['html'])->toContain('More content');
});

it('should preserve safe HTML content in static content when updating theme', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $safeHtml = '<div class="container"><h1>Title</h1><p>Paragraph with <strong>bold</strong> and <em>italic</em> text.</p><ul><li>Item 1</li><li>Item 2</li></ul></div>';

    $safeCss = 'body { color: blue; font-size: 14px; }';

    $data = [
        app()->getLocale() => [
            'options' => [
                'html' => $safeHtml,
                'css' => $safeCss,
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
        'name' => fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();
    $translation = $section->translate(app()->getLocale());

    expect($translation->options['html'])->toContain('<div');
    expect($translation->options['html'])->toContain('<h1>');
    expect($translation->options['html'])->toContain('<p>');
    expect($translation->options['html'])->toContain('<strong>');
    expect($translation->options['html'])->toContain('<em>');
    expect($translation->options['html'])->toContain('<ul>');
    expect($translation->options['html'])->toContain('<li>');
});

it('should sanitize malicious event handlers from static content HTML when updating theme', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $maliciousHtml = '<div onclick="alert(\'XSS\')">Click me</div><img src="x" onerror="alert(\'XSS\')">';

    $data = [
        app()->getLocale() => [
            'options' => [
                'html' => $maliciousHtml,
                'css' => '',
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
        'name' => fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();
    $translation = $section->translate(app()->getLocale());

    expect($translation->options['html'])->not->toContain('onclick');
    expect($translation->options['html'])->not->toContain('onerror');
    expect($translation->options['html'])->not->toContain('alert(');
    expect($translation->options['html'])->toContain('Click me');
});

it('should not sanitize HTML for non-static content theme types', function (): void {
    $section = Section::factory()->create([
        'type' => SectionTypeEnum::PRODUCT_CAROUSEL->value,
    ]);

    $data = [
        app()->getLocale() => [
            'options' => [
                'title' => 'Test Title',
                'filters' => [
                    'sort' => 'name-desc',
                    'limit' => '12',
                    'new' => '1',
                ],
            ],
        ],
        'locale' => app()->getLocale(),
        'type' => SectionTypeEnum::PRODUCT_CAROUSEL->value,
        'name' => $name = fake()->name(),
        'sort_order' => '1',
        'channel_id' => core()->getDefaultChannel()->id,
        'theme_code' => core()->getDefaultChannel()->theme,
        'status' => 'on',
    ];

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $section->id), $data)
        ->assertRedirect(route('admin.appearance.sections.index', ['code' => core()->getDefaultChannel()->theme]))
        ->isRedirection();

    $section->refresh();

    $this->assertModelWise([
        Section::class => [
            [
                'id' => $section->id,
                'type' => SectionTypeEnum::PRODUCT_CAROUSEL->value,
                'name' => $name,
            ],
        ],
    ]);
});

// ============================================================================
// Delete
// ============================================================================

it('should delete the section', function (): void {
    $section = Section::factory()->create();

    $this->loginAsAdmin();

    deleteJson(route('admin.appearance.sections.delete', $section->id))
        ->assertOk()
        ->assertJsonPath('message', trans('admin::app.appearance.sections.delete-success'));

    $this->assertDatabaseMissing('theme_sections', [
        'id' => $section->id,
    ]);

    $this->assertDatabaseMissing('theme_section_translations', [
        'section_id' => $section->id,
    ]);
});

// ============================================================================
// Status
// ============================================================================

it('should turn a section off and back on again', function (): void {
    $section = Section::factory()->create(['status' => 1]);

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.status', $section->id), ['status' => false])
        ->assertOk()
        ->assertJsonPath('status', false)
        ->assertJsonPath('has_draft', true);

    postJson(route('admin.appearance.sections.publish', $section->theme_code))->assertOk();

    expect((bool) $section->refresh()->status)->toBeFalse();

    postJson(route('admin.appearance.sections.status', $section->id), ['status' => true])
        ->assertOk()
        ->assertJsonPath('status', true);

    postJson(route('admin.appearance.sections.publish', $section->theme_code))->assertOk();

    expect((bool) $section->refresh()->status)->toBeTrue();
});

// ============================================================================
// Channel Scope
// ============================================================================

it('should take the channel and theme of the editor rather than the request when creating', function (): void {
    $channel = core()->getDefaultChannel();

    $this->loginAsAdmin();

    $response = postJson(route('admin.appearance.sections.store', ['code' => core()->getDefaultChannel()->theme]), [
        'name' => $name = 'Scoped Section',
        'type' => SectionTypeEnum::PRODUCT_CAROUSEL->value,
        'channel_id' => 999999,
        'theme_code' => 'not-a-theme',
    ])->assertOk();

    $section = Section::query()->find($response->json('section.id'));

    expect($section->name)->toBe($name)
        ->and($section->channel_id)->toBe($channel->id)
        ->and($section->theme_code)->toBe($channel->theme);
});

it('should scope the listing to the requested channel', function (): void {
    $channel = core()->getDefaultChannel();

    $other = Channel::factory()->create(['theme' => $channel->theme]);

    $section = Section::factory()->create(['name' => 'Only On This Channel']);

    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => $channel->theme, 'channel' => $channel->code]))
        ->assertOk()
        ->assertSee($section->name);

    get(route('admin.appearance.sections.index', ['code' => $channel->theme, 'channel' => $other->code]))
        ->assertOk()
        ->assertDontSee($section->name);
});

// ============================================================================
// Retired Routes
// ============================================================================

it('should no longer expose the mass action endpoints', function (): void {
    expect(app('router')->getRoutes()->getByName('admin.appearance.sections.mass_update'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('admin.appearance.sections.mass_delete'))->toBeNull()
        ->and(app('router')->getRoutes()->getByName('admin.appearance.sections.edit'))->toBeNull();
});

// ============================================================================
// Duplicate
// ============================================================================

it('should place a duplicate directly below its original', function (): void {
    $channel = core()->getDefaultChannel();

    $made = collect(['First', 'Second', 'Third'])->map(fn ($name, $index) => Section::factory()->create([
        'name' => $name,
        'sort_order' => $index + 1,
        'channel_id' => $channel->id,
        'theme_code' => $channel->theme,
    ]));

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.duplicate', $made[1]->id))->assertOk();

    $order = Section::query()
        ->where('channel_id', $channel->id)
        ->where('theme_code', $channel->theme)
        ->whereIn('id', $made->pluck('id')->push(Section::query()->max('id')))
        ->orderBy('sort_order')
        ->pluck('name')
        ->values()
        ->all();

    expect($order)->toBe([
        'First',
        'Second',
        'Second '.trans('admin::app.appearance.sections.index.copy-suffix'),
        'Third',
    ]);
});

// ============================================================================
// Field Schema
// ============================================================================

it('should label every schema field with something other than the page heading', function (): void {
    $suspect = [];

    $walk = function (array $fields) use (&$walk, &$suspect): void {
        foreach ($fields as $field) {
            $labels = [$field['label'] ?? ''];

            foreach ($field['keys'] ?? [] as $key) {
                $labels[] = $key['label'] ?? '';
            }

            foreach ($labels as $label) {
                if (
                    $label === ''
                    || $label === trans('admin::app.appearance.sections.edit.title')
                    || str_contains($label, 'admin::app')
                ) {
                    $suspect[] = ($field['key'] ?? '?').' => '.$label;
                }
            }

            $walk($field['fields'] ?? []);
        }
    };

    foreach (app(SectionSchema::class)->all() as $fields) {
        $walk($fields);
    }

    expect($suspect)->toBe([]);
});

it('should offer each filter only once so a stored filter cannot be overwritten', function (): void {
    foreach (app(SectionSchema::class)->all() as $type => $fields) {
        foreach ($fields as $field) {
            if (($field['type'] ?? null) !== SectionSchema::FILTERS) {
                continue;
            }

            $keys = collect($field['keys'])->pluck('value');

            expect($keys->duplicates())->toBeEmpty("{$type} lists a filter key twice")
                ->and($keys)->not->toBeEmpty();
        }
    }
});

it('should offer the same limits to both carousels', function (): void {
    $product = sectionFilterKey(SectionTypeEnum::PRODUCT_CAROUSEL->value, 'limit');

    $category = sectionFilterKey(SectionTypeEnum::CATEGORY_CAROUSEL->value, 'limit');

    expect($category['options'])->toBe($product['options'])
        ->and($category['options'])->not->toBeEmpty();
});

it('should decide a filter control by its options alone', function (): void {
    foreach (app(SectionSchema::class)->all() as $type => $fields) {
        foreach ($fields as $field) {
            foreach ($field['keys'] ?? [] as $key) {
                expect($key)->not->toHaveKeys(['searchable', 'input'], "{$type} still flags a control");
            }
        }
    }
});

it('should not ask for a sort order where the rows are dragged instead', function (): void {
    foreach (app(SectionSchema::class)->all() as $type => $fields) {
        foreach ($fields as $field) {
            $keys = collect($field['fields'] ?? [])->pluck('key');

            expect($keys)->not->toContain('sort_order', "{$type} still asks for a sort order");
        }
    }
});

// ============================================================================
// Channel Scope
// ============================================================================

it('should hand the editor a store url carrying the channel being edited', function (): void {
    $other = Channel::factory()->create(['theme' => core()->getDefaultChannel()->theme]);

    $this->loginAsAdmin();

    get(route('admin.appearance.sections.index', ['code' => $other->theme, 'channel' => $other->code]))
        ->assertOk()
        ->assertSee(route('admin.appearance.sections.store', [
            'code' => $other->theme,
            'channel' => $other->code,
        ]), false);
});

it('should create a section against the channel the editor is scoped to', function (): void {
    $other = Channel::factory()->create(['theme' => core()->getDefaultChannel()->theme]);

    $this->loginAsAdmin();

    $response = postJson(route('admin.appearance.sections.store', [
        'code' => $other->theme,
        'channel' => $other->code,
    ]), [
        'name' => 'Belongs To The Other Channel',
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
    ])->assertOk();

    $section = Section::query()->find($response->json('section.id'));

    expect($section->channel_id)->toBe($other->id);
});

// ============================================================================
// Footer Rules
// ============================================================================

it('should still allow a footer links section on a channel that has none', function (): void {
    $channel = core()->getDefaultChannel();

    Section::factory()->create([
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
        'channel_id' => $channel->id,
        'theme_code' => $channel->theme,
    ]);

    $other = Channel::factory()->create(['theme' => $channel->theme]);

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.store', [
        'code' => $other->theme,
        'channel' => $other->code,
    ]), [
        'name' => 'Footer For The Other Channel',
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
    ])->assertOk();
});

it('should place a new section above the pinned footer', function (): void {
    $channel = core()->getDefaultChannel();

    $footer = Section::factory()->create([
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
        'status' => 1,
        'channel_id' => $channel->id,
        'theme_code' => $channel->theme,
    ]);

    $this->loginAsAdmin();

    $response = postJson(route('admin.appearance.sections.store', [
        'code' => $channel->theme,
        'channel' => $channel->code,
    ]), [
        'name' => 'Added After The Footer Existed',
        'type' => SectionTypeEnum::PRODUCT_CAROUSEL->value,
    ])->assertOk();

    $created = Section::query()->find($response->json('section.id'));

    expect($created->sort_order)->toBeLessThan($footer->refresh()->sort_order);
});

// ============================================================================
// Field Schema
// ============================================================================

it('should offer categories to search rather than an id to type', function (): void {
    $categoryId = sectionFilterKey(SectionTypeEnum::PRODUCT_CAROUSEL->value, 'category_id');

    expect($categoryId['options'])->not->toBeEmpty();

    $labels = collect($categoryId['options'])->pluck('label');

    expect($labels->filter(fn ($label): bool => $label === ''))->toBeEmpty()
        ->and($labels->duplicates())->toBeEmpty();
});

it('should label every category a filter can hold, so none falls back to a bare id', function (): void {
    $options = sectionFilterKey(SectionTypeEnum::CATEGORY_CAROUSEL->value, 'parent_id')['options'];

    $offered = collect($options)->pluck('value')->sort()->values();

    $all = Category::query()->pluck('id')->map(fn ($id): string => (string) $id)->sort()->values();

    expect($offered)->toEqual($all);
});

it('should let several categories be picked for the category carousel parent', function (): void {
    $parentId = sectionFilterKey(SectionTypeEnum::CATEGORY_CAROUSEL->value, 'parent_id');

    expect($parentId['multiple'])->toBeTrue()
        ->and($parentId['options'])->not->toBeEmpty();
});

it('should offer the same categories to both carousels', function (): void {
    $product = sectionFilterKey(SectionTypeEnum::PRODUCT_CAROUSEL->value, 'category_id');

    $category = sectionFilterKey(SectionTypeEnum::CATEGORY_CAROUSEL->value, 'parent_id');

    expect($product['options'])->toBe($category['options']);
});

// ============================================================================
// Footer Rules
// ============================================================================

it('should refuse a second footer however it is reached', function (string $path): void {
    $channel = channelWithoutFooter();

    $theme = $channel->theme ?: 'default';

    $footer = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
    ]);

    $other = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $this->loginAsAdmin();

    match ($path) {
        'created' => postJson(route('admin.appearance.sections.store', ['code' => $theme, 'channel' => $channel->code]), [
            'name' => 'Second Footer',
            'type' => SectionTypeEnum::FOOTER_LINKS->value,
        ])->assertJsonValidationErrorFor('type'),

        'copied' => postJson(route('admin.appearance.sections.duplicate', $footer->id))
            ->assertJsonValidationErrorFor('type'),

        'switched' => postJson(route('admin.appearance.sections.update', $other->id), [
            'name' => 'Hijacked',
            'type' => SectionTypeEnum::FOOTER_LINKS->value,
            'sort_order' => 1,
            'channel_id' => $channel->id,
            'theme_code' => $theme,
        ])->assertJsonValidationErrorFor('type'),
    };

    expect(Section::query()->where('type', SectionTypeEnum::FOOTER_LINKS->value)->count())->toBe(1);
})->with(['created', 'copied', 'switched']);

it('should still allow the footer a channel is entitled to', function (): void {
    $channel = channelWithoutFooter();

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.store', ['code' => $channel->theme ?: 'default', 'channel' => $channel->code]), [
        'name' => 'The Footer',
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
    ])->assertOk();

    expect(Section::query()->where('type', SectionTypeEnum::FOOTER_LINKS->value)->count())->toBe(1);
});

it('should let the footer it already has be edited', function (): void {
    $channel = channelWithoutFooter();

    $theme = $channel->theme ?: 'default';

    $footer = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $footer->id), [
        'name' => 'Renamed Footer',
        'type' => SectionTypeEnum::FOOTER_LINKS->value,
        'sort_order' => 9,
        'channel_id' => $channel->id,
        'theme_code' => $theme,
    ])->assertRedirect();

    $this->assertDatabaseHas('theme_sections', ['id' => $footer->id, 'name' => 'Renamed Footer']);
});

// ============================================================================
// Services Rules
// ============================================================================

it('should refuse a second services section however it is reached', function (string $path): void {
    $channel = core()->getDefaultChannel();

    $theme = $channel->theme ?: 'default';

    Section::query()->where('type', SectionTypeEnum::SERVICES_CONTENT->value)->get()->each->delete();

    $services = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::SERVICES_CONTENT->value,
    ]);

    $other = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $this->loginAsAdmin();

    match ($path) {
        'created' => postJson(route('admin.appearance.sections.store', ['code' => $theme, 'channel' => $channel->code]), [
            'name' => 'Second Promises',
            'type' => SectionTypeEnum::SERVICES_CONTENT->value,
        ])->assertJsonValidationErrorFor('type'),

        'copied' => postJson(route('admin.appearance.sections.duplicate', $services->id))
            ->assertJsonValidationErrorFor('type'),

        'switched' => postJson(route('admin.appearance.sections.update', $other->id), [
            'name' => 'Hijacked',
            'type' => SectionTypeEnum::SERVICES_CONTENT->value,
            'sort_order' => 1,
            'channel_id' => $channel->id,
            'theme_code' => $theme,
        ])->assertJsonValidationErrorFor('type'),
    };

    expect(Section::query()->where('type', SectionTypeEnum::SERVICES_CONTENT->value)->count())->toBe(1);
})->with(['created', 'copied', 'switched']);

it('should let a channel that already holds two services sections edit either of them', function (): void {
    $channel = core()->getDefaultChannel();

    $theme = $channel->theme ?: 'default';

    $sections = collect(['First Promises', 'Second Promises'])->map(fn ($name) => Section::factory()->create([
        'name' => $name,
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::SERVICES_CONTENT->value,
    ]));

    $this->loginAsAdmin();

    $sections->each(function ($section) use ($channel, $theme): void {
        postJson(route('admin.appearance.sections.update', $section->id), [
            'name' => $name = $section->name.' Renamed',
            'type' => SectionTypeEnum::SERVICES_CONTENT->value,
            'sort_order' => $section->sort_order,
            'channel_id' => $channel->id,
            'theme_code' => $theme,
        ])->assertRedirect();

        $this->assertDatabaseHas('theme_sections', ['id' => $section->id, 'name' => $name]);
    });
});

it('should still refuse a section switched to the services type on a channel that has one', function (): void {
    $channel = core()->getDefaultChannel();

    $theme = $channel->theme ?: 'default';

    Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::SERVICES_CONTENT->value,
    ]);

    $other = Section::factory()->create([
        'channel_id' => $channel->id,
        'theme_code' => $theme,
        'type' => SectionTypeEnum::STATIC_CONTENT->value,
    ]);

    $this->loginAsAdmin();

    postJson(route('admin.appearance.sections.update', $other->id), [
        'name' => 'Hijacked',
        'type' => SectionTypeEnum::SERVICES_CONTENT->value,
        'sort_order' => 1,
        'channel_id' => $channel->id,
        'theme_code' => $theme,
    ])->assertJsonValidationErrorFor('type');
});
