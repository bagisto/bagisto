import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";
import { escapeRegExp } from "@shared/regex";

export class CommandPalettePage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get queryInput() {
        return this.page.getByPlaceholder(
            "Search menus, settings, pages and actions...",
        );
    }

    private get panel() {
        return this.queryInput.locator("xpath=ancestor::div[.//a][1]");
    }

    private result(label: string, path: string) {
        return this.panel.getByRole("link", {
            name: new RegExp(`${escapeRegExp(label)}\\s*${escapeRegExp(path)}`),
        });
    }

    async openFromDashboard(): Promise<void> {
        await this.visit("admin/dashboard");
        await this.waitForVueMount();

        await this.page.keyboard.press("Control+k");

        await expect(this.queryInput).toBeVisible();
    }

    async search(term: string): Promise<void> {
        await this.queryInput.fill(term);
    }

    async openResult(label: string, path: string): Promise<void> {
        await this.result(label, path).click();
    }

    async openTopResultWithEnter(): Promise<void> {
        await this.queryInput.press("Enter");
    }

    async close(): Promise<void> {
        await this.queryInput.press("Escape");
    }

    async expectResultShown(label: string, path: string): Promise<void> {
        await expect(this.result(label, path)).toBeVisible();
    }

    async expectClosed(): Promise<void> {
        await expect(this.queryInput).toBeHidden();
    }
}
