<?php

namespace Webkul\Admin\Http\Controllers\Settings;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Settings\RolesDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\User\Repositories\AdminRepository;
use Webkul\User\Repositories\RoleRepository;

class RoleController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected RoleRepository $roleRepository,
        protected AdminRepository $adminRepository
    ) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(RolesDataGrid::class)->process();
        }

        return view('admin::settings.roles.index');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return View
     */
    public function create()
    {
        return view('admin::settings.roles.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $this->validate(request(), [
            'name' => 'required|max:255',
            'permission_type' => 'required|in:all,custom',
            'description' => 'required|max:255',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ]);

        if (request('permission_type') == 'custom') {
            $this->validate(request(), [
                'permissions' => 'required',
            ]);
        }

        if (! bouncer()->canGrantPermissions(request('permission_type'), (array) request('permissions'))) {
            return $this->cannotGrantRedirectResponse();
        }

        Event::dispatch('user.role.create.before');

        $data = request()->only([
            'name',
            'description',
            'permission_type',
            'permissions',
        ]);

        $role = $this->roleRepository->create($data);

        Event::dispatch('user.role.create.after', $role);

        session()->flash('success', trans('admin::app.settings.roles.create-success'));

        return redirect()->route('admin.settings.roles.index');
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return View|RedirectResponse
     */
    public function edit(int $id)
    {
        $role = $this->roleRepository->findOrFail($id);

        if (! bouncer()->canGrantRole($role)) {
            return $this->cannotGrantRedirectResponse();
        }

        return view('admin::settings.roles.edit', compact('role'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @return RedirectResponse
     */
    public function update(int $id)
    {
        $this->validate(request(), [
            'name' => 'required|max:255',
            'permission_type' => 'required|in:all,custom',
            'description' => 'required|max:255',
            'permissions' => 'array',
            'permissions.*' => 'string',
        ]);

        $role = $this->roleRepository->findOrFail($id);

        if (
            ! bouncer()->canGrantRole($role)
            || ! bouncer()->canGrantPermissions(request('permission_type'), (array) request('permissions'))
        ) {
            return $this->cannotGrantRedirectResponse();
        }

        $isChangedFromAll = request('permission_type') == 'custom' && $role->permission_type == 'all';

        if (
            $isChangedFromAll
            && $this->adminRepository->countAdminsWithAllAccess() === 1
        ) {
            session()->flash('error', trans('admin::app.settings.roles.being-used'));

            return redirect()->route('admin.settings.roles.index');
        }

        $data = array_merge(request()->only([
            'name',
            'description',
            'permission_type',
        ]), [
            'permissions' => request()->has('permissions') ? request('permissions') : [],
        ]);

        Event::dispatch('user.role.update.before', $id);

        $role = $this->roleRepository->update($data, $id);

        Event::dispatch('user.role.update.after', $role);

        session()->flash('success', trans('admin::app.settings.roles.update-success'));

        return redirect()->route('admin.settings.roles.index');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $id): JsonResponse
    {
        $role = $this->roleRepository->findOrFail($id);

        if (! bouncer()->canGrantRole($role)) {
            return new JsonResponse([
                'message' => trans('admin::app.settings.roles.permissions-not-grantable'),
            ], 403);
        }

        if ($role->admins->count() >= 1) {
            return new JsonResponse(['message' => trans('admin::app.settings.roles.being-used', [
                'name' => 'admin::app.settings.roles.index.title',
                'source' => 'admin::app.settings.roles.index.admin-user',
            ])], 400);
        }

        if ($this->roleRepository->count() == 1) {
            return new JsonResponse([
                'message' => trans(
                    'admin::app.settings.roles.last-delete-error'
                ),
            ], 400);
        }

        try {
            Event::dispatch('user.role.delete.before', $id);

            $this->roleRepository->delete($id);

            Event::dispatch('user.role.delete.after', $id);

            return new JsonResponse(['message' => trans('admin::app.settings.roles.delete-success')]);
        } catch (\Exception) {
        }

        return new JsonResponse([
            'message' => trans(
                'admin::app.settings.roles.delete-failed'
            ),
        ], 500);
    }

    /**
     * Redirect back to the roles with an error, when the admin would grant permissions they do not hold.
     */
    protected function cannotGrantRedirectResponse(): RedirectResponse
    {
        session()->flash('error', trans('admin::app.settings.roles.permissions-not-grantable'));

        return redirect()->route('admin.settings.roles.index');
    }
}
