import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductEditPage } from "../pages/admin/catalog/products/ProductEditPage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { CartPage } from "../pages/shop/CartPage";
import { ProductPage } from "../pages/shop/ProductPage";
import { uniqueStamp } from "../utils/faker";
import {
    createInventorySource,
    deleteInventorySource,
    setSoldFromOnDefaultChannel,
} from "../utils/inventory-sources";
import type { Page } from "@playwright/test";

const DEFAULT_SOURCE_ID = "1";

test.describe("stock held in another inventory source", () => {
    test.setTimeout(240000);

    let productName: string;
    let sourceId: string;

    const createProductStockedOnlyIn = async (
        adminPage: Page,
        stockedSourceId: string,
    ): Promise<void> => {
        await new ProductCreatePage(adminPage).createProduct({
            type: "simple",
            sku: `SKU-${uniqueStamp()}`,
            name: productName,
            shortDescription: "Short desc",
            description: "Full desc",
            price: 199,
            weight: 1,
            inventory: 0,
        });

        const productEditPage = new ProductEditPage(adminPage);

        await productEditPage.openProduct(productName);
        await productEditPage.fillInput(
            `inventories[${DEFAULT_SOURCE_ID}]`,
            "0",
        );
        await productEditPage.fillInput(`inventories[${stockedSourceId}]`, "5");
        await productEditPage.save();
    };

    test.beforeEach(async ({ adminPage }) => {
        productName = `Sourced-${uniqueStamp()}`;
        sourceId = await createInventorySource(
            adminPage,
            `warehouse_${uniqueStamp()}`,
        );
    });

    test.afterEach(async ({ adminPage }) => {
        try {
            await setSoldFromOnDefaultChannel(adminPage, sourceId, false);
            await new ProductListPage(adminPage).deleteProductsIfPresent([
                productName,
            ]);
        } finally {
            await deleteInventorySource(adminPage, sourceId);
        }
    });

    test("should sell stock held in a source the channel sells from", async ({
        adminPage,
        shopPage,
    }) => {
        await setSoldFromOnDefaultChannel(adminPage, sourceId, true);
        await createProductStockedOnlyIn(adminPage, sourceId);

        await new CartPage(shopPage).addProductToCart(productName);
    });

    test("should not sell stock held in a source the channel does not sell from", async ({
        adminPage,
        shopPage,
    }) => {
        await createProductStockedOnlyIn(adminPage, sourceId);

        await new ProductPage(shopPage).expectListingAddToCartDisabled(
            productName,
        );
    });
});
