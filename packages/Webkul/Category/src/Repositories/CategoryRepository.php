<?php

namespace Webkul\Category\Repositories;

use Illuminate\Container\Container;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Webkul\Category\Contracts\Category;
use Webkul\Category\Models\CategoryTranslationProxy;
use Webkul\Core\Eloquent\Repository;
use Webkul\Core\Helpers\MediaFileName;

class CategoryRepository extends Repository
{
    /**
     * Create a new repository instance.
     */
    public function __construct(
        protected MediaFileName $mediaFileName,
        Container $container
    ) {
        parent::__construct($container);
    }

    /**
     * Specify model class name.
     */
    public function model(): string
    {
        return Category::class;
    }

    /**
     * Get categories.
     *
     * @return LengthAwarePaginator
     */
    public function getAll(array $params = [])
    {
        $queryBuilder = $this->query()
            ->select('categories.*')
            ->leftJoin('category_translations', 'category_translations.category_id', '=', 'categories.id');

        foreach ($params as $key => $value) {
            switch ($key) {
                case 'name':
                    $queryBuilder->where('category_translations.name', db_grammar()->caseInsensitiveLike(), '%'.urldecode($value).'%');

                    break;
                case 'description':
                    $queryBuilder->where('category_translations.description', db_grammar()->caseInsensitiveLike(), '%'.urldecode($value).'%');

                    break;
                case 'status':
                    $queryBuilder->where('categories.status', $value);

                    break;
                case 'only_children':
                    $queryBuilder->whereNotNull('categories.parent_id');

                    break;
                case 'parent_id':
                    $parentIds = array_filter(array_map(trim(...), explode(',', $value)));
                    $queryBuilder->whereIn('categories.parent_id', $parentIds);

                    break;
                case 'locale':
                    $queryBuilder->where('category_translations.locale', $value);

                    break;
            }
        }

        return $queryBuilder
            ->orderBy('categories.position')
            ->orderBy('categories.id')
            ->paginate($params['limit'] ?? 10);
    }

    /**
     * Create category.
     *
     * @return Category
     */
    public function create(array $data)
    {
        if (
            isset($data['locale'])
            && $data['locale'] == 'all'
        ) {
            $model = app()->make($this->model());

            foreach (core()->getAllLocales() as $locale) {
                foreach ($model->translatedAttributes as $attribute) {
                    if (isset($data[$attribute])) {
                        $data[$locale->code][$attribute] = $data[$attribute];

                        $data[$locale->code]['locale_id'] = $locale->id;
                    }
                }
            }
        }

        $category = $this->model->create($data);

        $this->uploadImages($data, $category);

        $this->uploadImages($data, $category, 'banner_path');

        if (isset($data['attributes'])) {
            $category->filterableAttributes()->sync($data['attributes']);
        }

        return $category;
    }

    /**
     * Update category.
     *
     * @param  int  $id
     * @return Category
     */
    public function update(array $data, $id)
    {
        $category = $this->find($id);

        $data = $this->setSameAttributeValueToAllLocale($data, 'slug');

        $category->update($data);

        $this->uploadImages($data, $category);

        $this->uploadImages($data, $category, 'banner_path');

        if (isset($data['attributes'])) {
            $category->filterableAttributes()->sync($data['attributes']);
        }

        return $category;
    }

    /**
     * Retrieve category from slug.
     *
     * @param  string  $slug
     * @return Category|null
     */
    public function findBySlug($slug)
    {
        return $this->model->whereTranslation('slug', $slug)->first();
    }

    /**
     * Retrieve category from slug.
     *
     * @param  string  $slug
     * @return Category
     */
    public function findBySlugOrFail($slug)
    {
        return $this->model->whereTranslation('slug', $slug)->firstOrFail();
    }

    /**
     * Get root categories.
     *
     * @return Collection
     */
    public function getRootCategories()
    {
        return $this->getModel()->where('parent_id', null)->get();
    }

    /**
     * Get child categories.
     *
     * @return Collection
     */
    public function getChildCategories($parentId)
    {
        return $this->getModel()->where('parent_id', $parentId)->get();
    }

    /**
     * Specify category tree.
     *
     * @return Category
     */
    public function getCategoryTree(?int $id = null)
    {
        return $id
            ? $this->model::orderBy('position', 'asc')->where('id', '!=', $id)->get()->toTree()
            : $this->model::orderBy('position', 'asc')->get()->toTree();
    }

