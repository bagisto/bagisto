import { test } from "../../setup";
import { ProductCreatePage } from "../../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../../pages/admin/catalog/products/ProductListPage";
import { AdminOrderPage } from "../../pages/admin/sales/AdminOrderPage";
import { OrderPage } from "../../pages/shop/OrderPage";
import { SimpleProductCheckout } from "../../pages/shop/checkout/product-types/SimpleProductCheckout";
import { setConfigSwitch } from "../../utils/admin";
import { addAddress, loginAsCustomer } from "../../utils/customer";
import { uniqueStamp } from "../../utils/faker";

const CHECKOUT_CONFIG_PATH = "admin/configuration/sales/checkout";
const ORDER_NOTE_FIELD = "sales[checkout][shopping_cart][order_note]";

test.describe("order note", () => {
    let productName: string;
    let note: string;
    let productListPage: ProductListPage;
    let orderNoteWasOn: boolean | null;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `simple-${uniqueStamp()}`;
        note = `Leave the parcel at the back door ${uniqueStamp()}`;
        orderNoteWasOn = null;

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
            if (orderNoteWasOn !== null) {
                await setConfigSwitch(
                    adminPage,
                    CHECKOUT_CONFIG_PATH,
                    ORDER_NOTE_FIELD,
                    orderNoteWasOn,
                );
            }
        } finally {
            await productListPage.deleteProductsIfPresent([productName]);
        }
    });

    test("should keep the note a customer leaves at checkout on the order for the customer and the admin", async ({
        adminPage,
        shopPage,
    }) => {
        orderNoteWasOn = await setConfigSwitch(
            adminPage,
            CHECKOUT_CONFIG_PATH,
            ORDER_NOTE_FIELD,
            true,
        );

        await loginAsCustomer(shopPage);
        await addAddress(shopPage);

        const checkout = new SimpleProductCheckout(shopPage);

        await checkout.addSimpleProductToCart(productName);
        await checkout.proceedWithSavedAddress();
        await checkout.chooseShipping("free");
        await checkout.choosePayment("moneytransfer");
        await checkout.writeOrderNote(note);

        const orderId = await checkout.placeOrder();

        await new OrderPage(shopPage).expectOrderNote(orderId, note);
        await new AdminOrderPage(adminPage).expectOrderNote(orderId, note);
    });

    test("should send the note again when its first save failed before the order is placed", async ({
        adminPage,
        shopPage,
    }) => {
        orderNoteWasOn = await setConfigSwitch(
            adminPage,
            CHECKOUT_CONFIG_PATH,
            ORDER_NOTE_FIELD,
            true,
        );

        await loginAsCustomer(shopPage);
        await addAddress(shopPage);

        const checkout = new SimpleProductCheckout(shopPage);

        await checkout.addSimpleProductToCart(productName);
        await checkout.proceedWithSavedAddress();
        await checkout.chooseShipping("free");
        await checkout.choosePayment("moneytransfer");
        await checkout.writeOrderNoteWhoseSaveFails(note);

        const orderId = await checkout.placeOrder();

        await new OrderPage(shopPage).expectOrderNote(orderId, note);
    });

    test("should not offer a note while order notes are off", async ({
        adminPage,
        shopPage,
    }) => {
        orderNoteWasOn = await setConfigSwitch(
            adminPage,
            CHECKOUT_CONFIG_PATH,
            ORDER_NOTE_FIELD,
            false,
        );

        await loginAsCustomer(shopPage);
        await addAddress(shopPage);

        const checkout = new SimpleProductCheckout(shopPage);

        await checkout.addSimpleProductToCart(productName);
        await checkout.proceedWithSavedAddress();
        await checkout.chooseShipping("free");
        await checkout.choosePayment("moneytransfer");

        await checkout.expectOrderNoteNotOffered();
    });
});
