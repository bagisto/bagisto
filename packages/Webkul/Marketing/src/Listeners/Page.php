<?php

namespace Webkul\Marketing\Listeners;

use Illuminate\Support\Facades\Event;
use Webkul\CMS\Repositories\PageRepository;
use Webkul\Marketing\Repositories\URLRewriteRepository;

class Page
{
    /**
     * The status code of a permanent redirect.
     *
     * @var int
     */
    const PERMANENT_REDIRECT_CODE = 301;

    /**
     * Create a new listener instance.
     */
    public function __construct(
        protected PageRepository $pageRepository,
        protected URLRewriteRepository $urlRewriteRepository
    ) {}

    /**
     * After page is created, drop the redirects away from its url key in every locale it was created in.
     *
     * @param  \Webkul\CMS\Contracts\Page  $page
     * @return void
     */
    public function afterCreate($page)
    {
        foreach ($page->translations as $translation) {
            $this->deleteURLRewritesFrom($translation->url_key, $translation->locale);
        }
    }

    /**
     * Before page is updated, drop the redirects away from its new url key, then redirect the old one to it.
     *
     * @param  int  $id
     * @return void
     */
    public function beforeUpdate($id)
    {
        $locale = request()->input('locale');

        $page = $this->pageRepository->find($id);

        $translations = $page->translate($locale);

        $currentURLKey = request()->input($locale.'.url_key');

        if (($translations['url_key'] ?? null) === $currentURLKey) {
            return;
        }

        $this->deleteURLRewritesFrom($currentURLKey, $locale);

        if (empty($translations['url_key'])) {
            return;
        }

        $this->urlRewriteRepository->deleteWhere([
            'entity_type' => 'cms_page',
            'target_path' => $translations['url_key'],
            'locale' => $locale,
        ]);

        Event::dispatch('marketing.search_seo.url_rewrites.create.before');

        $urlRewrite = $this->urlRewriteRepository->create([
            'entity_type' => 'cms_page',
            'request_path' => $translations['url_key'],
            'target_path' => $currentURLKey,
            'locale' => $locale,
            'redirect_type' => self::PERMANENT_REDIRECT_CODE,
        ]);

        Event::dispatch('marketing.search_seo.url_rewrites.create.after', $urlRewrite);
    }

    /**
     * Before page is deleted, drop its url rewrites in every locale.
     *
     * @param  int  $id
     * @return void
     */
    public function beforeDelete($id)
    {
        $page = $this->pageRepository->find($id);

        $translations = $page->getTranslationsArray();

        foreach ($translations as $locale => $translation) {
            $urlRewrites = $this->urlRewriteRepository->findWhere([
                'entity_type' => 'cms_page',
                'request_path' => $translation['url_key'],
                'locale' => $locale,
            ]);

            foreach ($urlRewrites as $urlRewrite) {
                Event::dispatch('marketing.search_seo.url_rewrites.delete.before', $urlRewrite->id);

                $this->urlRewriteRepository->delete($urlRewrite->id);

                Event::dispatch('marketing.search_seo.url_rewrites.delete.after', $urlRewrite->id);
            }
        }
    }

    /**
     * Delete the page url rewrites that redirect away from a url key now in use in the given locale.
     */
    protected function deleteURLRewritesFrom(?string $requestPath, ?string $locale): void
    {
        $urlRewrites = $this->urlRewriteRepository->findWhere([
            'entity_type' => 'cms_page',
            'request_path' => $requestPath,
            'locale' => $locale,
        ]);

        foreach ($urlRewrites as $urlRewrite) {
            Event::dispatch('marketing.search_seo.url_rewrites.delete.before', $urlRewrite->id);

            $this->urlRewriteRepository->delete($urlRewrite->id);

            Event::dispatch('marketing.search_seo.url_rewrites.delete.after', $urlRewrite->id);
        }
    }
}
