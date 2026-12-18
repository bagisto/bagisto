import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export class AdminOrderPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page.locator('input[name="search"]:visible');
    }

    private get gridRows() {
        return this.page.locator(
            "div.row:not(.datagrid-head):not(:has(.shimmer))",
        );
    }

    private get orderHeading() {
        return this.page.locator("p").filter({ hasText: /^\s*Order #\s*\d+\s*$/ });
    }

    private get invoiceAction() {
        return this.page.getByText("Invoice", { exact: true });
    }

    private get createInvoiceButton() {
        return this.page.getByRole("button", { name: "Create Invoice" });
    }

    private get refundAction() {
        return this.page.locator("div.transparent-button").filter({
            hasText: /^\s*Refund\s*$/,
        });
    }

    private get refundButton() {
        return this.page.getByRole("button", { name: "Refund", exact: true });
    }

    private get statusBadge() {
        return this.orderHeading.locator("xpath=following-sibling::span[1]");
    }

    private get orderNoteLabel() {
        return this.page.getByText("Order Note", { exact: true });
    }

    private orderRow(incrementId: string) {
        return this.gridRows.filter({
            has: this.page.locator("p", {
                hasText: new RegExp(`^\\s*#${incrementId}\\s*$`),
            }),
        });
    }

    private orderNoteText(note: string) {
        return this.page.getByText(note, { exact: true });
    }

    async open(incrementId: string): Promise<void> {
        await this.visit("admin/sales/orders");

        await expect
            .poll(async () => (await this.gridRows.count()) > 0)
            .toBe(true);

        await this.searchInput.fill(incrementId);

        await Promise.all([
            this.page.waitForResponse((response) =>
                decodeURIComponent(response.url()).includes(incrementId),
            ),
            this.searchInput.press("Enter"),
        ]);

        await expect(this.orderRow(incrementId)).toHaveCount(1);

        await this.orderRow(incrementId)
            .locator('a[href*="/sales/orders/view/"]')
            .click();

        await expect(this.orderHeading).toContainText(`#${incrementId}`);
    }

    async createInvoice(incrementId: string): Promise<void> {
        await this.open(incrementId);
        await this.invoiceAction.click();
        await this.createInvoiceButton.click();

        await expect(
            this.page.getByText("Invoice created successfully"),
        ).toBeVisible();
    }

    async refundAllItems(incrementId: string): Promise<void> {
        await this.open(incrementId);
        await this.refundAction.click();

        await expect(this.refundButton).toBeVisible();

        await this.refundButton.click();

        await expect(
            this.page.getByText("Refund created successfully"),
        ).toBeVisible();
    }

    async expectOrderNote(incrementId: string, note: string): Promise<void> {
        await this.open(incrementId);

        await expect(this.orderNoteLabel).toBeVisible();
        await expect(this.orderNoteText(note)).toBeVisible();
    }

    async expectStatus(incrementId: string, status: string): Promise<void> {
        await this.open(incrementId);

        await expect(this.statusBadge).toHaveText(status);
    }
}
