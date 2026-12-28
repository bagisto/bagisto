<?php

namespace Webkul\Admin\Http\Controllers\CMS;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Event;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Webkul\Admin\DataGrids\CMS\CMSPageDataGrid;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Admin\Http\Requests\MassDestroyRequest;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Core\Rules\Slug;

class PageController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected PageRepository $pageRepository) {}

    /**
     * Loads the index page showing the static pages resources.
     *
     * @return View|JsonResponse|BinaryFileResponse
     */
    public function index()
    {
        if (request()->ajax()) {
            return datagrid(CMSPageDataGrid::class)->process();
        }

        return view('admin::cms.index');
    }

    /**
     * To create a new CMS page.
     *
     * @return View
     */
    public function create()
    {
        return view('admin::cms.create');
    }

    /**
     * To store a new CMS page in storage.
     *
     * @return RedirectResponse
     */
    public function store()
    {
        $this->validate(request(), [
            'url_key' => ['required', 'max:255', new Slug, $this->uniqueUrlKeyRule()],
            'page_title' => 'required|max:255',
            'html_content' => 'required',
            'channels' => 'required|array|min:1',
        ]);

        Event::dispatch('cms.page.create.before');

        $data = request()->only([
            'page_title',
            'channels',
            'html_content',
            'meta_title',
            'url_key',
            'meta_keywords',
            'meta_description',
        ]);

        $data['html_content'] = clean_content($data['html_content']);

        $page = $this->pageRepository->create($data);

        Event::dispatch('cms.page.create.after', $page);

        session()->flash('success', trans('admin::app.cms.create-success'));

        return redirect()->route('admin.cms.index');
    }

    /**
     * To edit a previously created CMS page.
     *
     * @return View
     */
    public function edit(int $id)
    {
        $page = $this->pageRepository->findOrFail($id);

        return view('admin::cms.edit', compact('page'));
    }

    /**
     * To update the previously created CMS page in storage.
     *
     * @return RedirectResponse
     */
    public function update(int $id)
    {
        $locale = core()->getRequestedLocaleCode();

        $this->validate(request(), [
            $locale.'.url_key' => ['required', 'max:255', new Slug, $this->uniqueUrlKeyRule($id)],
            $locale.'.page_title' => 'required|max:255',
            $locale.'.html_content' => 'required',
            'channels' => 'required|array|min:1',
        ]);

        Event::dispatch('cms.page.update.before', $id);

        $localeData = request()->input($locale);

        $localeData['html_content'] = clean_content($localeData['html_content']);

        $page = $this->pageRepository->update([
            $locale => $localeData,
            'channels' => request()->input('channels'),
            'locale' => $locale,
        ], $id);

        Event::dispatch('cms.page.update.after', $page);

        session()->flash('success', trans('admin::app.cms.update-success'));

        return redirect()->route('admin.cms.index');
    }

    /**
     * To delete the previously create CMS page.
     */
    public function delete(int $id): JsonResponse
    {
        try {
            Event::dispatch('cms.page.delete.before', $id);

            $this->pageRepository->delete($id);

            Event::dispatch('cms.page.delete.after', $id);

            return new JsonResponse(['message' => trans('admin::app.cms.delete-success')]);
        } catch (\Exception) {
            return new JsonResponse(['message' => trans('admin::app.cms.no-resource')]);
        }
    }

    /**
     * To mass delete the CMS resource from storage.
     */
    public function massDelete(MassDestroyRequest $massDestroyRequest): JsonResponse
    {
        $indices = $massDestroyRequest->input('indices');

        foreach ($indices as $index) {
            Event::dispatch('cms.page.delete.before', $index);

            $this->pageRepository->delete($index);

            Event::dispatch('cms.page.delete.after', $index);
        }

        return new JsonResponse([
            'message' => trans('admin::app.cms.index.datagrid.mass-delete-success'),
        ], 200);
    }

    /**
     * Build the rule refusing a url key another page already uses in one of the requested channels.
     */
    protected function uniqueUrlKeyRule(?int $id = null): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($id): void {
            if (! is_string($value)) {
                return;
            }

            $channelIds = array_filter((array) request()->input('channels', []), is_numeric(...));

            if (! $this->pageRepository->isUrlKeyUniqueInChannels($id, $value, $channelIds)) {
                $fail(trans('admin::app.cms.index.already-taken', ['name' => trans('admin::app.cms.create.url-key')]));
            }
        };
    }
}
