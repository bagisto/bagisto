import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { CartPage } from "../pages/shop/CartPage";
import { HeaderPage } from "../pages/shop/HeaderPage";
import { OrderPage } from "../pages/shop/OrderPage";
import { SearchPage } from "../pages/shop/SearchPage";
import { SimpleProductCheckout } from "../pages/shop/checkout/product-types/SimpleProductCheckout";
import { addAddress, loginAsCustomer } from "../utils/customer";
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

test.describe("shopping on a phone", () => {
    test.setTimeout(240000);

    let productName: string;
    let header: HeaderPage;
    let checkout: SimpleProductCheckout;

    test.beforeEach(async ({ adminPage, shopPage }) => {
        productName = `Phone-cart-${uniqueStamp()}`;
        header = new HeaderPage(shopPage);
        checkout = new SimpleProductCheckout(shopPage);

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
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([
            productName,
        ]);
    });

    test("should update a cart line and its totals on a phone", async ({
        shopPage,
    }) => {
        const cartPage = new CartPage(shopPage);

        await header.openOnPhone("");
        await checkout.openProduct(productName);
        await checkout.addOpenProductToCart();

        await cartPage.openCart();
        await cartPage.setCartQuantity(productName, 2);
        await cartPage.updateCart();

        await cartPage.expectSummaryAmount(
            "Grand Total",
            formatPrice(PRICE * 2),
        );
    });

    test("should place an order on a phone", async ({ shopPage }) => {
        await loginAsCustomer(shopPage);
        await addAddress(shopPage);

        await header.openOnPhone("");
        await checkout.openProduct(productName);
        await checkout.addOpenProductToCart();

        const orderId = await checkout.completeCheckout();

        await new OrderPage(shopPage).expectOrderListed(
            orderId,
            "Pending",
            formatPrice(PRICE),
        );
    });
});
