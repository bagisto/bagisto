import { expect, type Page } from "@playwright/test";
import { DatagridPage } from "../DatagridPage";

export type OrderStatus =
    | "Pending"
    | "Processing"
    | "Completed"
    | "Closed"
    | "Canceled";

export class OrderViewPage extends DatagridPage {
    constructor(page: Page) {
        super(page);
    }

    protected get gridPath(): string {
        return "admin/sales/orders";
    }

    private get orderHeading() {
        return this.page.locator("p").filter({ hasText: /^\s*Order #\s*\d+\s*$/ });
    }

    private get statusBadge() {
        return this.orderHeading.locator("xpath=following-sibling::span[1]");
    }

    private get orderItemsPanel() {
        return this.page.locator("div.box-shadow").filter({
            has: this.page.locator("p", { hasText: /^\s*Order Items \(\d+\)\s*$/ }),
        });
    }

    private get commentInput() {
        return this.page.locator('textarea[name="comment"]');
    }

    private get submitCommentButton() {
        return this.page.getByRole("button", { name: "Submit Comment" });
    }

    private get invoiceAction() {
        return this.actionTrigger("Invoice");
    }

    private get createInvoiceButton() {
        return this.page.getByRole("button", { name: "Create Invoice" });
    }

    private get shipAction() {
        return this.actionTrigger("Ship");
    }

    private get carrierTitleInput() {
        return this.page.locator('input[name="shipment[carrier_title]"]');
    }

    private get trackingNumberInput() {
        return this.page.locator('input[name="shipment[track_number]"]');
    }

    private get shipmentSourceSelect() {
        return this.page.locator('select[name="shipment[source]"]');
    }

    private get createShipmentButton() {
        return this.page.getByRole("button", { name: "Create Shipment" });
    }

    private get stockNotManagedNotice() {
        return this.page.getByText("Stock Not Managed", { exact: true });
    }

    private get refundAction() {
        return this.actionTrigger("Refund");
    }

    private get refundButton() {
        return this.page.getByRole("button", { name: "Refund", exact: true });
    }

    private get refundShippingInput() {
        return this.page.locator('input[name="refund[shipping]"]');
    }

    private get adjustmentRefundInput() {
        return this.page.locator('input[name="refund[adjustment_refund]"]');
    }

    private get cancelLink() {
        return this.page.getByRole("link", { name: "Cancel", exact: true });
    }

    private get recordTransactionOption() {
        return this.page
            .locator('label[for="can_create_transaction"]')
            .filter({ hasText: /\S/ });
    }

    private get recordTransactionCheckbox() {
        return this.page.locator("input#can_create_transaction");
    }

    private get reorderLink() {
        return this.page.getByRole("link", { name: "Reorder" });
    }

    private actionTrigger(label: string) {
        return this.page.locator("div.transparent-button").filter({
            hasText: new RegExp(`^\\s*${label}\\s*$`),
        });
    }

    private refundOverInvoiceError(maxAmount: string) {
        return this.page.getByText(
            `Refund Amount ${maxAmount} can not proceed.`,
        );
    }

    private summaryAmount(label: string) {
        return this.page
            .locator("div.flex.w-full.justify-between")
            .filter({
                has: this.page.locator("p", {
                    hasText: new RegExp(`^\\s*${label}\\s*$`),
                }),
            })
            .locator("p")
            .last();
    }

    private orderViewLink(incrementId: string) {
        return this.rowWithCell(`#${incrementId}`).locator(
            'a[href*="/sales/orders/view/"]',
        );
    }

    async open(incrementId: string): Promise<void> {
        await this.openGrid();
        await this.searchFor(incrementId);
        await this.orderViewLink(incrementId).click();
        await this.waitForVueMount();

        await expect(this.orderHeading).toContainText(`#${incrementId}`);
    }

    async reload(): Promise<void> {
        await this.page.reload();
        await this.waitForVueMount();
    }

    async addComment(comment: string): Promise<void> {
        await this.commentInput.fill(comment);
        await this.submitCommentButton.click();

        await expect(
            this.flashMessage("Comment added successfully."),
        ).toBeVisible();
    }

    async createInvoice(): Promise<void> {
        await this.invoiceAction.click();
        await this.createInvoiceButton.click();

        await expect(
            this.flashMessage("Invoice created successfully"),
        ).toBeVisible();
    }

    async createInvoiceWithTransaction(): Promise<void> {
        await this.invoiceAction.click();
        await this.recordTransactionOption.click();

        await expect(this.recordTransactionCheckbox).toBeChecked();

        await this.createInvoiceButton.click();

        await expect(
            this.flashMessage("Invoice created successfully"),
        ).toBeVisible();
    }

    async createShipment(carrier: string, trackingNumber: string): Promise<void> {
        await this.openShipmentDrawer();
        await this.submitShipment(carrier, trackingNumber);
    }

    async openShipmentDrawer(): Promise<void> {
        await this.shipAction.click();

        await expect(this.createShipmentButton).toBeVisible();
    }

    async submitShipment(carrier: string, trackingNumber: string): Promise<void> {
        await this.carrierTitleInput.fill(carrier);
        await this.trackingNumberInput.fill(trackingNumber);
        await this.shipmentSourceSelect.selectOption({ label: "Default" });
        await this.createShipmentButton.click();

        await expect(
            this.flashMessage("Shipment created successfully"),
        ).toBeVisible();
    }

    async refundAllItems(): Promise<void> {
        await this.refundAction.click();
        await expect(this.refundButton).toBeVisible();
        await this.refundButton.click();

        await expect(
            this.flashMessage("Refund created successfully"),
        ).toBeVisible();
    }

    async attemptRefundWithAdjustment(
        shipping: number,
        adjustmentRefund: number,
    ): Promise<void> {
        await this.refundAction.click();
        await expect(this.refundButton).toBeVisible();

        await this.refundShippingInput.fill(String(shipping));
        await this.adjustmentRefundInput.fill(String(adjustmentRefund));
        await this.refundButton.click();
    }

    async refundWithAdjustment(
        shipping: number,
        adjustmentRefund: number,
    ): Promise<void> {
        await this.attemptRefundWithAdjustment(shipping, adjustmentRefund);

        await expect(
            this.flashMessage("Refund created successfully"),
        ).toBeVisible();
    }

    async cancelOrder(): Promise<void> {
        await this.cancelLink.click();
        await this.agreeButton.click();

        await expect(
            this.flashMessage("Order cancelled successfully"),
        ).toBeVisible();
    }

    async startReorder(): Promise<void> {
        await this.reorderLink.click();

        await expect(this.page).toHaveURL(/sales\/orders\/create\/\d+/);
    }

    async expectStatus(status: OrderStatus): Promise<void> {
        await expect(this.statusBadge).toHaveText(status);
    }

    async expectRefundRefusedOverInvoice(maxAmount: string): Promise<void> {
        await expect(this.refundOverInvoiceError(maxAmount)).toBeVisible();
    }

    async expectTotalRefunded(amount: string): Promise<void> {
        await expect(this.summaryAmount("Total Refund")).toHaveText(amount);
    }

    async expectStockNotManagedNotice(): Promise<void> {
        await expect(this.stockNotManagedNotice).toBeVisible();
    }

    async expectItemListed(productName: string): Promise<void> {
        await expect(this.orderItemsPanel.getByText(productName)).toBeVisible();
    }

    async expectCommentListed(comment: string): Promise<void> {
        await expect(this.page.getByText(comment)).toBeVisible();
    }

    async expectCancelNotOffered(): Promise<void> {
        await expect(this.cancelLink).toHaveCount(0);
    }

    async expectReorderNotOffered(): Promise<void> {
        await expect(this.reorderLink).toHaveCount(0);
    }

    async expectReorderLinkRefused(): Promise<void> {
        const orderId = new URL(this.page.url()).pathname.split("/").pop();

        const response = await this.page.goto(`admin/sales/orders/reorder/${orderId}`);

        expect(response?.status()).toBe(404);
    }

    async expectOrdersListedFor(customerEmail: string, count: number): Promise<void> {
        await this.openGrid();
        await this.searchFor(customerEmail);

        await expect(this.row(customerEmail)).toHaveCount(count);
    }

    async expectListedWithStatus(
        incrementId: string,
        status: OrderStatus,
    ): Promise<void> {
        await this.openGrid();
        await this.searchFor(incrementId);

        await expect(this.rowWithCell(`#${incrementId}`)).toHaveCount(1);
        await expect(this.rowWithCell(`#${incrementId}`)).toContainText(status);
    }
}
