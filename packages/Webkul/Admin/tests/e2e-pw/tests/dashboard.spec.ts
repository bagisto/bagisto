import { expect, test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { DashboardPage } from "../pages/admin/dashboard/DashboardPage";
import { OrderViewPage } from "../pages/admin/sales/OrderViewPage";
import {
    ChannelsPage,
    buildChannel,
} from "../pages/admin/settings/ChannelsPage";
import { createSimpleProduct, placeOrderForNewCustomer } from "../utils/orders";

function dayBefore(days: number): string {
    const day = new Date();

    day.setDate(day.getDate() - days);

    return day.toLocaleDateString("en-CA");
}

test.describe("dashboard", () => {
    test.setTimeout(240000);

    let productName: string;
    let dashboardPage: DashboardPage;

    test.beforeEach(async ({ adminPage }) => {
        dashboardPage = new DashboardPage(adminPage);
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

        await dashboardPage.open();
        await dashboardPage.expectTodayOrderListed(orderId, "Pending");

        await dashboardPage.openTodayOrder(orderId);

        await new OrderViewPage(adminPage).expectItemListed(productName);
    });

    test("should add an order placed today to today's orders and customers", async ({
        adminPage,
    }) => {
        await dashboardPage.open();

        const orders = await dashboardPage.readTodayFigure("Today’s Orders");
        const customers =
            await dashboardPage.readTodayFigure("Today’s Customers");

        await placeOrderForNewCustomer(adminPage, productName);

        await dashboardPage.open();

        await dashboardPage.expectTodayFigure("Today’s Orders", orders + 1);
        await dashboardPage.expectTodayFigure(
            "Today’s Customers",
            customers + 1,
        );
    });

    test("should show no orders today for a channel that has sold nothing", async ({
        adminPage,
    }) => {
        const channelsPage = new ChannelsPage(adminPage);
        const channel = buildChannel();

        await placeOrderForNewCustomer(adminPage, productName);
        await channelsPage.createChannel(channel);

        try {
            await dashboardPage.open();

            const orders =
                await dashboardPage.readTodayFigure("Today’s Orders");

            expect(orders).toBeGreaterThan(0);

            await dashboardPage.chooseChannel(channel.name, channel.code);

            await dashboardPage.expectTodayFigure("Today’s Orders", 0);
        } finally {
            await channelsPage.deleteChannelsIfPresent([channel.name]);
        }
    });
});

test.describe("dashboard stock threshold", () => {
    test.setTimeout(240000);

    let productName: string;

    test.beforeEach(async ({ adminPage }) => {
        productName = await createSimpleProduct(
            new ProductCreatePage(adminPage),
            { inventory: "0" },
        );
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([
            productName,
        ]);
    });

    test("should list a product that has run out of stock", async ({
        adminPage,
    }) => {
        const dashboardPage = new DashboardPage(adminPage);

        await dashboardPage.open();

        await dashboardPage.expectLowOnStock(productName);
    });
});

test.describe("dashboard date filter", () => {
    test("should ask for the last thirty days up to today once that preset is chosen", async ({
        adminPage,
    }) => {
        const dashboardPage = new DashboardPage(adminPage);

        await dashboardPage.open();

        await dashboardPage.expectPresetAsksFor("Last 30 Days", {
            start: dayBefore(30),
            end: dayBefore(0),
        });
    });
});
