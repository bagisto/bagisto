import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export class DashboardPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get todayOrdersHeading() {
        return this.page.getByText("Today’s Orders", { exact: true });
    }

    private todayOrderNumber(incrementId: string) {
        return this.page.locator("p", {
            hasText: new RegExp(`^\\s*#${incrementId}\\s*$`),
        });
    }

    private todayOrderStatus(incrementId: string) {
        return this.todayOrderNumber(incrementId).locator(
            "xpath=following-sibling::p[starts-with(@class, 'label-')][1]",
        );
    }

    private todayOrderLink(orderId: string) {
        return this.page.locator(`a[href$="/sales/orders/view/${orderId}"]`);
    }

    async open(): Promise<void> {
        await this.visit("admin/dashboard");

        await expect(this.todayOrdersHeading).toBeVisible();
    }

    async openTodayOrder(orderId: string): Promise<void> {
        await this.todayOrderLink(orderId).click();

        await expect(this.page).toHaveURL(
            new RegExp(`/sales/orders/view/${orderId}$`),
        );
    }

    async expectTodayOrderListed(
        incrementId: string,
        status: string,
    ): Promise<void> {
        await expect(this.todayOrderNumber(incrementId)).toBeVisible();
        await expect(this.todayOrderStatus(incrementId)).toHaveText(status);
    }
}