    /**
     * Specify category tree.
     *
     * @return Collection
     */
    public function getCategoryTreeWithoutDescendant(?int $id = null)
    {
        return $id
            ? $this->model::orderBy('position', 'asc')->where('id', '!=', $id)->whereNotDescendantOf($id)->get()->toTree()
            : $this->model::orderBy('position', 'asc')->get()->toTree();
    }

    /**
     * Get the tree of categories a shopper can see.
     *
     * @param  int  $id
     * @return Collection
     */
    public function getVisibleCategoryTree($id = null)
    {
        return $id
            ? $this->model::orderBy('position', 'asc')->where('status', 1)->descendantsAndSelf($id)->toTree($id)
            : $this->model::orderBy('position', 'asc')->where('status', 1)->get()->toTree();
    }

    /**
     * Get the IDs of visible categories under the given root (inclusive).
     *
     * @param  int|null  $rootId
     * @return array
     */
    public function getVisibleCategoryIds($rootId = null)
    {
        $query = $this->model::where('status', 1);

        if ($rootId) {
            $query = $query->descendantsAndSelf($rootId);
        }

        return $query->pluck('id')->all();
    }

    /**
     * Get partials.
     *
     * @param  array|null  $columns
     * @return array
     */
    public function getPartial($columns = null)
    {
        $categories = $this->model->all();

        $trimmed = [];

        foreach ($categories as $key => $category) {
            if (! empty($category->name)) {
                $trimmed[$key] = [
                    'id' => $category->id,
                    'name' => $category->name,
                    'slug' => $category->slug,
                ];
            }
        }

        return $trimmed;
    }

