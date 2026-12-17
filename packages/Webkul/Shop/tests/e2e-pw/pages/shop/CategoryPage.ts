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

    async open(slug: string, query = ""): Promise<void> {
        await this.visit(query ? `${slug}?${query}` : slug);

        await expect(this.gridViewToggle).toBeVisible();
    }

    async expectGridView(): Promise<void> {
        await expect(this.gridViewToggle).toHaveClass(/icon-grid-view-fill/);
        await expect(this.listViewToggle).not.toHaveClass(/icon-listing-fill/);
    }

    async expectListView(): Promise<void> {
        await expect(this.listViewToggle).toHaveClass(/icon-listing-fill/);
        await expect(this.gridViewToggle).not.toHaveClass(
            /icon-grid-view-fill/,
        );
    }
}
