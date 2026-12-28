import { expect, test } from "../setup";
import { CommandPalettePage } from "../pages/admin/command-palette/CommandPalettePage";
import { CustomerDetailsPage } from "../pages/admin/customers/CustomerDetailsPage";
import { CustomersPage } from "../pages/admin/customers/CustomersPage";
import { buildCustomer } from "../utils/orders";

test.describe("command palette", () => {
    let palette: CommandPalettePage;

    test.beforeEach(async ({ adminPage }) => {
        palette = new CommandPalettePage(adminPage);
    });

    test("should open the page at the top of the results with the enter key", async ({
        adminPage,
    }) => {
        await palette.openFromDashboard();
        await palette.search("Exchange Rates");
        await palette.expectResultShown("Exchange Rates", "Settings");

        await palette.openTopResultWithEnter();

        await expect(adminPage).toHaveURL(/\/admin\/settings\/exchange-rates$/);
    });

    test("should close without leaving the page on escape", async ({
        adminPage,
    }) => {
        await palette.openFromDashboard();
        await palette.search("Exchange Rates");

        await palette.close();

        await palette.expectClosed();
        await expect(adminPage).toHaveURL(/\/admin\/dashboard$/);
    });

    test.describe("records", () => {
        let customersPage: CustomersPage;
        let email: string;
        let fullName: string;

        test.beforeEach(async ({ adminPage }) => {
            customersPage = new CustomersPage(adminPage);

            const customer = buildCustomer();

            email = customer.email;
            fullName = `${customer.firstName} ${customer.lastName}`;

            await customersPage.createCustomer(customer);
        });

        test.afterEach(async () => {
            await customersPage.deleteCustomersIfPresent([email]);
        });

        test("should find a customer by email and open their record", async ({
            adminPage,
        }) => {
            await palette.openFromDashboard();
            await palette.search(email);
            await palette.expectResultShown(fullName, email);

            await palette.openResult(fullName, email);

            await expect(adminPage).toHaveURL(/\/admin\/customers\/view\/\d+$/);
            await new CustomerDetailsPage(adminPage).expectCustomerName(
                fullName,
            );
        });
    });
});
