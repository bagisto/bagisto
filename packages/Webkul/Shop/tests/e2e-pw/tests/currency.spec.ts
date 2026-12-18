import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { HeaderPage } from "../pages/shop/HeaderPage";
import { SearchPage } from "../pages/shop/SearchPage";
import {
    offerCurrencyAtRate,
    restoreOfferedCurrency,
    type OfferedCurrency,
} from "../utils/currencies";
import { uniqueStamp } from "../utils/faker";
import { formatPrice } from "../utils/prices";

test.describe("currency switching", () => {
    let productName: string;
    let productListPage: ProductListPage;
    let rupee: OfferedCurrency | null;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `Priced-${uniqueStamp()}`;
        rupee = null;

        await new ProductCreatePage(adminPage).createProduct({
            type: "simple",
            sku: `SKU-${uniqueStamp()}`,
            name: productName,
            shortDescription: "Short desc",
            description: "Full desc",
            price: 100,
            weight: 1,
            inventory: 100,
        });

        rupee = await offerCurrencyAtRate(
            adminPage,
            { code: "INR", name: "Indian Rupee", symbol: "₹" },
            "2.5",
        );
    });

    test.afterEach(async ({ adminPage }) => {
        try {
            if (rupee) {
                await restoreOfferedCurrency(adminPage, rupee);
            }
        } finally {
            await productListPage.deleteProductsIfPresent([productName]);
        }
    });

    test("should show prices converted into the currency a shopper switches to", async ({
        shopPage,
    }) => {
        const searchPage = new SearchPage(shopPage);
        const header = new HeaderPage(shopPage);

        await searchPage.search(productName);
        await searchPage.expectProductPrice(productName, formatPrice(100));

        await header.switchCurrency("INR");

        await header.expectCurrentCurrency("₹ INR");
        await searchPage.expectProductPrice(productName, "₹250.00");
    });
});
