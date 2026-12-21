import { expect, test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductEditPage } from "../pages/admin/catalog/products/ProductEditPage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { CategoryPage } from "../pages/shop/CategoryPage";
import { SearchPage } from "../pages/shop/SearchPage";
import { setConfigText } from "../utils/admin";
import { uniqueStamp } from "../utils/faker";
import { createCategory, deleteCategory } from "../utils/locales";

const STOREFRONT_CONFIG_PATH = "admin/configuration/catalog/products";

const PAGE_SIZES_FIELD = "catalog[products][storefront][products_per_page]";

test.describe("product sorting", () => {
    let prefix: string;
    let products: { name: string; price: number }[];
    let productListPage: ProductListPage;

    test.beforeEach(async ({ adminPage }) => {
        const productCreation = new ProductCreatePage(adminPage);
        productListPage = new ProductListPage(adminPage);
        prefix = `Sort${uniqueStamp()}`;
        products = [
            { name: `${prefix} Bravo`, price: 250 },
            { name: `${prefix} Alpha`, price: 120 },
            { name: `${prefix} Charlie`, price: 180 },
        ];

        for (const product of products) {
            await productCreation.createProduct({
                type: "simple",
                sku: `SKU-${uniqueStamp()}`,
                name: product.name,
                shortDescription: "Short desc",
                description: "Full desc",
                price: product.price,
                weight: 1,
                inventory: 100,
            });
        }
    });

    test.afterEach(async () => {
        await productListPage.deleteProductsIfPresent(products.map((p) => p.name));
    });

    test("should sort products from a to z", async ({ shopPage }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.sortBy("From A-Z");

        await expect.poll(() => searchPage.readProductNames()).toEqual(
            [...products.map((p) => p.name)].sort((a, b) => a.localeCompare(b)),
        );
    });

    test("should sort products from z to a", async ({ shopPage }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.sortBy("From Z-A");

        await expect.poll(() => searchPage.readProductNames()).toEqual(
            [...products.map((p) => p.name)].sort((a, b) => b.localeCompare(a)),
        );
    });

    test("should sort the most expensive product first", async ({ shopPage }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.sortBy("Expensive First");

        await expect.poll(() => searchPage.readProductPrices()).toEqual(
            [...products.map((p) => p.price)].sort((a, b) => b - a),
        );
    });

    test("should sort the cheapest product first", async ({ shopPage }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.sortBy("Cheapest First");

        await expect.poll(() => searchPage.readProductPrices()).toEqual(
            [...products.map((p) => p.price)].sort((a, b) => a - b),
        );
    });
});

test.describe("listing view chosen by another visitor", () => {
    let categoryId: string;
    let slug: string;

    test.beforeEach(async ({ adminPage }) => {
        const stamp = uniqueStamp();

        categoryId = "";
        slug = `listing-${stamp}`;

        categoryId = await createCategory(adminPage, {
            name: `Listing ${stamp}`,
            slug,
        });
    });

    test.afterEach(async ({ adminPage }) => {
        if (categoryId) {
            await deleteCategory(adminPage, categoryId);
        }
    });

    test("should show the default grid view to a visitor after another one asked for the list view", async ({
        shopPage,
        page,
    }) => {
        const firstVisitor = new CategoryPage(shopPage);

        await firstVisitor.open(slug, "mode=list");
        await firstVisitor.expectListView();

        const secondVisitor = new CategoryPage(page);

        await secondVisitor.open(slug);
        await secondVisitor.expectGridView();
    });
});

