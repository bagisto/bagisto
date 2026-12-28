import { expect, type Locator, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";
import { escapeRegExp } from "@shared/regex";
import { listGridRecords } from "../../../utils/admin-requests";

export type StorefrontList = "Cart Items" | "Wishlist Items" | "Compare Items";

export class AdminOrderCreatePage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get createOrderTrigger() {
        return this.page.getByText("Create Order", { exact: true });
    }

    private get agreeButton() {
        return this.page.getByRole("button", { name: "Agree", exact: true });
    }

    private get addProductButton() {
        return this.page.getByText("Add Product", { exact: true });
    }

    private get orderItems() {
        return this.section("Cart Items").filter({
            has: this.addProductButton,
        });
    }

    private section(title: string): Locator {
        return this.page.locator("div.box-shadow").filter({
            has: this.page.getByText(title, { exact: true }),
        });
    }

    private storefrontList(title: StorefrontList): Locator {
        return this.section(title).filter({ hasNot: this.addProductButton });
    }

    private listedProduct(list: Locator, productName: string): Locator {
        return list.locator("div.row").filter({
            has: this.page.locator("p", {
                hasText: new RegExp(`^\\s*${escapeRegExp(productName)}\\s*$`),
            }),
        });
    }

    private async customerId(email: string): Promise<number> {
        const records = await listGridRecords<{
            customer_id: number;
            email: string;
        }>(this.page, "admin/customers", { "filters[email][]": email });

        const record = records.find((customer) => customer.email === email);

        expect(record, `No customer is registered as ${email}`).toBeTruthy();

        return record!.customer_id;
    }

    async startOrderFor(email: string): Promise<void> {
        await this.visit(
            `admin/customers/view/${await this.customerId(email)}`,
        );
        await this.waitForVueMount();

        await this.createOrderTrigger.click();
        await this.agreeButton.click();

        await expect(this.page).toHaveURL(/sales\/orders\/create\/\d+$/);
        await expect(this.addProductButton).toBeVisible();
    }

    async addWishlistItemToOrder(productName: string): Promise<void> {
        await this.listedProduct(
            this.storefrontList("Wishlist Items"),
            productName,
        )
            .getByRole("button", { name: "Add to Cart", exact: true })
            .click();
        await this.agreeButton.click();
    }

    async expectListedIn(
        title: StorefrontList,
        productName: string,
    ): Promise<void> {
        await expect(
            this.listedProduct(this.storefrontList(title), productName),
        ).toBeVisible();
    }

    async expectInOrder(productName: string): Promise<void> {
        await expect(
            this.orderItems.locator("p", {
                hasText: new RegExp(`^\\s*${escapeRegExp(productName)}\\s*$`),
            }),
        ).toBeVisible();
    }
}
