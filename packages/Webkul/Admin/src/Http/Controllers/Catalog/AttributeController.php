<?php

namespace Webkul\Admin\Http\Controllers\Catalog;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\NestedRules;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Catalog\AttributeDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Attribute\Enums\AttributeTypeEnum;
use Webkul\Attribute\Enums\SwatchTypeEnum;
use Webkul\Attribute\Enums\ValidationEnum;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Helpers\MediaFileName;
use Webkul\Core\Rules\Code;
use Webkul\Core\Rules\Regex;
use Webkul\Product\Repositories\ProductRepository;

class AttributeController extends Controller
{
    /**
     * Boolean fields on the attribute form that must default to false when
     * absent from the request (e.g., when a checkbox is unchecked).
     */
    const BOOLEAN_FIELDS = [
        'is_required',
        'is_unique',
        'is_filterable',
        'is_configurable',
        'is_visible_on_front',
        'is_comparable',
        'value_per_locale',
        'value_per_channel',
        'enable_wysiwyg',
    ];

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected AttributeRepository $attributeRepository,
        protected ProductRepository $productRepository
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(AttributeDataGrid::class)->process();
        }

        return view('admin::catalog.attributes.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        $locales = core()->getAllLocales();

        $attributeTypes = AttributeTypeEnum::getValues();

        $swatchTypes = SwatchTypeEnum::getValues();

        $validations = ValidationEnum::getValues();

        return view('admin::catalog.attributes.create', compact('locales', 'attributeTypes', 'swatchTypes', 'validations'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $rules = [
            'code' => ['required', 'max:255', 'not_in:type,attribute_family_id', 'unique:attributes,code', new Code],
            'admin_name' => 'required|max:255',
            'type' => 'required',
            'options.*.swatch_value' => $this->swatchValueRules(),
            'options.*.swatch_alt' => ['nullable', 'string', 'max:255'],
            'options.*.swatch_file_name' => ['nullable', 'string', 'max:'.MediaFileName::MAX_LENGTH],
            'regex' => ['nullable', 'required_if:validation,regex', new Regex],
        ];

        if (request('type') === 'boolean') {
            $rules['default_value'] = 'in:0,1';
        }

        $this->validate(request(), $rules, [], ['options.*.swatch_value' => trans('admin::app.catalog.attributes.create.option.image')]);

        $requestData = request()->all();

        $requestData['default_value'] ??= null;

        foreach (self::BOOLEAN_FIELDS as $field) {
            $requestData[$field] = request()->boolean($field);
        }

        Event::dispatch('catalog.attribute.create.before');

        $attribute = $this->attributeRepository->create($requestData);

        Event::dispatch('catalog.attribute.create.after', $attribute);

        session()->flash('success', trans('admin::app.catalog.attributes.create-success'));

        return redirect()->route('admin.catalog.attributes.index');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return View
     */
    public function edit(int $id)
    {
        $attribute = $this->attributeRepository->findOrFail($id);

        $locales = core()->getAllLocales();

        $attributeTypes = AttributeTypeEnum::getValues();

        $swatchTypes = SwatchTypeEnum::getValues();

        $validations = ValidationEnum::getValues();

        return view('admin::catalog.attributes.edit', compact('attribute', 'locales', 'attributeTypes', 'swatchTypes', 'validations'));
    }

    /**
     * Get the options of an attribute, each image swatch linked to its stored file.
     */
    public function getAttributeOptions(int $id): JsonResponse
    {
        $attribute = $this->attributeRepository->findOrFail($id);

        return new JsonResponse($attribute->options()->orderBy('sort_order')->get());
    }

    /**
     * Update the specified resource in storage.
     *
     * @return RedirectResponse
     */
    public function update(int $id)
    {
        $rules = [
            'code' => ['required', 'max:255', 'unique:attributes,code,'.$id, new Code],
            'admin_name' => 'required|max:255',
            'type' => 'required',
            'options.*.swatch_value' => $this->swatchValueRules(),
            'options.*.swatch_alt' => ['nullable', 'string', 'max:255'],
            'options.*.swatch_file_name' => ['nullable', 'string', 'max:'.MediaFileName::MAX_LENGTH],
            'regex' => ['nullable', 'required_if:validation,regex', new Regex],
        ];

        if (request('type') === 'boolean') {
            $rules['default_value'] = 'in:0,1';
        }

        $this->validate(request(), $rules, [], ['options.*.swatch_value' => trans('admin::app.catalog.attributes.edit.option.image')]);

        $requestData = request()->all();

        $requestData['default_value'] ??= null;

        foreach (self::BOOLEAN_FIELDS as $field) {
            if (
                in_array($field, [
                    'is_unique',
                    'value_per_locale',
                    'value_per_channel',
                ])
                && ! request()->has($field)
            ) {
                unset($requestData[$field]);

                continue;
            }

            $requestData[$field] = request()->boolean($field);
        }

        Event::dispatch('catalog.attribute.update.before', $id);

        $attribute = $this->attributeRepository->update($requestData, $id);

        Event::dispatch('catalog.attribute.update.after', $attribute);

        session()->flash('success', trans('admin::app.catalog.attributes.update-success'));

        return redirect()->route('admin.catalog.attributes.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $attribute = $this->attributeRepository->findOrFail($id);

        if (! $attribute->is_user_defined) {
            return response()->json([
                'message' => trans('admin::app.catalog.attributes.user-define-error'),
            ], 400);
        }

        try {
            Event::dispatch('catalog.attribute.delete.before', $id);

            $this->attributeRepository->delete($id);

            Event::dispatch('catalog.attribute.delete.after', $id);

            return new JsonResponse([
                'message' => trans('admin::app.catalog.attributes.delete-success'),
            ]);
        } catch (\Exception) {
        }

        return new JsonResponse([
            'message' => trans('admin::app.catalog.attributes.delete-failed'),
        ], 500);
    }

    /**
     * Remove the specified resources from database.
     */
    public function massDestroy(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $indices = $massDestroyRequest->input('indices');

        foreach ($indices as $index) {
            $attribute = $this->attributeRepository->find($index);

            if (! $attribute->is_user_defined) {
                return response()->json([
                    'message' => trans('admin::app.catalog.attributes.delete-failed'),
                ], 422);
            }
        }

        try {
            foreach ($indices as $index) {
                Event::dispatch('catalog.attribute.delete.before', $index);

                $this->attributeRepository->delete($index);

                Event::dispatch('catalog.attribute.delete.after', $index);
            }

            return new JsonResponse([
                'message' => trans('admin::app.catalog.attributes.index.datagrid.mass-delete-success'),
            ]);
        } catch (\Exception) {
            return new JsonResponse([
                'message' => trans('admin::app.catalog.attributes.delete-failed'),
            ], 500);
        }
    }

    /**
     * Get super attributes of product.
     *
     * @return JsonResponse
     */
    public function productSuperAttributes(int $id)
    {
        $product = $this->productRepository->findOrFail($id);

        $superAttributes = $this->productRepository->getSuperAttributes($product);

        return response()->json([
            'data' => $superAttributes,
        ]);
    }

    /**
     * Get the rules of an option's swatch value, which must be an image when it is an upload.
     */
    protected function swatchValueRules(): NestedRules
    {
        return Rule::forEach(fn ($value): array => $value instanceof UploadedFile
            ? ['image', 'mimes:bmp,jpeg,jpg,png,webp']
            : ['nullable']
        );
    }
}
