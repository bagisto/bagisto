<?php

namespace Webkul\Admin\Http\Requests;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Webkul\Admin\Validations\ProductCategoryUniqueSlug;
use Webkul\Attribute\Contracts\Attribute;
use Webkul\Attribute\Enums\AttributeTypeEnum;
use Webkul\Core\Helpers\MediaFileName;
use Webkul\Core\Rules\Decimal;
use Webkul\Core\Rules\Regex;
use Webkul\Core\Rules\Slug;
use Webkul\Product\Contracts\Product;
use Webkul\Product\Helpers\Indexers\Flat;
use Webkul\Product\Repositories\ProductAttributeValueRepository;
use Webkul\Product\Repositories\ProductRepository;

class ProductForm extends FormRequest
{
    /**
     * Rules.
     *
     * @var array
     */
    protected $rules;

    /**
     * Product instance.
     *
     * @var Product
     */
    protected $product;

    /**
     * Product editable attributes.
     *
     * @var Collection
     */
    protected $productEditableAttributes;

    /**
     * Max video upload size.
     *
     * @var int
     */
    protected $maxVideoFileSize;

    /**
     * Create a new form request instance.
     */
    public function __construct(
        protected ProductRepository $productRepository,
        protected ProductAttributeValueRepository $productAttributeValueRepository
    ) {
        $this->maxVideoFileSize = product_video()->getMaxUploadSize();
    }

    /**
     * Determine if the product is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $this->product = $this->productRepository->find($this->id);

        $currentRmaRuleId = $this->product->rma_rule_id;

        $this->rules = array_merge($this->product->getTypeInstance()->getTypeValidationRules(), [
            'sku' => ['required', 'max:255', Rule::unique('products', 'sku')->ignore($this->id), new Slug],
            'url_key' => ['required', 'max:255', new ProductCategoryUniqueSlug('products', $this->id)],
            'images.files.*' => ['nullable', 'mimes:bmp,jpeg,jpg,png,webp'],
            'images.positions.*' => ['nullable', 'integer'],
            'images.meta.*.alt_text' => ['nullable', 'string', 'max:255'],
            'images.meta.*.file_name' => ['nullable', 'string', 'max:'.MediaFileName::MAX_LENGTH],
            'videos.files.*' => ['nullable', 'mimetypes:application/octet-stream,'.product_video()->getAllowedMimeTypes()->implode(','), 'max:'.$this->maxVideoFileSize],
            'videos.positions.*' => ['nullable', 'integer'],
            'videos.meta.*.file_name' => ['nullable', 'string', 'max:'.MediaFileName::MAX_LENGTH],
            'special_price_from' => ['nullable', 'date'],
            'special_price_to' => ['nullable', 'date', 'after_or_equal:special_price_from'],
            'special_price' => ['nullable', new Decimal, 'lt:price'],
            'visible_individually' => ['sometimes', 'required', 'in:0,1'],
            'can_add_to_cart' => ['sometimes', 'required', 'in:0,1'],
            'status' => ['sometimes', 'required', 'in:0,1'],
            'guest_checkout' => ['sometimes', 'required', 'in:0,1'],
            'new' => ['sometimes', 'required', 'in:0,1'],
            'featured' => ['sometimes', 'required', 'in:0,1'],
            'rma_rule_id' => [
                'nullable',
                Rule::exists('rma_rules', 'id')->where(function ($query) use ($currentRmaRuleId) {
                    $query->where(function ($q) use ($currentRmaRuleId) {
                        $q->where('status', 1);

                        if ($currentRmaRuleId) {
                            $q->orWhere('id', $currentRmaRuleId);
                        }
                    });
                }),
            ],
        ]);

        if (request()->images) {
            foreach (request()->images['files'] as $key => $file) {
                if (Str::contains($key, 'image_')) {
                    $this->rules = array_merge($this->rules, [
                        'images.files.'.$key => ['required', 'mimes:bmp,jpeg,jpg,png,webp'],
                    ]);
                }
            }
        }

        $this->productEditableAttributes = $this->product->getEditableAttributes();

        foreach ($this->productEditableAttributes as $attribute) {
            if (
                in_array($attribute->code, ['sku', 'url_key'])
                || $attribute->type == AttributeTypeEnum::BOOLEAN->value
            ) {
                continue;
            }

            $validations = [];

            if (! isset($this->rules[$attribute->code])) {
                $isRequired = $attribute->is_required
                    && ! $this->keepsStoredMedia($attribute);

                $validations[] = $isRequired ? 'required' : 'nullable';
            } else {
                $validations = $this->rules[$attribute->code];
            }

            if (in_array($attribute->code, Flat::LENGTH_LIMITED_ATTRIBUTES)) {
                $validations[] = 'max:255';
            }

            if (
                $attribute->type == AttributeTypeEnum::TEXT->value
                && $attribute->validation
            ) {
                if ($attribute->validation === 'decimal') {
                    $validations[] = new Decimal;
                } elseif ($attribute->validation === 'regex') {
                    if (Regex::isUsable($attribute->regex)) {
                        $validations[] = 'regex:'.$attribute->regex;
                    }
                } else {
                    $validations[] = $attribute->validation;
                }
            }

            if ($attribute->type == AttributeTypeEnum::PRICE->value) {
                $validations[] = new Decimal;
            }

            if (
                $attribute->type == AttributeTypeEnum::IMAGE->value
                && $this->hasFile($attribute->code)
            ) {
                $validations[] = 'mimes:bmp,jpeg,jpg,png,webp';
                $validations[] = 'max:'.(core()->getConfigData('catalog.products.attribute.image_attribute_upload_size') ?: '2048');
            }

            if (
                $attribute->type == AttributeTypeEnum::FILE->value
                && $this->hasFile($attribute->code)
            ) {
                $validations[] = 'file';
                $validations[] = 'max:'.(core()->getConfigData('catalog.products.attribute.file_attribute_upload_size') ?: '2048');
            }

            if ($attribute->is_unique) {
                array_push($validations, function ($field, $value, $fail) use ($attribute) {
                    if (
                        ! $this->productAttributeValueRepository->isValueUnique(
                            $this->id,
                            $attribute->id,
                            $attribute->column_name,
                            request($attribute->code)
                        )
                    ) {
                        $fail(trans('admin::app.catalog.products.index.already-taken', ['name' => ':attribute']));
                    }
                });
            }

            $this->rules[$attribute->code] = $validations;
        }

        return $this->rules;
    }

    /**
     * Get the custom messages for the validation rules.
     */
    public function messages(): array
    {
        return [
            'variants.*.sku.unique' => trans('admin::app.catalog.products.index.already-taken', ['name' => ':attribute']),
            'videos.files.*' => trans('admin::app.catalog.products.edit.videos.error', ['max' => $this->maxVideoFileSize]),
            'videos.files.*.mimetypes' => trans('admin::app.components.media.videos.not-allowed-error', ['types' => product_video()->getAllowedExtensions()->implode(', ')]),
        ];
    }

