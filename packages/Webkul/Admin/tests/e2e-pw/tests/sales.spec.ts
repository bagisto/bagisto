import { notAnImage, validImage } from "@shared/media-files";
import { formatPrice } from "@shared/prices";
import { expect, test, type AdminPage } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import type { BaseProduct } from "../pages/admin/types/product.types";
import {
    CustomersPage,
    type CustomerData,
} from "../pages/admin/customers/CustomersPage";
import { CustomerDetailsPage } from "../pages/admin/customers/CustomerDetailsPage";
import { OrderSettingsConfigurationPage } from "../pages/admin/configuration/sales/OrderSettingsConfigurationPage";
import { InvoicesPage } from "../pages/admin/sales/InvoicesPage";
import { OrderCreatePage } from "../pages/admin/sales/OrderCreatePage";
import { OrderViewPage } from "../pages/admin/sales/OrderViewPage";
import { RmaManagePage } from "../pages/admin/sales/RmaManagePage";
import {
    RmaCustomFieldsPage,
    type RmaCustomFieldData,
} from "../pages/admin/sales/RmaCustomFieldsPage";
import { RmaReasonsPage } from "../pages/admin/sales/RmaReasonsPage";
import { RmaRulesPage } from "../pages/admin/sales/RmaRulesPage";
import { RmaStatusesPage } from "../pages/admin/sales/RmaStatusesPage";
import { RmaShopPage } from "../pages/shop/RmaShopPage";
import {
    generateDescription,
    generateFirstName,
    generateLastName,
    generateName,
    generatePhoneNumber,
    generateSKU,
    uniqueStamp,
} from "../utils/faker";

function buildCustomer(): CustomerData {
    const stamp = uniqueStamp();

    return {
        firstName: generateFirstName(),
        lastName: `${generateLastName()}${stamp}`,
        email: `order-${stamp}@example.com`,
        phone: generatePhoneNumber(),
        gender: "Other",
    };
}

async function createSimpleProduct(
    productCreatePage: ProductCreatePage,
    overrides: Partial<BaseProduct> = {},
): Promise<string> {
    const name = `Simple ${uniqueStamp()}`;

    await productCreatePage.createSimpleProduct({
        name,
        productNumber: generateSKU(),
        shortDescription: generateDescription(),
        description: generateDescription(),
        price: "199",
        weight: "1",
        inventory: "100",
        ...overrides,
    });

    return name;
}

async function createCustomerWithAddress(adminPage: AdminPage): Promise<CustomerData> {
    const customer = buildCustomer();
    const customersPage = new CustomersPage(adminPage);

    await customersPage.createCustomer(customer);
    await customersPage.openCustomer(customer.email);
    await new CustomerDetailsPage(adminPage).addAddress({
        firstName: customer.firstName,
        lastName: customer.lastName,
        email: customer.email,
        street: "Sector 62",
        city: "Noida",
        postcode: "201301",
        phone: customer.phone,
    });

    return customer;
}

async function placeOrderForNewCustomer(
    adminPage: AdminPage,
    productName: string,
    shipping: "free" | "flatrate" = "free",
): Promise<string> {
    const customer = await createCustomerWithAddress(adminPage);

    return new OrderCreatePage(adminPage).placeOrderForCustomer(
        customer.email,
        productName,
        shipping,
    );
}

