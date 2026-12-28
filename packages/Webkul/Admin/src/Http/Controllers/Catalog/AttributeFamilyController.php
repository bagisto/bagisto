<?php

namespace Webkul\Admin\Http\Controllers\Catalog;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Catalog\AttributeFamilyDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Attribute\Models\AttributeFamily;
use Webkul\Attribute\Repositories\AttributeFamilyRepository;
use Webkul\Attribute\Repositories\AttributeRepository;
use Webkul\Core\Rules\Code;

class AttributeFamilyController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected AttributeFamilyRepository $attributeFamilyRepository,
        protected AttributeRepository $attributeRepository
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(AttributeFamilyDataGrid::class)->process();
        }

        return view('admin::catalog.families.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        $attributeFamily = $this->attributeFamilyRepository
            ->with([
                'attribute_groups.custom_attributes',
            ])
            ->findOneByField(
                'code',
                AttributeFamily::DEFAULT_CODE
            );

        $attributeFamily ??= $this->attributeFamilyRepository
            ->with([
                'attribute_groups.custom_attributes',
            ])
            ->first();

        $customAttributes = $this->attributeRepository->all(['id', 'code', 'admin_name', 'type', 'is_user_defined']);

        return view('admin::catalog.families.create', compact('attributeFamily', 'customAttributes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $this->acceptLegacyGroupNames();

        $this->validate(request(), [
            'code' => ['required', 'max:255', 'unique:attribute_families,code', new Code],
            'name' => 'required|max:255',
            'attribute_groups.*.code' => 'required|max:255',
            'attribute_groups.*.admin_name' => 'required|max:255',
            'attribute_groups.*.*.name' => 'nullable|string|max:65535',
            'attribute_groups.*.column' => 'required|in:1,2',
        ]);

        Event::dispatch('catalog.attribute_family.create.before');

        $attributeFamily = $this->attributeFamilyRepository->create([
            'attribute_groups' => request('attribute_groups'),
            'code' => request('code'),
            'name' => request('name'),
        ]);

        Event::dispatch('catalog.attribute_family.create.after', $attributeFamily);

        session()->flash('success', trans('admin::app.catalog.families.create-success'));

        return redirect()->route('admin.catalog.families.index');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return View
     */
    public function edit(int $id)
    {
        $attributeFamily = $this->attributeFamilyRepository->with(['attribute_groups.custom_attributes'])->findOrFail($id, ['*']);

        $customAttributes = $this->attributeRepository->all(['id', 'code', 'admin_name', 'type', 'is_user_defined']);

        return view('admin::catalog.families.edit', compact('attributeFamily', 'customAttributes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return RedirectResponse
     */
    public function update(int $id)
    {
        $this->acceptLegacyGroupNames();

        $this->validate(request(), [
            'code' => ['required', 'max:255', 'unique:attribute_families,code,'.$id, new Code],
            'name' => 'required|max:255',
            'attribute_groups.*.code' => 'required|max:255',
            'attribute_groups.*.admin_name' => 'required|max:255',
            'attribute_groups.*.*.name' => 'nullable|string|max:65535',
            'attribute_groups.*.column' => 'required|in:1,2',
        ]);

        Event::dispatch('catalog.attribute_family.update.before', $id);

        $attributeFamily = $this->attributeFamilyRepository->update([
            'attribute_groups' => request('attribute_groups'),
            'name' => request('name'),
        ], $id);

        Event::dispatch('catalog.attribute_family.update.after', $attributeFamily);

        session()->flash('success', trans('admin::app.catalog.families.update-success'));

        return redirect()->route('admin.catalog.families.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $attributeFamily = $this->attributeFamilyRepository->findOrFail($id);

        if ($attributeFamily->code === AttributeFamily::DEFAULT_CODE) {
            return new JsonResponse([
                'message' => trans('admin::app.catalog.families.default-delete-error'),
            ], 400);
        }

        if ($attributeFamily->products()->count()) {
            return new JsonResponse([
                'message' => trans('admin::app.catalog.families.attribute-product-error'),
            ], 400);
        }

        try {
            Event::dispatch('catalog.attribute_family.delete.before', $id);

            $this->attributeFamilyRepository->delete($id);

            Event::dispatch('catalog.attribute_family.delete.after', $id);

            return new JsonResponse([
                'message' => trans('admin::app.catalog.families.delete-success'),
            ]);
        } catch (\Exception $e) {
            report($e);
        }

        return new JsonResponse([
            'message' => trans('admin::app.catalog.families.delete-failed', ['name' => 'admin::app.catalog.families.family']),
        ], 500);
    }

    /**
     * Take a group posted with a name and no admin name, as the form posted it before groups were translated.
     *
     * @deprecated Post each group's `admin_name`.
     */
    protected function acceptLegacyGroupNames(): void
    {
        $groups = request('attribute_groups');

        if (! is_array($groups)) {
            return;
        }

        request()->merge([
            'attribute_groups' => array_map(function ($group) {
                if (
                    is_array($group)
                    && is_string($group['name'] ?? null)
                    && ! array_key_exists('admin_name', $group)
                ) {
                    $group['admin_name'] = $group['name'];
                }

                return $group;
            }, $groups),
        ]);
    }
}
