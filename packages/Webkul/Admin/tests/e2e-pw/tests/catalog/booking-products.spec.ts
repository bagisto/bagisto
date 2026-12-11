import { test } from "../../setup";
import { ProductCreatePage } from "../../pages/admin/catalog/products/ProductCreatePage";
import { ProductEditPage } from "../../pages/admin/catalog/products/ProductEditPage";
import { ProductListPage } from "../../pages/admin/catalog/products/ProductListPage";
import { uniqueStamp } from "../../utils/faker";

const WEEKLY_SHARED_SLOT_BOOKINGS = [
    {
        type: "appointment",
        settings: {
            duration: 45,
            break_time: 15,
            allow_slot_overlap: 0,
        },
    },
    {
        type: "table",
        settings: {
            price_type: "guest",
            guest_limit: 2,
            duration: 45,
            break_time: 15,
            prevent_scheduling_before: 0,
            allow_slot_overlap: 0,
        },
    },
    {
        type: "rental",
        settings: {
            renting_type: "hourly",
            hourly_price: 10,
        },
    },
];

test.describe("booking product authoring", () => {
    test.setTimeout(120000);

    let productName: string;

    test.beforeEach(() => {
        productName = `booking-${uniqueStamp()}`;
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([
            productName,
        ]);
    });

    for (const { type, settings } of WEEKLY_SHARED_SLOT_BOOKINGS) {
        test(`should reopen a weekly ${type} booking with its saved choices and shared slot`, async ({
            adminPage,
        }) => {
            const sku = `SKU-${uniqueStamp()}`;

            const productCreatePage = new ProductCreatePage(adminPage);

            const editUrl = await productCreatePage.createBookingProduct(
                {
                    sku,
                    name: productName,
                    shortDescription: "Short desc",
                    description: "Full desc",
                    price: 100,
                },
                {
                    type,
                    location: "Main Street",
                    qty: 10,
                    available_every_week: 1,
                    allow_cancellation: 1,
                    same_slot_all_days: 1,
                    slots: [{ from: "09:00", to: "11:00" }],
                    ...settings,
                },
            );

            const productEditPage = new ProductEditPage(adminPage);

            await productEditPage.openEditUrl(editUrl);
            await productEditPage.expectWeeklyBookingWithSharedSlot(
                "09:00",
                "11:00",
            );

            await productEditPage.saveAndVerifyUpdated(false);

            await productEditPage.openEditUrl(editUrl);
            await productEditPage.expectWeeklyBookingWithSharedSlot(
                "09:00",
                "11:00",
            );
        });
    }
});