test.describe("order management", () => {
    test.setTimeout(240000);

    let orderViewPage: OrderViewPage;
    let orderCreatePage: OrderCreatePage;
    let invoicesPage: InvoicesPage;
    let productName: string;
    let orderId: string;

    test.beforeEach(async ({ adminPage }) => {
        orderViewPage = new OrderViewPage(adminPage);
        orderCreatePage = new OrderCreatePage(adminPage);
        invoicesPage = new InvoicesPage(adminPage);

        productName = await createSimpleProduct(new ProductCreatePage(adminPage));
        orderId = await placeOrderForNewCustomer(adminPage, productName);
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
    });

    test("should place an order from the admin and list it as pending", async () => {
        await orderViewPage.expectStatus("Pending");
        await orderViewPage.expectItemListed(productName);
        await orderViewPage.expectListedWithStatus(orderId, "Pending");
    });

    test("should keep a comment added to an order", async () => {
        const comment = `${generateName()} ${uniqueStamp()}`;

        await orderViewPage.open(orderId);
        await orderViewPage.addComment(comment);

        await orderViewPage.reload();
        await orderViewPage.expectCommentListed(comment);
    });

    test("should move the order to processing once it is invoiced", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();

        await orderViewPage.expectStatus("Processing");
        await invoicesPage.expectInvoiceForOrder(orderId, "Paid");
    });

    test("should complete the order once the invoiced items are shipped", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();
        await orderViewPage.createShipment(generateName(), `${uniqueStamp()}`);

        await orderViewPage.expectStatus("Completed");
    });

    test("should close the order once the invoice is refunded", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();
        await orderViewPage.refundAllItems();

        await orderViewPage.expectStatus("Closed");
    });

    test("should cancel a pending order and stop offering cancellation", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.cancelOrder();

        await orderViewPage.expectStatus("Canceled");
        await orderViewPage.expectCancelNotOffered();
        await orderViewPage.expectListedWithStatus(orderId, "Canceled");
    });

    test("should reorder an order into a new pending order", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.startReorder();

        const reorderId = await orderCreatePage.completeReorder();

        expect(reorderId).not.toBe(orderId);
        await orderViewPage.expectStatus("Pending");
        await orderViewPage.expectItemListed(productName);
    });

    test("should refuse reorder by its link and stop offering it while reorder is off for the admin", async ({
        adminPage,
    }) => {
        const orderSettings = new OrderSettingsConfigurationPage(adminPage);
        const original = await orderSettings.readSettings();

        await orderSettings.applySettings({ reorderInAdmin: false });

        try {
            await orderViewPage.open(orderId);

            await orderViewPage.expectReorderNotOffered();
            await orderViewPage.expectReorderLinkRefused();
        } finally {
            await orderSettings.applySettings({ reorderInAdmin: original.reorderInAdmin });
        }
    });

    test("should keep an invoice paid through its transaction as paid when the mass action sets it to pending", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoiceWithTransaction();
        await invoicesPage.attemptMarkInvoiceForOrder(orderId, "Pending");

        await invoicesPage.expectSettledInvoiceRefusal();
        await invoicesPage.expectInvoiceForOrder(orderId, "Paid");
    });

    test("should mark an invoice as overdue through the mass action", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();
        await invoicesPage.markInvoiceForOrder(orderId, "Overdue");

        await invoicesPage.expectInvoiceForOrder(orderId, "Overdue");
    });

    test("should print and resend an invoice", async () => {
        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();
        await invoicesPage.openInvoiceForOrder(orderId);

        expect(await invoicesPage.printInvoice()).toMatch(/\.pdf$/);

        await invoicesPage.sendDuplicateInvoice();
    });
});

test.describe("placing an admin order twice at once", () => {
    test.setTimeout(240000);

    let productName: string;

    test.beforeEach(async ({ adminPage }) => {
        productName = await createSimpleProduct(new ProductCreatePage(adminPage));
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
    });

    test("should place one order when place order is submitted twice at once", async ({
        adminPage,
    }) => {
        const customer = await createCustomerWithAddress(adminPage);
        const orderCreatePage = new OrderCreatePage(adminPage);
        const orderViewPage = new OrderViewPage(adminPage);

        await orderCreatePage.startOrderForCustomer(customer.email);
        await orderCreatePage.addProduct(productName);
        await orderCreatePage.useSavedBillingAddress();
        await orderCreatePage.chooseFreeShippingAndMoneyTransfer();

        await orderCreatePage.placeOrderTwiceAtOnce();

        await orderViewPage.expectStatus("Pending");
        await orderViewPage.expectItemListed(productName);
        await orderViewPage.expectOrdersListedFor(customer.email, 1);
    });
});

