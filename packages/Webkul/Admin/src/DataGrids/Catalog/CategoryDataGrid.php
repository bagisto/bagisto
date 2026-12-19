<?php

namespace Webkul\Admin\DataGrids\Catalog;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\Category\Repositories\CategoryRepository;
use Webkul\DataGrid\DataGrid;

class CategoryDataGrid extends DataGrid
{
    /**
     * Index.
     *
     * @var string
     */
    protected $primaryColumn = 'category_id';

    /**
     * Constructor for the class.
     *
     * @return void
     */
    public function __construct(protected CategoryRepository $categoryRepository) {}

    /**
     * Prepare query builder.
     *
     * @return Builder
     */
    public function prepareQueryBuilder()
    {
        $queryBuilder = DB::table('categories')
            ->select(
                'categories.id as category_id',
                'category_translations.name',
                'parent_translations.name as parent_name',
                'categories.position',
                'categories.status',
                'category_translations.locale',
            )
            ->leftJoin('category_translations', function ($join): void {
                $join->on('categories.id', '=', 'category_translations.category_id')
                    ->where('category_translations.locale', '=', app()->getLocale());
            })
            ->leftJoin('categories as parent_categories', 'parent_categories.id', '=', 'categories.parent_id')
            ->leftJoin('category_translations as parent_translations', function ($join): void {
                $join->on('parent_categories.id', '=', 'parent_translations.category_id')
                    ->where('parent_translations.locale', '=', app()->getLocale());
            })
            ->where('category_translations.locale', app()->getLocale())
            ->groupBy(
                'categories.id',
                'category_translations.name',
                'parent_translations.name',
                'categories.position',
                'categories.status',
                'category_translations.locale'
            );

        $this->addFilter('category_id', 'categories.id');
        $this->addFilter('name', 'category_translations.name');
        $this->addFilter('parent_name', 'parent_translations.name');
        $this->addFilter('position', 'categories.position');
        $this->addFilter('status', 'categories.status');

        return $queryBuilder;
    }

    /**
     * Add columns.
     *
     * @return void
     */
    public function prepareColumns()
    {
        $this->addColumn([
            'index' => 'category_id',
            'label' => trans('admin::app.catalog.categories.index.datagrid.id'),
            'type' => 'integer',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'name',
            'label' => trans('admin::app.catalog.categories.index.datagrid.name'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'parent_name',
            'label' => trans('admin::app.catalog.categories.index.datagrid.parent-category'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => $this->getParentCategoryOptions(),
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'position',
            'label' => trans('admin::app.catalog.categories.index.datagrid.position'),
            'type' => 'integer',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'status',
            'label' => trans('admin::app.catalog.categories.index.datagrid.status'),
            'type' => 'boolean',
            'filterable' => true,
            'filterable_options' => [
                [
                    'label' => trans('admin::app.catalog.categories.index.datagrid.active'),
                    'value' => 1,
                ],
                [
                    'label' => trans('admin::app.catalog.categories.index.datagrid.inactive'),
                    'value' => 0,
                ],
            ],
            'sortable' => true,
            'closure' => function ($value): string {
                if ($value->status) {
                    return '<span class="badge badge-md badge-success">'.trans('admin::app.catalog.categories.index.datagrid.active').'</span>';
                }

                return '<span class="badge badge-md badge-danger">'.trans('admin::app.catalog.categories.index.datagrid.inactive').'</span>';
            },
        ]);
    }

    /**
     * Prepare actions.
     *
     * @return void
     */
    public function prepareActions()
    {
        if (bouncer()->hasPermission('catalog.categories.edit')) {
            $this->addAction([
                'icon' => 'icon-edit',
                'title' => trans('admin::app.catalog.categories.index.datagrid.edit'),
                'method' => 'GET',
                'url' => function ($row) {
                    return route('admin.catalog.categories.edit', $row->category_id);
                },
            ]);
        }

        if (bouncer()->hasPermission('catalog.categories.delete')) {
            $this->addAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.catalog.categories.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => function ($row) {
                    return route('admin.catalog.categories.delete', $row->category_id);
                },
            ]);
        }

        if (bouncer()->hasPermission('catalog.categories.delete')) {
            $this->addMassAction([
                'title' => trans('admin::app.catalog.categories.index.datagrid.delete'),
                'method' => 'POST',
                'url' => route('admin.catalog.categories.mass_delete'),
            ]);
        }

        if (bouncer()->hasPermission('catalog.categories.edit')) {
            $this->addMassAction([
                'title' => trans('admin::app.catalog.categories.index.datagrid.update-status'),
                'method' => 'POST',
                'url' => route('admin.catalog.categories.mass_update'),
                'options' => [
                    [
                        'label' => trans('admin::app.catalog.categories.index.datagrid.active'),
                        'value' => 1,
                    ], [
                        'label' => trans('admin::app.catalog.categories.index.datagrid.inactive'),
                        'value' => 0,
                    ],
                ],
            ]);
        }
    }

    /**
     * Names of the categories that have children, in the current locale, as parent filter options.
     */
    protected function getParentCategoryOptions(): array
    {
        $parentIds = $this->categoryRepository->pluck('parent_id')
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $this->categoryRepository->findWhereIn('id', $parentIds)
            ->map(fn ($category) => $category->translate(app()->getLocale())?->name)
            ->filter()
            ->unique()
            ->sort()
            ->map(fn ($name): array => [
                'label' => $name,
                'value' => $name,
            ])
            ->values()
            ->toArray();
    }
}
