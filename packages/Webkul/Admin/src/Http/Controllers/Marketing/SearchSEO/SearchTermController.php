<?php

namespace Webkul\Admin\Http\Controllers\Marketing\SearchSEO;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\Marketing\SearchSEO\SearchTermDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\Marketing\Repositories\SearchTermRepository;

class SearchTermController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(public SearchTermRepository $searchTermRepository) {}

    /**
     * Display a listing of the resource.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(SearchTermDataGrid::class)->process();
        }

        return view('admin::marketing.search-seo.search-terms.index');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(): JsonResponse
    {
        $this->validate(request(), [
            'term' => 'required|max:255',
            'redirect_url' => 'url:http,https',
            'channel_id' => 'required|exists:channels,id',
            'locale' => 'required|exists:locales,code',
        ]);

        Event::dispatch('marketing.search_seo.search_terms.create.before');

        $searchTerm = $this->searchTermRepository->create(request()->only([
            'term',
            'redirect_url',
            'channel_id',
            'locale',
        ]));

        Event::dispatch('marketing.search_seo.search_terms.create.after', $searchTerm);

        return new JsonResponse([
            'message' => trans('admin::app.marketing.search-seo.search-terms.index.create.success'),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(): JsonResponse
    {
        $id = request()->id;

        $this->validate(request(), [
            'term' => 'required|max:255',
            'redirect_url' => 'url:http,https',
            'channel_id' => 'required|exists:channels,id',
            'locale' => 'required|exists:locales,code',
        ]);

        Event::dispatch('marketing.search_seo.search_terms.update.before', $id);

        $searchTerm = $this->searchTermRepository->update(request()->only([
            'term',
            'results',
            'uses',
            'redirect_url',
            'channel_id',
            'locale',
        ]), $id);

        Event::dispatch('marketing.search_seo.search_terms.update.after', $searchTerm);

        return new JsonResponse([
            'message' => trans('admin::app.marketing.search-seo.search-terms.index.edit.success'),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return JsonResponse
     */
    public function destroy($id)
    {
        try {
            Event::dispatch('marketing.search_seo.search_terms.delete.before', $id);

            $this->searchTermRepository->delete($id);

            Event::dispatch('marketing.search_seo.search_terms.delete.after', $id);

            return response()->json([
                'message' => trans('admin::app.marketing.search-seo.search-terms.index.edit.delete-success'),
            ], 200);
        } catch (\Exception) {
        }

        return response()->json([
            'message' => trans('admin::app.marketing.search-seo.search-terms.delete-failed'),
        ], 500);
    }

    /**
     * Mass delete the search terms.
     */
    public function massDestroy(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $searchTermIds = $massDestroyRequest->input('indices');

        try {
            foreach ($searchTermIds as $searchTermId) {
                $searchTerm = $this->searchTermRepository->find($searchTermId);

                if (isset($searchTerm)) {
                    Event::dispatch('marketing.search_seo.search_terms.delete.before', $searchTermId);

                    $this->searchTermRepository->delete($searchTermId);

                    Event::dispatch('marketing.search_seo.search_terms.delete.after', $searchTermId);
                }
            }

            return new JsonResponse([
                'message' => trans('admin::app.marketing.search-seo.search-terms.index.datagrid.mass-delete-success'),
            ]);
        } catch (\Exception $e) {
            return new JsonResponse([
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}