test.describe("shipping a product that does not manage its stock", () => {
    test.setTimeout(240000);

    let productName: string;

    test.beforeEach(async ({ adminPage }) => {
        productName = await createSimpleProduct(new ProductCreatePage(adminPage), {
            inventory: "0",
            manageStock: false,
        });
    });

    test.afterEach(async ({ adminPage }) => {
        await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
    });

    test("should ship and complete the order though no inventory source holds the product", async ({
        adminPage,
    }) => {
        const orderViewPage = new OrderViewPage(adminPage);
        const orderId = await placeOrderForNewCustomer(adminPage, productName);

        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();
        await orderViewPage.openShipmentDrawer();
        await orderViewPage.expectStockNotManagedNotice();
        await orderViewPage.submitShipment(generateName(), `${uniqueStamp()}`);

        await orderViewPage.expectStatus("Completed");
    });
});

test.describe("refunding an adjustment on top of the items", () => {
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

    test("should refund an adjustment on top of the items only up to what is left of the invoice", async ({
        adminPage,
    }) => {
        const orderViewPage = new OrderViewPage(adminPage);
        const orderId = await placeOrderForNewCustomer(
            adminPage,
            productName,
            "flatrate",
        );

        await orderViewPage.open(orderId);
        await orderViewPage.createInvoice();

        await orderViewPage.attemptRefundWithAdjustment(10, 5);
        await orderViewPage.expectRefundRefusedOverInvoice(formatPrice(209));

        await orderViewPage.open(orderId);
        await orderViewPage.refundWithAdjustment(0, 5);

        await orderViewPage.expectTotalRefunded(formatPrice(204));
    });
});