test.describe("listing pages, layouts and price range", () => {
    let prefix: string;
    let products: { name: string; price: number }[];
    let productListPage: ProductListPage;
    let originalPageSizes: string | null;

    test.beforeEach(async ({ adminPage }) => {
        const productCreation = new ProductCreatePage(adminPage);

        productListPage = new ProductListPage(adminPage);
        prefix = `List${uniqueStamp()}`;
        originalPageSizes = null;
        products = [
            { name: `${prefix} Bravo`, price: 250 },
            { name: `${prefix} Alpha`, price: 120 },
            { name: `${prefix} Charlie`, price: 180 },
        ];

        for (const product of products) {
            await productCreation.createProduct({
                type: "simple",
                sku: `SKU-${uniqueStamp()}`,
                name: product.name,
                shortDescription: "Short desc",
                description: "Full desc",
                price: product.price,
                weight: 1,
                inventory: 100,
            });
        }

        originalPageSizes = await setConfigText(
            adminPage,
            STOREFRONT_CONFIG_PATH,
            PAGE_SIZES_FIELD,
            "2,4",
        );
    });

    test.afterEach(async ({ adminPage }) => {
        try {
            if (originalPageSizes !== null) {
                await setConfigText(
                    adminPage,
                    STOREFRONT_CONFIG_PATH,
                    PAGE_SIZES_FIELD,
                    originalPageSizes,
                );
            }
        } finally {
            await productListPage.deleteProductsIfPresent(
                products.map((product) => product.name),
            );
        }
    });

    test("should show a page of the chosen size and load the rest on demand", async ({
        shopPage,
    }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);

        await searchPage.expectProductsShown(2);
        await searchPage.expectLoadMoreOffered(true);

        await searchPage.loadMore();

        await searchPage.expectProductsShown(3);
        await searchPage.expectLoadMoreOffered(false);

        await searchPage.search(prefix);
        await searchPage.choosePageSize(4);

        await searchPage.expectProductsShown(3);
        await searchPage.expectLoadMoreOffered(false);
    });

    test("should lay the products out as a list after switching to the list view", async ({
        shopPage,
    }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.expectShownAsGridCard(products[1].name);

        await searchPage.switchToListView();

        await searchPage.expectShownAsListItem(products[1].name);
    });

    test("should show only the products within the chosen price range", async ({
        shopPage,
    }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(prefix);
        await searchPage.choosePageSize(4);
        await searchPage.limitPriceTo(200);

        await searchPage.expectProductShown(products[1].name);
        await searchPage.expectProductShown(products[2].name);
        await searchPage.expectProductAbsent(products[0].name);
    });
});

test.describe("attribute filters", () => {
    test.setTimeout(240000);

    let categoryId: string;
    let categoryName: string;
    let slug: string;
    let redProduct: string;
    let greenProduct: string;

    test.beforeEach(async ({ adminPage }) => {
        const stamp = uniqueStamp();

        categoryId = "";
        categoryName = `Colours ${stamp}`;
        slug = `colours-${stamp}`;
        redProduct = `Red-${stamp}`;
        greenProduct = `Green-${stamp}`;

        categoryId = await createCategory(
            adminPage,
            { name: categoryName, slug },
            ["Price", "Color"],
        );

        const productCreatePage = new ProductCreatePage(adminPage);
        const productEditPage = new ProductEditPage(adminPage);

        for (const [productName, colour] of [
            [redProduct, "Red"],
            [greenProduct, "Green"],
        ]) {
            await productCreatePage.createProduct({
                type: "simple",
                sku: `SKU-${uniqueStamp()}`,
                name: productName,
                shortDescription: "Short desc",
                description: "Full desc",
                price: 199,
                weight: 1,
                inventory: 100,
            });

            await productEditPage.openProduct(productName);
            await productEditPage.selectOption("color", colour);
            await productEditPage.assignCategory(categoryName);
            await productEditPage.save();
        }
    });

    test.afterEach(async ({ adminPage }) => {
        try {
            await new ProductListPage(adminPage).deleteProductsIfPresent([
                redProduct,
                greenProduct,
            ]);
        } finally {
            if (categoryId) {
                await deleteCategory(adminPage, categoryId);
            }
        }
    });

    test("should list only the products in the chosen colour", async ({
        shopPage,
    }) => {
        const categoryPage = new CategoryPage(shopPage);

        await categoryPage.open(slug);
        await categoryPage.expectListing([redProduct, greenProduct], []);

        await categoryPage.filterBy("Color", "Red");

        await categoryPage.expectListing([redProduct], [greenProduct]);
    });
});
