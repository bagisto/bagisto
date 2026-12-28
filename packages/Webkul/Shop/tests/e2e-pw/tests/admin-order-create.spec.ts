import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { AdminOrderCreatePage } from "../pages/admin/sales/AdminOrderCreatePage";
import { CartPage } from "../pages/shop/CartPage";
import { ComparePage } from "../pages/shop/ComparePage";
import { WishlistPage } from "../pages/shop/WishlistPage";
import { loginAsCustomer } from "../utils/customer";
import { uniqueStamp } from "../utils/faker";

test.describe("admin order for a storefront customer", () => {
    let productName: string;
    let productListPage: ProductListPage;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `Simple-${uniqueStamp()}`;

        await new ProductCreatePage(adminPage).createProduct({
            type: "simple",
            sku: `SKU-${uniqueStamp()}`,
            name: productName,
            shortDescription: "Short desc",
            description: "Full desc",
            price: 199,
            weight: 1,
            inventory: 100,
        });
    });

    test.afterEach(async () => {
        await productListPage.deleteProductsIfPresent([productName]);
    });

    test("should show the customer's cart, wishlist and compare items and add a wishlist item to the order", async ({
        adminPage,
        shopPage,
    }) => {
        test.setTimeout(240000);

        const customer = await loginAsCustomer(shopPage);

        await new CartPage(shopPage).addProductToCart(productName);
        await new WishlistPage(shopPage).addToWishlistFromListing(productName);
        await new ComparePage(shopPage).addToCompareFromListing(productName);

        const orderCreatePage = new AdminOrderCreatePage(adminPage);

        await orderCreatePage.startOrderFor(customer.email);

        await orderCreatePage.expectListedIn("Cart Items", productName);
        await orderCreatePage.expectListedIn("Wishlist Items", productName);
        await orderCreatePage.expectListedIn("Compare Items", productName);

        await orderCreatePage.addWishlistItemToOrder(productName);

        await orderCreatePage.expectInOrder(productName);
    });
});
