import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { ComparePage } from "../pages/shop/ComparePage";
import type { BaseProduct } from "../pages/types/product.types";
import { setConfigSwitch } from "../utils/admin";
import { loginAsCustomer } from "../utils/customer";
import { uniqueStamp } from "../utils/faker";

const COMPARE_CONFIG_PATH = "admin/configuration/catalog/products";
const COMPARE_OPTION_FIELD = "catalog[products][settings][compare_option]";

function buildComparedProduct(): BaseProduct {
    return {
        type: "simple",
        sku: `SKU-${uniqueStamp()}`,
        name: `Compare-${uniqueStamp()}`,
        shortDescription: "Short desc",
        description: "Full desc",
        price: 199,
        weight: 1,
        inventory: 100,
    };
}

test.describe("product comparison", () => {
    let products: string[];
    let productCreation: ProductCreatePage;
    let productListPage: ProductListPage;
    let comparePage: ComparePage;
    let compareOptionWasEnabled: boolean;

    test.beforeEach(async ({ adminPage, shopPage }) => {
        compareOptionWasEnabled = await setConfigSwitch(
            adminPage,
            COMPARE_CONFIG_PATH,
            COMPARE_OPTION_FIELD,
            true,
        );

        productCreation = new ProductCreatePage(adminPage);
        productListPage = new ProductListPage(adminPage);
        comparePage = new ComparePage(shopPage);
        products = [];
    });

    test.afterEach(async ({ adminPage }) => {
        try {
            await productListPage.deleteProductsIfPresent(products);
        } finally {
            await setConfigSwitch(
                adminPage,
                COMPARE_CONFIG_PATH,
                COMPARE_OPTION_FIELD,
                compareOptionWasEnabled,
            );
        }
    });

    test.describe("guest list", () => {
        test.beforeEach(async () => {
            for (const product of [buildComparedProduct(), buildComparedProduct()]) {
                await productCreation.createProduct(product);

                products.push(product.name);
            }

            for (const name of products) {
                await comparePage.addToCompareFromListing(name);
            }
        });

        test("should list every added product on the compare page", async () => {
            await comparePage.open();

            for (const name of products) {
                await comparePage.expectProductListed(name);
            }
        });

        test("should remove one product and keep the other", async () => {
            await comparePage.open();
            await comparePage.removeProduct(products[0]);

            await comparePage.expectProductAbsent(products[0]);
            await comparePage.expectProductListed(products[1]);
        });

        test("should remove every product at once", async () => {
            await comparePage.open();
            await comparePage.deleteAll();

            await comparePage.expectEmpty();
        });
    });

    test.describe("customer list", () => {
        test.beforeEach(async ({ shopPage }) => {
            const product = buildComparedProduct();

            await productCreation.createProduct(product);

            products.push(product.name);

            await loginAsCustomer(shopPage);
        });

        test("should tell a signed in customer the product is already compared and list it once", async () => {
            await comparePage.addToCompareFromListing(products[0]);
            await comparePage.addComparedProductAgain(products[0]);

            await comparePage.open();

            await comparePage.expectProductListedOnce(products[0]);
        });
    });
});
