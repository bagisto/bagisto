import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductEditPage } from "../pages/admin/catalog/products/ProductEditPage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { CartPage } from "../pages/shop/CartPage";
import { ProductPage } from "../pages/shop/ProductPage";
import type { BaseProduct } from "../pages/types/product.types";
import { setConfigSwitch } from "../utils/admin";
import { uniqueStamp } from "../utils/faker";

const CHECKOUT_CONFIG_PATH = "admin/configuration/sales/checkout";

const CROSS_SELL_FIELD = "sales[checkout][shopping_cart][cross_sell]";

function buildSimpleProduct(label: string): BaseProduct {
    return {
        type: "simple",
        sku: `SKU-${uniqueStamp()}`,
        name: `${label}-${uniqueStamp()}`,
        shortDescription: "Short desc",
        description: "Full desc",
        price: 199,
        weight: 1,
        inventory: 100,
    };
}

test.describe("linked products", () => {
    test.setTimeout(240000);

    let productListPage: ProductListPage;
    let productName: string;
    let linkedName: string;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);

        const productCreatePage = new ProductCreatePage(adminPage);

        productName = (
            await productCreatePage.createProduct(buildSimpleProduct("Main"))
        ).name;
        linkedName = (
            await productCreatePage.createProduct(buildSimpleProduct("Linked"))
        ).name;

        const productEditPage = new ProductEditPage(adminPage);

        await productEditPage.openProduct(productName);
        await productEditPage.linkProduct("Related Products", linkedName);
        await productEditPage.linkProduct("Up-Sell Products", linkedName);
        await productEditPage.linkProduct("Cross-Sell Products", linkedName);
        await productEditPage.save();
    });

    test.afterEach(async () => {
        await productListPage.deleteProductsIfPresent([
            productName,
            linkedName,
        ]);
    });

    test("should show a linked product among the related and up-sell products", async ({
        shopPage,
    }) => {
        const productPage = new ProductPage(shopPage);

        await productPage.open(productName);

        await productPage.expectCarouselListing("Related Products", linkedName);
        await productPage.expectCarouselListing(
            "We found other products you might like!",
            linkedName,
        );
    });

    test("should suggest a cross-sell product in the cart while cross-sells are shown", async ({
        adminPage,
        shopPage,
    }) => {
        const original = await setConfigSwitch(
            adminPage,
            CHECKOUT_CONFIG_PATH,
            CROSS_SELL_FIELD,
            true,
        );

        try {
            const cartPage = new CartPage(shopPage);

            await cartPage.addProductToCart(productName);
            await cartPage.openCart();

            await cartPage.expectCrossSellListed(linkedName);
        } finally {
            await setConfigSwitch(
                adminPage,
                CHECKOUT_CONFIG_PATH,
                CROSS_SELL_FIELD,
                original,
            );
        }
    });
});
