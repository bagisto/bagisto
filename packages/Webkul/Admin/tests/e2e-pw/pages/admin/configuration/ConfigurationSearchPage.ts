import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../BasePage";

export class ConfigurationSearchPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page
            .getByRole("textbox", { name: "Search", exact: true })
            .filter({ visible: true });
    }

    private get noResultNotice() {
        return this.page.getByText("No result found", { exact: true });
    }

    private result(path: string) {
        return this.page.getByRole("link", { name: path, exact: true });
    }

    async search(term: string): Promise<void> {
        await this.visit("admin/configuration");
        await this.waitForVueMount();

        await this.searchInput.fill(term);
        await this.searchInput.press("Enter");
    }

    async openResult(path: string): Promise<void> {
        await this.result(path).click();
    }

    async expectResult(path: string): Promise<void> {
        await expect(this.result(path)).toBeVisible();
    }

    async expectNoResult(): Promise<void> {
        await expect(this.noResultNotice).toBeVisible();
    }
}