test.describe("rma management", () => {
    test.setTimeout(300000);

    let reasonsPage: RmaReasonsPage;
    let reasonTitle: string;

    test.beforeEach(async ({ adminPage }) => {
        reasonsPage = new RmaReasonsPage(adminPage);
        reasonTitle = `Reason ${uniqueStamp()}`;

        await reasonsPage.createReason(reasonTitle);
    });

    test.afterEach(async () => {
        await reasonsPage.deleteReasonsIfPresent([reasonTitle]);
    });

    for (const { title, status } of [
        { title: "approve a return request and refund the item", status: "Approved" },
        { title: "decline a return request", status: "Request Declined" },
    ] as const) {
        test(`should let the admin ${title}`, async ({ adminPage, shopPage }) => {
            const productName = await createSimpleProduct(
                new ProductCreatePage(adminPage),
                { allowRma: true },
            );
            const shop = new RmaShopPage(shopPage);
            const rmaPage = new RmaManagePage(adminPage);
            const orderViewPage = new OrderViewPage(adminPage);

            try {
                await shop.registerAndAddAddress();
                const orderId = await shop.placeOrder(productName);

                await orderViewPage.open(orderId);
                await orderViewPage.createInvoice();

                await shop.requestReturn(orderId, reasonTitle);

                await rmaPage.openRequestForOrder(orderId);
                await rmaPage.expectStatus("Pending Review");
                await rmaPage.updateStatus(status);
                await rmaPage.expectStatus(status);

                if (status === "Approved") {
                    await rmaPage.refundItems();
                    await rmaPage.expectRequestListed(orderId, "Refunded");
                } else {
                    await rmaPage.expectRequestListed(orderId, "Request Declined");
                }
            } finally {
                await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
            }
        });
    }

    test("should say why a new return request's image was refused and accept a valid one", async ({
        adminPage,
        shopPage,
    }) => {
        const productName = await createSimpleProduct(
            new ProductCreatePage(adminPage),
            { allowRma: true },
        );
        const shop = new RmaShopPage(shopPage);
        const rmaPage = new RmaManagePage(adminPage);
        const orderViewPage = new OrderViewPage(adminPage);

        try {
            await shop.registerAndAddAddress();
            const orderId = await shop.placeOrder(productName);

            await orderViewPage.open(orderId);
            await orderViewPage.createInvoice();

            await rmaPage.startNewRequestForOrder(orderId, reasonTitle);
            await rmaPage.attemptNewRequestWithImages([notAnImage()]);

            await rmaPage.expectRefusal("The Images field must be a file of type");

            await rmaPage.createNewRequestWithImages([validImage()]);

            await rmaPage.expectRequestListed(orderId, "Pending Review");
        } finally {
            await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
        }
    });

    test("should say why a message attachment was refused and send a valid one", async ({
        adminPage,
        shopPage,
    }) => {
        const productName = await createSimpleProduct(
            new ProductCreatePage(adminPage),
            { allowRma: true },
        );
        const shop = new RmaShopPage(shopPage);
        const rmaPage = new RmaManagePage(adminPage);
        const orderViewPage = new OrderViewPage(adminPage);
        const message = `Message ${uniqueStamp()}`;
        const attachment = validImage(`attachment-${uniqueStamp()}.png`);

        try {
            await shop.registerAndAddAddress();
            const orderId = await shop.placeOrder(productName);

            await orderViewPage.open(orderId);
            await orderViewPage.createInvoice();

            await shop.requestReturn(orderId, reasonTitle);

            await rmaPage.openRequestForOrder(orderId);
            await rmaPage.sendMessageWithAttachment(message, notAnImage());

            await rmaPage.expectRefusal("The file field must be a file of type");
            await rmaPage.expectMessageCanBeSentAgain();

            await rmaPage.sendMessageWithAttachment(message, attachment);

            await rmaPage.expectMessageWithAttachment(message, attachment.name);
        } finally {
            await new ProductListPage(adminPage).deleteProductsIfPresent([productName]);
        }
    });

    test("should list a newly created rma reason", async () => {
        await reasonsPage.expectReasonListed(reasonTitle);
    });

    test("should list a newly created rma rule", async ({ adminPage }) => {
        const rulesPage = new RmaRulesPage(adminPage);
        const name = `Rule ${uniqueStamp()}`;

        try {
            await rulesPage.createRule(name, "15");

            await rulesPage.expectRuleListed(name, "15");
        } finally {
            await rulesPage.deleteRulesIfPresent([name]);
        }
    });

    test("should list a newly created rma custom field", async ({ adminPage }) => {
        const customFieldsPage = new RmaCustomFieldsPage(adminPage);
        const field: RmaCustomFieldData = {
            label: `Field ${uniqueStamp()}`,
            code: `field_${uniqueStamp()}`,
            type: "text",
        };

        try {
            await customFieldsPage.createCustomField(field);

            await customFieldsPage.expectCustomFieldListed(field);
        } finally {
            await customFieldsPage.deleteCustomFieldsIfPresent([field.label]);
        }
    });

    test("should keep the chosen options of a multiselect custom field on the request", async ({
        adminPage,
        shopPage,
    }) => {
        const customFieldsPage = new RmaCustomFieldsPage(adminPage);
        const chosen = [`damaged${uniqueStamp()}`, `late${uniqueStamp()}`];
        const field: RmaCustomFieldData = {
            label: `Field ${uniqueStamp()}`,
            code: `field_${uniqueStamp()}`,
            type: "multiselect",
            options: chosen,
        };
        const productName = await createSimpleProduct(
            new ProductCreatePage(adminPage),
            { allowRma: true },
        );
        const shop = new RmaShopPage(shopPage);
        const rmaPage = new RmaManagePage(adminPage);

        try {
            await customFieldsPage.createCustomField(field);

            await shop.registerAndAddAddress();

            const orderId = await shop.placeOrder(productName);

            await new OrderViewPage(adminPage).open(orderId);
            await new OrderViewPage(adminPage).createInvoice();

            await shop.requestReturn(orderId, reasonTitle, chosen);

            await rmaPage.openRequestForOrder(orderId);
            await rmaPage.expectAdditionalField(field.label, chosen.join(","));
        } finally {
            await customFieldsPage.deleteCustomFieldsIfPresent([field.label]);
            await new ProductListPage(adminPage).deleteProductsIfPresent([
                productName,
            ]);
        }
    });

    test("should list a newly created rma status", async ({ adminPage }) => {
        const statusesPage = new RmaStatusesPage(adminPage);
        const title = `Status ${uniqueStamp()}`;

        try {
            await statusesPage.createStatus(title);

            await statusesPage.expectStatusListed(title);
        } finally {
            await statusesPage.deleteStatusesIfPresent([title]);
        }
    });
});
