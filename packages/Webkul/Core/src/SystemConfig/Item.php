<?php

namespace Webkul\Core\SystemConfig;

use Illuminate\Support\Collection;

class Item
{
    /**
     * Create a new Item instance.
     */
    public function __construct(
        public Collection $children,
        public ?array $fields,
        public ?string $icon,
        public ?string $icon_class,
        public ?string $info,
        public string $key,
        public string $name,
        public ?string $route = null,
        public ?int $sort = null,
        public ?array $layout = null
    ) {}

    /**
     * Get name of config item.
     */
    public function getName(): string
    {
        return $this->name ?? '';
    }

    /**
     * Get fields of config item.
     */
    public function getFields(): Collection
    {
        return collect($this->fields)->map(function ($field): ItemField {
            return new ItemField(
                item_key: $this->key,
                name: $field['name'],
                title: $field['title'],
                info: $field['info'] ?? null,
                type: $field['type'],
                depends: $field['depends'] ?? null,
                path: $field['path'] ?? null,
                validation: $field['validation'] ?? null,
                default: $field['default'] ?? null,
                channel_based: $field['channel_based'] ?? null,
                locale_based: $field['locale_based'] ?? null,
                placeholder: $field['placeholder'] ?? null,
                options: $this->formatOptions($field['options'] ?? null),
                is_visible: true,
            );
        });
    }

    /**
     * Get name of config item.
     */
    public function getInfo(): ?string
    {
        return $this->info;
    }

    /**
     * Get current route.
     */
    public function getRoute(): string
    {
        return $this->route;
    }

    /**
     * Get the url of the config item.
     */
    public function getUrl(): string
    {
        return route($this->getRoute());
    }

    /**
     * Get the key of the config item.
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * Get Icon.
     */
    public function getIcon(): ?string
    {
        return $this->icon;
    }

    /**
     * Get Icon class.
     */
    public function getIconClass(): ?string
    {
        return $this->icon_class;
    }

    /**
     * Check weather config item have children or not.
     */
    public function haveChildren(): bool
    {
        return $this->children->isNotEmpty();
    }

    /**
     * Get children of config item.
     */
    public function getChildren(): Collection
    {
        if (! $this->haveChildren()) {
            return collect();
        }

        return $this->children;
    }

    /**
     * Whether the page shows the describing column beside each group of fields.
     */
    public function showsTitleSection(): bool
    {
        return $this->shows('title_section');
    }

    /**
     * Whether the page shows the button that saves the form.
     */
    public function showsSaveButton(): bool
    {
        return $this->shows('save_button');
    }

    /**
     * Whether the page shows the channel switcher.
     */
    public function showsChannelSwitcher(): bool
    {
        return $this->shows('channel_switcher');
    }

    /**
     * Whether the page shows the locale switcher.
     */
    public function showsLocaleSwitcher(): bool
    {
        return $this->shows('locale_switcher');
    }

    /**
     * Whether a piece of the page's furniture is shown. Everything is shown unless the
     * item turns it off, so an item that declares no layout renders as it always has.
     */
    protected function shows(string $element): bool
    {
        return (bool) ($this->layout[$element] ?? true);
    }

    /**
     * Format options.
     */
    private function formatOptions($options): array|string
    {
        return is_array($options) ? $options : (is_string($options) ? $options : []);
    }
}
