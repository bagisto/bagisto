import { expect, type Page } from "@playwright/test";
import { BasePage } from "../../../BasePage";
import { ProductListPage } from "./ProductListPage";
import { escapeRegExp } from "@shared/regex";

export type LinkedProductList =
    "Related Products" | "Up-Sell Products" | "Cross-Sell Products";

export class ProductEditPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get saveButton() {
        return this.page.getByRole("button", { name: "Save Product" });
    }

    private get skuInput() {
        return this.page.locator('input[name="sku"]');
    }

    private get productSearchInput() {
        return this.page.getByPlaceholder("Search by name");
    }

    private get addSelectedProductButton() {
        return this.page.getByText("Add Selected Product", { exact: true });
    }

    private get groupPriceForm() {
        return this.page.locator("form").filter({
            has: this.page.locator('select[name="customer_group_id"]'),
        });
    }

    private get addGroupPriceLink() {
        return this.page
            .locator("p.cursor-pointer")
            .filter({ hasText: /^\s*Add New\s*$/ });
    }

    private exactText(text: string) {
        return this.page.locator("p", {
            hasText: new RegExp(`^\\s*${escapeRegExp(text)}\\s*$`),
        });
    }

    private linkSection(list: LinkedProductList) {
        return this.page
            .locator("div.box-shadow")
            .filter({ has: this.exactText(list) });
    }

    private linkButton(list: LinkedProductList) {
        return this.linkSection(list)
            .locator("div.secondary-button")
            .filter({ hasText: /^\s*Add Product\s*$/ });
    }

    private searchedProduct(productName: string) {
        return this.page
            .locator("div.border-b")
            .filter({ has: this.exactText(productName) })
            .locator('label[for^="searched-product"]');
    }

    private advancedSelectField(code: string) {
        return this.page.locator(`div.relative:has(> div[name="${code}"])`);
    }

    private advancedSelectTrigger(code: string) {
        return this.advancedSelectField(code).locator(`> div[name="${code}"]`);
    }

    private advancedSelectInput(code: string) {
        return this.advancedSelectField(code).locator(
            `input[type="hidden"][name="${code}"]`,
        );
    }

    private advancedSelectOption(code: string, label: string) {
        return this.advancedSelectField(code)
            .locator("div.max-h-60 > div")
            .filter({ hasText: new RegExp(`^\\s*${escapeRegExp(label)}\\s*$`) });
    }

    private categoryLabel(name: string) {
        return this.page.locator("label", {
            hasText: new RegExp(`^\\s*${escapeRegExp(name)}\\s*$`),
        });
    }

    private categoryCheckbox(name: string) {
        return this.categoryLabel(name).locator('input[type="checkbox"]');
    }

    async openProduct(name: string): Promise<void> {
        const listPage = new ProductListPage(this.page);

        await listPage.open();
        await listPage.searchFor(name);
        await this.page
            .locator("div.row:not(.datagrid-head)")
            .filter({
                has: this.page.locator("p", {
                    hasText: new RegExp(`^\\s*${escapeRegExp(name)}\\s*$`),
                }),
            })
            .locator("span.icon-sort-right")
            .filter({ visible: true })
            .click();

        await expect(this.page).toHaveURL(/catalog\/products\/edit\/\d+/);
        await this.waitForVueMount();
        await expect(this.saveButton).toBeVisible();
        await expect(this.skuInput).toHaveValue(/.+/);
    }

    async fillInput(name: string, value: string): Promise<void> {
        const input = this.page.locator(`input[name="${name}"]`);

        await input.fill(value);

        await expect(input).toHaveValue(value);
    }

    async selectOption(code: string, label: string): Promise<void> {
        await this.advancedSelectTrigger(code).click();
        await this.advancedSelectOption(code, label).click();

        await expect(this.advancedSelectInput(code)).toHaveValue(/.+/);
        await expect(this.advancedSelectTrigger(code)).toContainText(label);
    }

    async assignCategory(name: string): Promise<void> {
        await expect(this.categoryCheckbox(name)).toBeAttached();

        if (!(await this.categoryCheckbox(name).isChecked())) {
            await this.categoryLabel(name).click();
        }

        await expect(this.categoryCheckbox(name)).toBeChecked();
    }

    async setToggle(name: string, enabled: boolean): Promise<void> {
        const input = this.page.locator(`input[type="checkbox"][name="${name}"]`);

        if ((await input.isChecked()) !== enabled) {
            await this.page.locator(`label[for="${name}"]`).click();
        }

        await expect(input).toBeChecked({ checked: enabled });
    }

    async linkProduct(
        list: LinkedProductList,
        productName: string,
    ): Promise<void> {
        await this.linkButton(list).click();
        await this.productSearchInput.fill(productName);
        await this.productSearchInput.press("Tab");
        await this.searchedProduct(productName).click();
        await this.addSelectedProductButton.click();

        await expect(
            this.linkSection(list).locator(this.exactText(productName)),
        ).toBeVisible();
    }

    async addFixedGroupPrice(group: string, price: number): Promise<void> {
        await this.addGroupPriceLink.click();
        await this.groupPriceForm
            .locator('select[name="customer_group_id"]')
            .selectOption({ label: group });
        await this.groupPriceForm.locator('input[name="qty"]').fill("1");
        await this.groupPriceForm
            .locator('select[name="value_type"]')
            .selectOption("fixed");
        await this.groupPriceForm
            .locator('input[name="value"]')
            .fill(price.toString());
        await this.groupPriceForm
            .getByRole("button", { name: "Save", exact: true })
            .click();

        await expect(
            this.page.locator(
                'input[name$="[value]"][name^="customer_group_prices"]',
            ),
        ).toHaveValue(price.toString());
    }

    async save(): Promise<void> {
        await this.saveButton.click();

        await expect(this.page.getByText("Product updated successfully")).toBeVisible();
    }
}
