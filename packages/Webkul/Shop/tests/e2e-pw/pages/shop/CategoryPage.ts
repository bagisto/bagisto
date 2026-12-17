import { expect, Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class CategoryPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get gridViewToggle() {
        return this.page.getByRole("button", { name: "Grid", exact: true });
    }

    private get listViewToggle() {
        return this.page.getByRole("button", { name: "List", exact: true });
    }

    private get gridViewSelected() {
        return this.gridViewToggle.and(
            this.page.locator(".icon-grid-view-fill"),
        );
    }

    private get listViewSelected() {
        return this.listViewToggle.and(this.page.locator(".icon-listing-fill"));
    }

    async open(slug: string, query = ""): Promise<void> {
        await this.visit(query ? `${slug}?${query}` : slug);

        await expect(this.gridViewToggle).toBeVisible();
    }

    async expectGridView(): Promise<void> {
        await expect(this.gridViewSelected).toBeVisible();
        await expect(this.listViewSelected).toHaveCount(0);
    }

    async expectListView(): Promise<void> {
        await expect(this.listViewSelected).toBeVisible();
        await expect(this.gridViewSelected).toHaveCount(0);
    }
}
