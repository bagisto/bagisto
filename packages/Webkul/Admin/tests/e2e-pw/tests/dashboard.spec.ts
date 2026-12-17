import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { DashboardPage } from "../pages/admin/dashboard/DashboardPage";
import { OrderViewPage } from "../pages/admin/sales/OrderViewPage";
import { createSimpleProduct, placeOrderForNewCustomer } from "../utils/orders";

test.describe("dashboard", () => {
    test.setTimeout(240000);

    let productName: string;

    test.beforeEach(async ({ adminPage }) => {
        productName = await createSimpleProduct(
            new ProductCreatePage(adminPage),
        );
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([
            productName,
        ]);
    });

    test("should list an order placed today with its number and status and open it", async ({
        adminPage,
    }) => {
        const orderId = await placeOrderForNewCustomer(adminPage, productName);
        const dashboardPage = new DashboardPage(adminPage);

        await dashboardPage.open();
        await dashboardPage.expectTodayOrderListed(orderId, "Pending");

        await dashboardPage.openTodayOrder(orderId);

        await new OrderViewPage(adminPage).expectItemListed(productName);
    });
});