    /**
     * Every category under the roots as the chain of ancestors leading down to it, less the
     * root itself, so one reads as `Mens › Footwear` rather than by a name its cousins share.
     *
     * @param  string|null  $locale  The locale the names are read in, the current one when null.
     * @return array<int, string>
     */
    public function getCategoryPaths(?string $locale = null): array
    {
        $levels = [];

        $categories = $this->model::query()
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'position']);

        foreach ($categories as $category) {
            $levels[$category->parent_id ?? 0][] = $category;
        }

        return $this->readPathsUnder($levels, 0, [], $locale);
    }

    /**
     * Checks slug is unique or not based on locale.
     *
     * @param  int  $id
     * @param  string  $slug
     * @return bool
     */
    public function isSlugUnique($id, $slug)
    {
        $exists = CategoryTranslationProxy::modelClass()::where('category_id', '<>', $id)
            ->where('slug', $slug)
            ->limit(1)
            ->select(DB::raw(1))
            ->exists();

        return ! $exists;
    }

    /**
     * Upload category's images. A translated image is written to the requested locales only.
     *
     * @param  array  $data
     * @param  Category  $category
     * @param  string  $type
     * @return void
     */
    public function uploadImages($data, $category, $type = 'logo_path')
    {
        $prefix = Str::before($type, '_path');

        $meta = collect($data[$prefix.'_meta'] ?? [])->first() ?? [];

        $imageRecords = $this->getRequestedImageRecords($category, $type);

        if (! isset($data[$type])) {
            $this->removeImage($category, $imageRecords, $type);

            $category->isTranslationAttribute($type)
                ? $this->saveMediaAltText($category, $prefix.'_alt', null)
                : $this->clearMediaAltText($category, $prefix.'_alt');

            return;
        }

        foreach ($data[$type] as $imageId => $image) {
            $fileKey = $type.'.'.$imageId;

            if (request()->hasFile($fileKey)) {
                $this->removeImage($category, $imageRecords, $type);

                $encoded = image_manager()->fromUpload(request()->file($fileKey))->toWebp()->toBytes();

                $path = $this->mediaFileName->resolve(
                    'categories/'.$category->id,
                    $meta['file_name'] ?? null,
                    'webp'
                );

                Storage::put($path, (string) $encoded);

                $this->saveImagePath($imageRecords, $type, $path);
            } else {
                $this->renameImage($category, $imageRecords, $type, $meta['file_name'] ?? null);
            }
        }

        if (array_key_exists('alt_text', $meta)) {
            $this->saveMediaAltText($category, $prefix.'_alt', $meta['alt_text']);
        }
    }

    /**
     * Read one level of the tree, carrying the chain read so far down onto each of its entries.
     *
     * @param  array<int, Category[]>  $levels
     * @param  string[]  $trail
     * @return array<int, string>
     */
    protected function readPathsUnder(array $levels, int $parentId, array $trail, ?string $locale = null): array
    {
        $paths = [];

        foreach ($levels[$parentId] ?? [] as $category) {
            $branch = $trail;

            if ($parentId) {
                $branch[] = $locale
                    ? ($category->translate($locale)->name ?? $category->name)
                    : $category->name;

                $paths[$category->id] = implode($this->model::PATH_SEPARATOR, $branch);
            }

            $paths += $this->readPathsUnder($levels, $category->id, $branch, $locale);
        }

        return $paths;
    }

    /**
     * Get every record storing the path of a category image: the translations of the category when
     * the image is translated, the category itself otherwise.
     *
     * @param  Category  $category
     */
    protected function getImageRecords($category, string $type): Collection
    {
        return $category->isTranslationAttribute($type)
            ? $category->translations
            : collect([$category]);
    }

    /**
     * Get the records storing the path of a category image that the request applies to, which are
     * the ones of the requested locales when the image is translated.
     *
     * @param  Category  $category
     */
    protected function getRequestedImageRecords($category, string $type): Collection
    {
        $imageRecords = $this->getImageRecords($category, $type);

        return $category->isTranslationAttribute($type)
            ? $imageRecords->whereIn('locale', core()->getRequestedLocaleCodes())
            : $imageRecords;
    }

    /**
     * Write the path of a category image to each of the given records.
     */
    protected function saveImagePath(Collection $imageRecords, string $type, ?string $path): void
    {
        foreach ($imageRecords as $imageRecord) {
            $imageRecord->{$type} = $path;

            if ($imageRecord->exists) {
                $imageRecord->save();
            }
        }
    }

    /**
     * Take a category image off the given records, deleting its file once no other locale shows it.
     *
     * @param  Category  $category
     */
    protected function removeImage($category, Collection $imageRecords, string $type): void
    {
        $removedPaths = $imageRecords->pluck($type)->filter()->unique();

        $this->saveImagePath($imageRecords, $type, null);

        $usedPaths = $this->getImageRecords($category, $type)->pluck($type);

        Storage::delete($removedPaths->diff($usedPaths)->values()->all());
    }

    /**
     * Rename the file of a category image, following it in every locale that shows the same file.
     *
     * @param  Category  $category
     */
    protected function renameImage($category, Collection $imageRecords, string $type, ?string $fileName): void
    {
        foreach ($imageRecords->pluck($type)->filter()->unique() as $path) {
            $renamedPath = $this->mediaFileName->rename($path, $fileName);

            if ($renamedPath === $path) {
                continue;
            }

            $this->saveImagePath(
                $this->getImageRecords($category, $type)->where($type, $path),
                $type,
                $renamedPath
            );
        }
    }

    /**
     * Save the alt text of a category image, for the requested locale.
     *
     * @param  Category  $category
     */
    protected function saveMediaAltText($category, string $attribute, ?string $altText): void
    {
        foreach (core()->getRequestedLocaleCodes() as $localeCode) {
            if (! $translation = $category->translate($localeCode)) {
                continue;
            }

            $translation->{$attribute} = $altText;
        }

        $category->save();
    }

    /**
     * Drop the alt text of a category image across every locale, used when the image
     * itself is removed.
     *
     * @param  Category  $category
     */
    protected function clearMediaAltText($category, string $attribute): void
    {
        foreach ($category->translations as $translation) {
            $translation->{$attribute} = null;

            if ($translation->exists) {
                $translation->save();
            }
        }
    }

    /**
     * Set the same value across every locale, until the column moves off `category_translations`
     * onto `categories` and this is no longer needed.
     *
     * @param  string  $attributeNames
     */
    private function setSameAttributeValueToAllLocale(array $data, ...$attributeNames): array
    {
        $requestedLocale = core()->getRequestedLocaleCode();

        $model = app()->make($this->model());

        foreach ($attributeNames as $attributeName) {
            foreach (core()->getAllLocales() as $locale) {
                if ($requestedLocale == $locale->code) {
                    foreach ($model->translatedAttributes as $attribute) {
                        if ($attribute === $attributeName) {
                            $data[$locale->code][$attribute] = $data[$requestedLocale][$attribute] ?? $data[$data['locale']][$attribute];
                        }
                    }
                }
            }
        }

        return $data;
    }
}
