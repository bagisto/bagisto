import { expect, type Page } from "@playwright/test";
import { escapeRegExp } from "@shared/regex";
import { BasePage } from "../../BasePage";

export type TodayFigure =
    "Today’s Sales" | "Today’s Orders" | "Today’s Customers";

export class DashboardPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get todayOrdersHeading() {
        return this.page.getByText("Today’s Orders", { exact: true });
    }

    private get stockThresholdSection() {
        return this.page.locator("div.flex.flex-col.gap-2").filter({
            has: this.exactText("Stock Threshold"),
        });
    }

    private get channelToggle() {
        return this.page
            .locator("button")
            .filter({ hasText: /^\s*All Channels/ });
    }

    private get dateRangeToggle() {
        return this.page
            .locator('button[aria-haspopup="dialog"]')
            .filter({ visible: true });
    }

    private exactText(text: string) {
        return this.page.locator("p", {
            hasText: new RegExp(`^\\s*${escapeRegExp(text)}\\s*$`),
        });
    }

    private todayFigure(label: TodayFigure) {
        return this.exactText(label).locator("xpath=preceding-sibling::p[1]");
    }

    private channelOption(name: string) {
        return this.page.locator("li", {
            hasText: new RegExp(`^\\s*${escapeRegExp(name)}\\s*$`),
        });
    }

    private datePreset(label: string) {
        return this.page
            .getByRole("dialog")
            .getByRole("button", { name: label, exact: true });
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

    private todayOrderLink(incrementId: string) {
        return this.todayOrderNumber(incrementId).locator(
            "xpath=ancestor::div[.//a[contains(@href, '/sales/orders/view/')]][1]//a[contains(@href, '/sales/orders/view/')]",
        );
    }

    private isStatsResponse(url: string, type: string): boolean {
        return url.includes("/dashboard/stats") && url.includes(`type=${type}`);
    }

    async open(): Promise<void> {
        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    this.isStatsResponse(response.url(), "today") &&
                    response.ok(),
            ),
            this.visit("admin/dashboard"),
        ]);

        await expect(this.todayOrdersHeading).toBeVisible();
    }

    async readTodayFigure(label: TodayFigure): Promise<number> {
        await expect(this.todayFigure(label)).toHaveText(/\d/);

        const text = await this.todayFigure(label).innerText();

        return Number(text.replace(/[^\d.]/g, ""));
    }

    async chooseChannel(name: string, code: string): Promise<void> {
        await this.channelToggle.click();

        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    this.isStatsResponse(response.url(), "today") &&
                    response.url().includes(`channel=${code}`) &&
                    response.ok(),
            ),
            this.channelOption(name).click(),
        ]);
    }

    async openTodayOrder(incrementId: string): Promise<void> {
        await this.todayOrderLink(incrementId).click();

        await expect(this.page).toHaveURL(/\/sales\/orders\/view\/\d+$/);
    }

    async expectTodayFigure(label: TodayFigure, value: number): Promise<void> {
        await expect(this.todayFigure(label)).toHaveText(
            new RegExp(`^\\s*\\D*${value}(\\.\\d+)?\\s*$`),
        );
    }

    async expectTodayOrderListed(
        incrementId: string,
        status: string,
    ): Promise<void> {
        await expect(this.todayOrderNumber(incrementId)).toBeVisible();
        await expect(this.todayOrderStatus(incrementId)).toHaveText(status);
    }

    async expectLowOnStock(productName: string): Promise<void> {
        await expect(
            this.stockThresholdSection.locator(this.exactText(productName)),
        ).toBeVisible();
    }

    async expectPresetAsksFor(
        label: string,
        range: { start: string; end: string },
    ): Promise<void> {
        await this.dateRangeToggle.click();

        const [request] = await Promise.all([
            this.page.waitForRequest((sent) =>
                this.isStatsResponse(sent.url(), "over-all"),
            ),
            this.datePreset(label).click(),
        ]);

        const params = new URL(request.url()).searchParams;

        expect({ start: params.get("start"), end: params.get("end") }).toEqual(
            range,
        );
    }
}
