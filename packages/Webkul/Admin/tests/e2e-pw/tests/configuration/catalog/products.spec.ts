import { test } from "../../../setup";
import { CategoryPage } from "../../../pages/admin/catalog/categories/CategoryPage";
import {
    ProductConfigurationPage,
    type ProductSettings,
} from "../../../pages/admin/configuration/catalog/ProductConfigurationPage";
import { CategoryShopPage } from "../../../pages/shop/CategoryShopPage";
import { uniqueStamp } from "../../../utils/faker";

const DESCRIPTION_FILLER =
    "Every piece in this range is made to order from responsibly sourced materials and finished by hand in our workshop.";

function other(current: string, first: string, second: string): string {
    return current === first ? second : first;
}

test.describe("product configuration", () => {
    test.describe.configure({ timeout: 120000 });

    let configPage: ProductConfigurationPage;
    let original: ProductSettings;

    test.beforeEach(async ({ adminPage }) => {
        configPage = new ProductConfigurationPage(adminPage);
        original = await configPage.readSettings();
    });

    test.afterEach(async () => {
        await configPage.applySettings(original);
    });

    test("should persist the compare and image search settings after reload", async () => {
        const changed = {
            compare: !original.compare,
            imageSearch: !original.imageSearch,
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test("should persist the product and cart view counts after reload", async () => {
        const changed = {
            relatedProducts: other(original.relatedProducts, "6", "7"),
            upSells: other(original.upSells, "6", "7"),
            crossSells: other(original.crossSells, "6", "7"),
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test("should persist the storefront listing settings after reload", async () => {
        const changed = {
            storefrontMode: other(original.storefrontMode, "grid", "list"),
            productsPerPage: other(original.productsPerPage, "12", "24"),
            sortBy: other(original.sortBy, "name-asc", "price-desc"),
            buyNowButton: !original.buyNowButton,
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test("should persist the review settings after reload", async () => {
        const changed = {
            guestReview: !original.guestReview,
            customerReview: !original.customerReview,
            reviewSummary: other(original.reviewSummary, "star_counts", "average_rating"),
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test("should persist the attribute upload size limits after reload", async () => {
        const changed = {
            imageUploadSize: other(original.imageUploadSize, "2048", "4096"),
            fileUploadSize: other(original.fileUploadSize, "2048", "4096"),
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test("should persist the social share settings after reload", async () => {
        const changed = {
            socialShare: !original.socialShare,
            shareMessage: `Share ${uniqueStamp()}`,
        };

        await configPage.applySettings(changed);

        await configPage.expectSettings(changed);
    });

    test.describe("category view page", () => {
        let categoryPage: CategoryPage;
        let categoryName: string;
        let slug: string;
        let opening: string;

        test.beforeEach(async ({ adminPage }) => {
            const stamp = uniqueStamp();

            categoryPage = new CategoryPage(adminPage);
            categoryName = `Story ${stamp}`;
            slug = `story-${stamp}`;
            opening = `The story behind this category ${stamp}`;

            const paragraphs = [opening, ...Array(11).fill(DESCRIPTION_FILLER)];

            await categoryPage.createCategory({
                name: categoryName,
                slug,
                description: paragraphs
                    .map((paragraph) => `<p>${paragraph}</p>`)
                    .join(""),
            });
        });

        test.afterEach(async () => {
            await categoryPage.deleteCategoriesIfPresent([categoryName]);
        });

        test("should show the category description above or below the products where it is placed", async ({
            adminPage,
        }) => {
            const categoryShopPage = new CategoryShopPage(adminPage);

            await configPage.applySettings({
                descriptionPosition: "top",
                collapsibleDescription: false,
            });

            await categoryShopPage.open(slug);
            await categoryShopPage.expectDescriptionAboveProducts(opening);

            await configPage.applySettings({ descriptionPosition: "bottom" });

            await categoryShopPage.open(slug);
            await categoryShopPage.expectDescriptionBelowProducts(opening);
        });

        test("should collapse a long category description until read more is pressed", async ({
            adminPage,
        }) => {
            const categoryShopPage = new CategoryShopPage(adminPage);

            await configPage.applySettings({
                descriptionPosition: "top",
                collapsibleDescription: true,
            });

            await categoryShopPage.open(slug);
            await categoryShopPage.expectDescriptionCollapsed(opening);

            await categoryShopPage.expandDescription();

            await categoryShopPage.expectDescriptionExpanded(opening);
        });
    });
});
