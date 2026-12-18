import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { EUWithdrawalsAdminPage } from "../pages/admin/sales/EUWithdrawalsAdminPage";
import { EUWithdrawalPage } from "../pages/shop/EUWithdrawalPage";
import { SimpleProductCheckout } from "../pages/shop/checkout/product-types/SimpleProductCheckout";
import { setConfigSwitch } from "../utils/admin";
import { addAddress, loginAsCustomer } from "../utils/customer";
import { generateEmail, uniqueStamp } from "../utils/faker";
import type { Page } from "@playwright/test";

const EU_WITHDRAWAL_CONFIG_PATH = "admin/configuration/sales/eu_withdrawal";

const EU_WITHDRAWAL_FIELD = "sales[eu_withdrawal][general][enabled]";

test.describe("eu withdrawal", () => {
    let productName: string;
    let productListPage: ProductListPage;
    let withdrawalWasOn: boolean | null;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `Withdrawable-${uniqueStamp()}`;
        withdrawalWasOn = null;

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

    test.afterEach(async ({ adminPage }) => {
        try {
            if (withdrawalWasOn !== null) {
                await setConfigSwitch(
                    adminPage,
                    EU_WITHDRAWAL_CONFIG_PATH,
                    EU_WITHDRAWAL_FIELD,
                    withdrawalWasOn,
                );
            }
        } finally {
            await productListPage.deleteProductsIfPresent([productName]);
        }
    });

    async function placeOrder(shopPage: Page): Promise<string> {
        await loginAsCustomer(shopPage);
        await addAddress(shopPage);

        return new SimpleProductCheckout(shopPage).checkout(productName);
    }

    test("should record a customer's withdrawal and show the refund once the admin marks it refunded", async ({
        adminPage,
        shopPage,
    }) => {
        withdrawalWasOn = await setConfigSwitch(
            adminPage,
            EU_WITHDRAWAL_CONFIG_PATH,
            EU_WITHDRAWAL_FIELD,
            true,
        );

        const orderId = await placeOrder(shopPage);
        const withdrawalPage = new EUWithdrawalPage(shopPage);

        await withdrawalPage.withdrawFromOrder(
            orderId,
            `Changed my mind ${uniqueStamp()}`,
        );
        await withdrawalPage.expectReceiptHeading(
            "Your withdrawal has been received",
        );
        await withdrawalPage.expectWithdrawalRecordedOn(orderId);

        const adminWithdrawals = new EUWithdrawalsAdminPage(adminPage);

        await adminWithdrawals.markRefunded(orderId, `Refund ${uniqueStamp()}`);
        await adminWithdrawals.expectStatus("Refunded");

        await withdrawalPage.openWithdrawalOfOrder(orderId);
        await withdrawalPage.expectReceiptHeading(
            "Your refund has been issued",
        );
    });

    test("should tell the customer why their withdrawal was declined", async ({
        adminPage,
        shopPage,
    }) => {
        withdrawalWasOn = await setConfigSwitch(
            adminPage,
            EU_WITHDRAWAL_CONFIG_PATH,
            EU_WITHDRAWAL_FIELD,
            true,
        );

        const orderId = await placeOrder(shopPage);
        const withdrawalPage = new EUWithdrawalPage(shopPage);
        const reason = `Withdrawal period ended ${uniqueStamp()}`;

        await withdrawalPage.withdrawFromOrder(
            orderId,
            `Changed my mind ${uniqueStamp()}`,
        );

        const adminWithdrawals = new EUWithdrawalsAdminPage(adminPage);

        await adminWithdrawals.decline(orderId, reason);
        await adminWithdrawals.expectStatus("Declined");

        await withdrawalPage.openWithdrawalOfOrder(orderId);
        await withdrawalPage.expectReceiptHeading(
            "Your withdrawal was declined",
        );
        await withdrawalPage.expectDeclinedReason(reason);
    });

    test("should send the customer the outcome email only once the admin asks for it", async ({
        adminPage,
        shopPage,
    }) => {
        withdrawalWasOn = await setConfigSwitch(
            adminPage,
            EU_WITHDRAWAL_CONFIG_PATH,
            EU_WITHDRAWAL_FIELD,
            true,
        );

        const orderId = await placeOrder(shopPage);

        await new EUWithdrawalPage(shopPage).withdrawFromOrder(
            orderId,
            `Changed my mind ${uniqueStamp()}`,
        );

        const adminWithdrawals = new EUWithdrawalsAdminPage(adminPage);

        await adminWithdrawals.decline(orderId, `Opened ${uniqueStamp()}`);
        await adminWithdrawals.expectFinalConfirmationSent(false);

        await adminWithdrawals.sendFinalConfirmation(orderId);
        await adminWithdrawals.expectFinalConfirmationSent(true);
    });

    test("should offer no withdrawal to customers or guests while it is off", async ({
        adminPage,
        shopPage,
    }) => {
        withdrawalWasOn = await setConfigSwitch(
            adminPage,
            EU_WITHDRAWAL_CONFIG_PATH,
            EU_WITHDRAWAL_FIELD,
            false,
        );

        const orderId = await placeOrder(shopPage);
        const withdrawalPage = new EUWithdrawalPage(shopPage);

        await withdrawalPage.expectWithdrawalNotOffered(orderId);
        await withdrawalPage.expectLookupRefused();
    });

    test("should answer a guest lookup without saying whether an order matched", async ({
        adminPage,
        shopPage,
    }) => {
        withdrawalWasOn = await setConfigSwitch(
            adminPage,
            EU_WITHDRAWAL_CONFIG_PATH,
            EU_WITHDRAWAL_FIELD,
            true,
        );

        const withdrawalPage = new EUWithdrawalPage(shopPage);

        await withdrawalPage.lookUpGuestOrder(
            `${uniqueStamp()}`,
            generateEmail(),
        );

        await withdrawalPage.expectLookupSent();
    });
});