    /**
     * Get the display names of the validated attributes.
     */
    public function attributes(): array
    {
        return [
            'images.files.*' => trans('admin::app.components.media.images.image'),
            'images.meta.*.alt_text' => trans('admin::app.components.media.images.seo.alt-text'),
            'images.meta.*.file_name' => trans('admin::app.components.media.images.seo.file-name'),
            'videos.files.*' => trans('admin::app.components.media.videos.video'),
            'videos.meta.*.file_name' => trans('admin::app.components.media.images.seo.file-name'),
            'variants.*.sku' => trans('admin::app.catalog.products.index.datagrid.sku'),
            'variants.*.images.files.*' => trans('admin::app.components.media.images.image'),
        ];
    }

    /**
     * Whether a media attribute keeps the file it already holds, the edit form sending none.
     */
    protected function keepsStoredMedia(Attribute $attribute): bool
    {
        return in_array($attribute->type, [AttributeTypeEnum::IMAGE->value, AttributeTypeEnum::FILE->value], true)
            && ! $this->hasFile($attribute->code)
            && ! empty($this->product[$attribute->code]);
    }

    /**
     * Keep locale-scoped values in a locale the channel being edited has, which is where the product
     * is read from.
     */
    protected function prepareForValidation(): void
    {
        $channel = core()->getAllChannels()->firstWhere('code', $this->input('channel') ?: core()->getDefaultChannelCode());

        if (
            ! $channel
            || ! $this->filled('locale')
        ) {
            return;
        }

        $this->merge([
            'locale' => $channel->resolveLocaleCode($this->input('locale')),
        ]);
    }

    /**
     * Handle a passed validation attempt.
     */
    protected function passedValidation(): void
    {
        $tinyMCEFields = $this->productEditableAttributes
            ->filter(fn ($attribute) => $attribute->type === AttributeTypeEnum::TEXTAREA->value && $attribute->enable_wysiwyg)
            ->pluck('code')
            ->toArray();

        foreach ($tinyMCEFields as $field) {
            if ($this->has($field)) {
                $this->merge([
                    $field => clean_content($this->get($field)),
                ]);
            }
        }
    }
}
