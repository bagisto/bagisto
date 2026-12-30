<?php

namespace Webkul\Admin\DataGrids\CMS;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Webkul\DataGrid\DataGrid;

class CMSPageDataGrid extends DataGrid
{
    /**
     * Prepare query builder.
     *
     * @return Builder
     */
    public function prepareQueryBuilder()
    {
        $currentLocale = app()->getLocale();

        $queryBuilder = DB::table('cms_pages')
            ->select(
                'cms_pages.id',
                'cms_page_translations.page_title',
                'cms_page_translations.url_key',
                'cms_page_translations.locale'
            )
            ->addSelect(DB::raw(db_grammar()->groupConcat(DB::getTablePrefix().'channel_translations.name', ', ', false, DB::getTablePrefix().'channel_translations.name').' as channel'))
            ->join('cms_page_translations', function ($join) use ($currentLocale): void {
                $join->on('cms_pages.id', '=', 'cms_page_translations.cms_page_id')
                    ->where('cms_page_translations.locale', '=', $currentLocale);
            })
            ->leftJoin('cms_page_channels', 'cms_pages.id', '=', 'cms_page_channels.cms_page_id')
            ->leftJoin('channel_translations', function ($join) use ($currentLocale): void {
                $join->on('cms_page_channels.channel_id', '=', 'channel_translations.channel_id')
                    ->where('channel_translations.locale', '=', $currentLocale);
            })
            ->groupBy(
                'cms_pages.id',
                'cms_page_translations.locale',
                'cms_page_translations.page_title',
                'cms_page_translations.url_key'
            );

        $this->addFilter('id', 'cms_pages.id');
        $this->addFilter('channel', 'cms_page_channels.channel_id');
        $this->addFilter('locale', 'cms_page_translations.locale');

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
            'index' => 'id',
            'label' => trans('admin::app.cms.index.datagrid.id'),
            'type' => 'integer',
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'channel',
            'label' => trans('admin::app.cms.index.datagrid.channel'),
            'type' => 'string',
            'filterable' => true,
            'filterable_type' => 'dropdown',
            'filterable_options' => collect(core()->getAllChannels())
                ->map(fn ($channel): array => ['label' => $channel->name, 'value' => $channel->id])
                ->values()
                ->toArray(),
            'sortable' => false,
        ]);

        $this->addColumn([
            'index' => 'page_title',
            'label' => trans('admin::app.cms.index.datagrid.page-title'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);

        $this->addColumn([
            'index' => 'url_key',
            'label' => trans('admin::app.cms.index.datagrid.url-key'),
            'type' => 'string',
            'searchable' => true,
            'filterable' => true,
            'sortable' => true,
        ]);
    }

    /**
     * Prepare actions.
     *
     * @return void
     */
    public function prepareActions()
    {
        $this->addAction([
            'icon' => 'icon-view',
            'title' => trans('admin::app.cms.index.datagrid.view'),
            'method' => 'GET',
            'index' => 'url_key',
            'target' => '_blank',
            'url' => function ($row): string {
                return route('shop.cms.page', $row->url_key);
            },
        ]);

        if (bouncer()->hasPermission('cms.edit')) {
            $this->addAction([
                'icon' => 'icon-edit',
                'title' => trans('admin::app.cms.index.datagrid.edit'),
                'method' => 'GET',
                'url' => function ($row): string {
                    return route('admin.cms.edit', $row->id);
                },
            ]);
        }

        if (bouncer()->hasPermission('cms.delete')) {
            $this->addAction([
                'icon' => 'icon-delete',
                'title' => trans('admin::app.cms.index.datagrid.delete'),
                'method' => 'DELETE',
                'url' => function ($row): string {
                    return route('admin.cms.delete', $row->id);
                },
            ]);
        }
    }

    /**
     * Prepare mass actions.
     *
     * @return void
     */
    public function prepareMassActions()
    {
        if (bouncer()->hasPermission('cms.delete')) {
            $this->addMassAction([
                'title' => trans('admin::app.cms.index.datagrid.delete'),
                'method' => 'POST',
                'url' => route('admin.cms.mass_delete'),
            ]);
        }
    }
}
