<?php

namespace Webkul\User\Repositories;

use Illuminate\Support\Facades\Storage;
use Webkul\Core\Eloquent\Repository;
use Webkul\User\Contracts\Admin;

class AdminRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return Admin::class;
    }

    /**
     * Delete an admin along with their photo.
     *
     * @param  int  $id
     * @return int
     */
    public function delete($id)
    {
        $admin = $this->findOrFail($id);

        $deleted = parent::delete($id);

        if ($admin->image) {
            Storage::delete($admin->image);
        }

        return $deleted;
    }

    /**
     * Count admins with all access.
     */
    public function countAdminsWithAllAccess(): int
    {
        return $this->getModel()
            ->leftJoin('roles', 'admins.role_id', '=', 'roles.id')
            ->where('roles.permission_type', 'all')
            ->get()
            ->count();
    }

    /**
     * Count admins with all access and active status.
     */
    public function countAdminsWithAllAccessAndActiveStatus(): int
    {
        return $this->getModel()
            ->leftJoin('roles', 'admins.role_id', '=', 'roles.id')
            ->where('admins.status', 1)
            ->where('roles.permission_type', 'all')
            ->get()
            ->count();
    }
}
