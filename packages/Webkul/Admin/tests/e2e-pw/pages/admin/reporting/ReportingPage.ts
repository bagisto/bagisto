import fs from "fs";
import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export class ReportingPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get columnHeaders() {
        return this.page.locator("div.row.bg-gray-50 > div > p");
    }

    private get exportToggle() {
        return this.page.getByText("Export", { exact: true });
    }

    private get exportCsvOption() {
        return this.page.getByText("Export CSV", { exact: true });
    }

    private get dateRangeToggle() {
        return this.page
            .locator('button[aria-haspopup="dialog"]')
            .filter({ visible: true });
    }

    private preset(label: string) {
        return this.page
            .getByRole("dialog")
            .getByRole("button", { name: label, exact: true });
    }

    private async readColumnHeaders(): Promise<string[]> {
        await expect(this.columnHeaders).not.toHaveCount(0);

        return (await this.columnHeaders.allInnerTexts()).map((text) =>
            text.trim(),
        );
    }

    private async exportCsv(): Promise<string> {
        await this.exportToggle.click();

        const [download] = await Promise.all([
            this.page.waitForEvent("download"),
            this.exportCsvOption.click(),
        ]);

        return fs.readFileSync(await download.path(), "utf8");
    }

    async open(entity: string, type: string): Promise<void> {
        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response.url().includes(`/reporting/${entity}/stats`) &&
                    response.url().includes(`type=${type}`) &&
                    response.ok(),
            ),
            this.visit(`admin/reporting/${entity}`),
        ]);
    }

    async openDetail(entity: string, type: string): Promise<void> {
        await Promise.all([
            this.page.waitForResponse(
                (response) =>
                    response
                        .url()
                        .includes(`/reporting/${entity}/view/stats`) &&
                    response.ok(),
            ),
            this.visit(`admin/reporting/${entity}/view?type=${type}`),
        ]);
    }

    async expectPresetAsksFor(
        entity: string,
        type: string,
        label: string,
        range: { start: string; end: string },
    ): Promise<void> {
        await this.dateRangeToggle.click();

        const [request] = await Promise.all([
            this.page.waitForRequest(
                (sent) =>
                    sent.url().includes(`/reporting/${entity}/stats`) &&
                    sent.url().includes(`type=${type}`),
            ),
            this.preset(label).click(),
        ]);

        const params = new URL(request.url()).searchParams;

        expect({ start: params.get("start"), end: params.get("end") }).toEqual(
            range,
        );

        await this.dateRangeToggle.click();

        await expect(this.preset(label)).toHaveAttribute(
            "aria-pressed",
            "true",
        );
    }

    async expectExportHeadedByTheColumnsShown(): Promise<void> {
        const columns = await this.readColumnHeaders();

        expect(columns.length).toBeGreaterThan(0);

        const csv = await this.exportCsv();
        const header = csv
            .split(/\r?\n/)[0]
            .split(",")
            .map((cell) => cell.replace(/^"|"$/g, "").trim());

        expect(header).toEqual(columns);
    }
}
