import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { HeaderPage } from "../pages/shop/HeaderPage";
import { SearchPage } from "../pages/shop/SearchPage";
import { uniqueStamp } from "../utils/faker";
import { createCategory, deleteCategory } from "../utils/locales";
import { formatPrice } from "../utils/prices";

const PRICE = 199;

test.describe("storefront on a phone", () => {
    let header: HeaderPage;

    test.beforeEach(async ({ shopPage }) => {
        header = new HeaderPage(shopPage);
    });

    test("should open a category from the mobile menu", async ({
        adminPage,
    }) => {
        const stamp = uniqueStamp();
        const category = { name: `Phone ${stamp}`, slug: `phone-${stamp}` };
        const categoryId = await createCategory(adminPage, category);

        try {
            await header.openOnPhone("");
            await header.openCategoryFromMobileMenu(category.name);

            await header.expectOnCategoryPage(category.slug);
        } finally {
            await deleteCategory(adminPage, categoryId);
        }
    });

    test("should list a product searched from the mobile search bar", async ({
        adminPage,
        shopPage,
    }) => {
        const productName = `Phone-search-${uniqueStamp()}`;
        const productListPage = new ProductListPage(adminPage);

        await new ProductCreatePage(adminPage).createProduct({
            type: "simple",
            sku: `SKU-${uniqueStamp()}`,
            name: productName,
            shortDescription: "Short desc",
            description: "Full desc",
            price: PRICE,
            weight: 1,
            inventory: 100,
        });

        try {
            await header.openOnPhone("");
            await header.searchFromMobileBar(productName);

            await new SearchPage(shopPage).expectProductPrice(
                productName,
                formatPrice(PRICE),
            );
        } finally {
            await productListPage.deleteProductsIfPresent([productName]);
        }
    });
});
