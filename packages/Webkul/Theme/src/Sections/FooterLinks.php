<?php

namespace Webkul\Theme\Sections;

use Webkul\Theme\Enums\SectionTypeEnum;
use Webkul\Theme\SectionSchema;

class FooterLinks extends SectionType
{
    /**
     * Code the section is stored under.
     */
    protected string $code = SectionTypeEnum::FOOTER_LINKS->value;

    /**
     * Translation key of the name the editor shows.
     */
    protected ?string $title = 'admin::app.appearance.sections.create.type.footer-links';

    /**
     * Icon class drawn on the type's tile in the editor.
     */
    protected string $icon = 'icon-list';

    /**
     * Whether a channel may hold only one section of this type.
     */
    protected bool $singleton = true;

    /**
     * Whether the section is fixed to the bottom of the page.
     */
    protected bool $pinned = true;

    /**
     * Whether the layout draws the section on every page.
     */
    protected bool $layout = true;

    /**
     * Most columns the theme's footer lays out, or null when it takes any number.
     */
    protected ?int $maxColumns = null;

    /**
     * Get the most columns the footer lays out.
     */
    public function getMaxColumns(): ?int
    {
        return $this->maxColumns;
    }

    /**
     * Columns of links, as many as the operator adds up to the theme's limit.
     */
    public function getFields(): array
    {
        return [
            array_filter([
                'key' => 'columns',
                'type' => SectionSchema::REPEATER,
                'label' => $this->label('columns'),
                'add_label' => $this->label('add-column'),
                'max' => $this->maxColumns,
                'fields' => [
                    [
                        'key' => 'links',
                        'type' => SectionSchema::REPEATER,
                        'label' => $this->label('footer-link'),
                        'add_label' => $this->label('add-link'),
                        'fields' => [
                            ['key' => 'title', 'type' => SectionSchema::TEXT, 'label' => $this->label('footer-title')],
                            ['key' => 'url', 'type' => SectionSchema::TEXT, 'label' => $this->label('url')],
                        ],
                    ],
                ],
            ], fn (string|int|array|null $value): bool => ! is_null($value)),
        ];
    }

    /**
     * Clear the url of any link whose scheme could run script, in every stored column.
     */
    public function sanitize(array $options): array
    {
        foreach (array_keys($this->storedColumns($options)) as $key) {
            if (! is_array($options[$key])) {
                continue;
            }

            foreach ($options[$key] as $index => $link) {
                if (
                    is_array($link)
                    && array_key_exists('url', $link)
                ) {
                    $options[$key][$index]['url'] = $this->sanitizeUrl($link['url']);
                }
            }
        }

        return $options;
    }

    /**
     * Read the numbered `column_N` keys the storefront renders as a list of columns.
     */
    public function prepareForEditor(array $options): array
    {
        if (array_key_exists('columns', $options)) {
            return $options;
        }

        return [
            'columns' => collect($this->storedColumns($options))
                ->map(fn ($links): array => ['links' => array_values((array) $links)])
                ->values()
                ->all(),
        ];
    }

    /**
     * Write the edited columns back as the numbered `column_N` keys the storefront renders, leaving
     * out untouched links and the columns they leave empty.
     */
    public function prepareForStorage(array $options): array
    {
        if (! array_key_exists('columns', $options)) {
            return $options;
        }

        return collect((array) $options['columns'])
            ->map(fn ($column) => collect((array) ($column['links'] ?? []))
                ->filter(fn ($link): bool => $this->isFilledLink($link))
                ->values()
                ->all())
            ->filter()
            ->values()
            ->when($this->maxColumns, fn ($columns) => $columns->take($this->maxColumns))
            ->mapWithKeys(fn ($links, $index): array => ['column_'.($index + 1) => $links])
            ->all();
    }

    /**
     * Whether an edited link carries a title or a url, rather than being a row added and left blank.
     */
    protected function isFilledLink(mixed $link): bool
    {
        return filled($link['title'] ?? null)
            || filled($link['url'] ?? null);
    }

    /**
     * The stored columns, in their numbered order.
     */
    protected function storedColumns(array $options): array
    {
        $columns = array_filter(
            $options,
            fn ($key): bool => (bool) preg_match('/^column_\d+$/', (string) $key),
            ARRAY_FILTER_USE_KEY
        );

        uksort($columns, strnatcmp(...));

        return $columns;
    }
}
