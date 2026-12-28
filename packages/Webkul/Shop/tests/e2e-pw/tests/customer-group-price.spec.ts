import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductEditPage } from "../pages/admin/catalog/products/ProductEditPage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { SearchPage } from "../pages/shop/SearchPage";
import { loginAsCustomer } from "../utils/customer";
import { uniqueStamp } from "../utils/faker";
import { formatPrice } from "../utils/prices";

const PRICE = 199;

const GROUP_PRICE = 150;

test.describe("customer group price", () => {
    test.setTimeout(240000);

    let productListPage: ProductListPage;
    let productName: string;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `Grouped-price-${uniqueStamp()}`;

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

        const productEditPage = new ProductEditPage(adminPage);

        await productEditPage.openProduct(productName);
        await productEditPage.addFixedGroupPrice("General", GROUP_PRICE);
        await productEditPage.save();
    });

    test.afterEach(async () => {
        await productListPage.deleteProductsIfPresent([productName]);
    });

    test("should show the group price to a customer of that group and the regular price to a guest", async ({
        shopPage,
    }) => {
        const searchPage = new SearchPage(shopPage);

        await searchPage.search(productName);
        await searchPage.expectProductPrice(productName, formatPrice(PRICE));

        await loginAsCustomer(shopPage);

        await searchPage.search(productName);
        await searchPage.expectProductPrice(
            productName,
            formatPrice(GROUP_PRICE),
        );
    });
});
