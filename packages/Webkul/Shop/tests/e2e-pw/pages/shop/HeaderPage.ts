import { expect, Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export class HeaderPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get localeToggle() {
        return this.page.getByRole("button", { name: "Default locale" });
    }

    private get currencyToggle() {
        return this.page
            .locator("button")
            .filter({
                has: this.page.locator("span", {
                    hasText: /^\s*\S+\s+[A-Z]{3}\s*$/,
                }),
            })
            .filter({ visible: true });
    }

    private get menuButton() {
        return this.page.getByRole("button", { name: "Menu", exact: true });
    }

    private get mobileSearchInput() {
        return this.page
            .getByPlaceholder("Search products here")
            .filter({ visible: true });
    }

    private get openDrawer() {
        return this.page.locator("div.fixed.z-70").filter({ visible: true });
    }

    private categoryLink(name: string) {
        return this.page
            .locator("header")
            .getByRole("link", { name, exact: true });
    }

    private currencyOption(code: string) {
        return this.page
            .getByRole("button", {
                name: new RegExp(`^\\s*\\S+\\s+${code}\\s*$`),
            })
            .filter({ visible: true });
    }

    private localeOption(name: string) {
        return this.page.getByRole("button", { name, exact: true });
    }

    private mobileMenuCategory(name: string) {
        return this.openDrawer.getByRole("link", { name, exact: true });
    }

    async open(path: string): Promise<void> {
        await this.visit(path);

        await expect(this.localeToggle).toBeVisible();
    }

    async openOnPhone(path: string): Promise<void> {
        await this.page.setViewportSize({ width: 390, height: 844 });
        await this.visit(path);
        await this.waitForVueMount();

        await expect(this.menuButton).toBeVisible();
    }

    async openCategoryFromMobileMenu(name: string): Promise<void> {
        await this.menuButton.click();
        await this.mobileMenuCategory(name).click();
    }

    async searchFromMobileBar(term: string): Promise<void> {
        await this.mobileSearchInput.fill(term);
        await this.mobileSearchInput.press("Enter");

        await expect(this.page).toHaveURL(/search\?/);
    }

    async switchLocale(name: string): Promise<void> {
        await this.localeToggle.click();
        await this.localeOption(name).click();

        await expect(this.localeToggle).toContainText(name);
    }

    async switchCurrency(code: string): Promise<void> {
        await this.currencyToggle.click();

        await Promise.all([
            this.page.waitForURL(new RegExp(`currency=${code}`)),
            this.currencyOption(code).click(),
        ]);
    }

    async expectCurrentCurrency(label: string): Promise<void> {
        await expect(this.currencyToggle).toHaveText(label);
    }

    async expectCategoryInMenu(name: string): Promise<void> {
        await expect(this.categoryLink(name)).toBeVisible();
    }

    async expectOnCategoryPage(slug: string): Promise<void> {
        await expect(this.page).toHaveURL(new RegExp(`/${slug}$`));
    }

    async expectCategoryNotInMenu(name: string): Promise<void> {
        await expect(this.categoryLink(name)).toHaveCount(0);
    }
}
