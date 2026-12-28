import { validImage } from "@shared/media-files";
import { expect, test } from "../../setup";
import {
    buildCategory,
    CategoryPage,
    type CategoryData,
} from "../../pages/admin/catalog/categories/CategoryPage";
import { ChannelsPage } from "../../pages/admin/settings/ChannelsPage";
import {
    buildLocale,
    LocalesPage,
    type LocaleData,
} from "../../pages/admin/settings/LocalesPage";
import { CategoryShopPage } from "../../pages/shop/CategoryShopPage";

const DEFAULT_CHANNEL = "Default";

const DEFAULT_LOCALE = "en";

test.describe("category banner per locale", () => {
    test.describe.configure({ timeout: 180000 });

    let categoryPage: CategoryPage;
    let localesPage: LocalesPage;
    let categoryShopPage: CategoryShopPage;
    let category: CategoryData;
    let locale: LocaleData;

    test.beforeEach(async ({ adminPage, shopPage }) => {
        categoryPage = new CategoryPage(adminPage);
        localesPage = new LocalesPage(adminPage);
        categoryShopPage = new CategoryShopPage(shopPage);
        category = buildCategory();
        locale = buildLocale();

        await localesPage.createLocale(locale);
        await new ChannelsPage(adminPage).enableChannelLocale(
            DEFAULT_CHANNEL,
            locale.name,
        );
        await categoryPage.createCategory(category);
        await categoryPage.saveMedia(category.name, "Banner", validImage());
    });

    test.afterEach(async () => {
        try {
            await categoryPage.deleteCategoriesIfPresent([category.name]);
        } finally {
            await localesPage.deleteLocalesIfPresent([locale.name]);
        }
    });

    test("should show each locale its own banner on the storefront", async () => {
        await categoryPage.saveMediaInLocale(
            category.name,
            "Banner",
            validImage(),
            locale,
        );

        const defaultBanner = await categoryPage.readMediaUrl(
            category.name,
            "Banner",
        );
        const localeBanner = await categoryPage.readMediaUrlInLocale(
            category.name,
            "Banner",
            locale,
        );

        expect(localeBanner).not.toBe(defaultBanner);

        await categoryShopPage.openInLocale(category.slug, DEFAULT_LOCALE);
        await categoryShopPage.expectBanner(category.name, defaultBanner);

        await categoryShopPage.openInLocale(category.slug, locale.code);
        await categoryShopPage.expectBanner(category.name, localeBanner);
    });

    test("should leave the banner empty in a locale without one and show the default banner on the storefront", async () => {
        const defaultBanner = await categoryPage.readMediaUrl(
            category.name,
            "Banner",
        );

        await categoryPage.expectNoMediaInLocale(
            category.name,
            "Banner",
            locale,
        );

        await categoryShopPage.openInLocale(category.slug, locale.code);
        await categoryShopPage.expectBanner(category.name, defaultBanner);
    });

    test("should keep the default banner when another locale removes its own", async () => {
        const defaultBanner = await categoryPage.readMediaUrl(
            category.name,
            "Banner",
        );

        await categoryPage.saveMediaInLocale(
            category.name,
            "Banner",
            validImage(),
            locale,
        );
        await categoryPage.removeMediaInLocale(category.name, "Banner", locale);

        await categoryPage.expectNoMediaInLocale(
            category.name,
            "Banner",
            locale,
        );
        expect(await categoryPage.readMediaUrl(category.name, "Banner")).toBe(
            defaultBanner,
        );

        await categoryShopPage.openInLocale(category.slug, locale.code);
        await categoryShopPage.expectBanner(category.name, defaultBanner);
    });
});
