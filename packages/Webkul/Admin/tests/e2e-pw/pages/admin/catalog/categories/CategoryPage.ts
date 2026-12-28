import { expect, type Page } from "@playwright/test";
import type { MediaFile } from "@shared/media-files";
import { MediaGalleryField } from "../../components/MediaGalleryField";
import { DatagridPage } from "../../DatagridPage";
import type { AdminPage } from "../../../../setup";
import type { LocaleData } from "../../settings/LocalesPage";
import { generateName, uniqueStamp } from "../../../../utils/faker";

export interface CategoryData {
    name: string;
    slug: string;
    position?: string;
    filterableAttribute?: string;
    parent?: string;
    description?: string;
}

export type CategoryMedia = "Logo" | "Banner";

export function buildCategory(): CategoryData {
    const name = `${generateName()} ${uniqueStamp()}`;

    return {
        name,
        slug: name.toLowerCase().replace(/[^a-z0-9]+/g, "-"),
    };
}

export class CategoryPage extends DatagridPage {
    constructor(page: Page) {
        super(page);
    }

    protected get gridPath(): string {
        return "admin/catalog/categories";
    }

    private get createLink() {
        return this.page.getByRole("link", { name: "Create Category" });
    }

    private get nameInput() {
        return this.page.locator('input[name="name"]');
    }

    private get slugInput() {
        return this.page.locator('input[name="slug"]');
    }

    private get localeNameInput() {
        return this.page.locator('input[name="en[name]"]');
    }

    private get positionInput() {
        return this.page.locator('input[name="position"]');
    }

    private get displayModeSelect() {
        return this.page.locator('select[name="display_mode"]');
    }

    private get statusInput() {
        return this.page.locator('input[type="checkbox"][name="status"]');
    }

    private get statusToggle() {
        return this.page.locator('label[for="status"]');
    }

    private get localeSwitcher() {
        return this.page.locator("button:has(span.icon-language)");
    }

    private get editedLocaleInput() {
        return this.page.locator('input[type="hidden"][name="locale"]');
    }

    private get rootParentOption() {
        return this.parentOption("Root");
    }

    private parentOption(name: string) {
        return this.page.getByText(name, { exact: true });
    }

    private get saveButton() {
        return this.page.getByRole("button", { name: "Save Category" });
    }

    private localeOption(name: string) {
        return this.page.getByRole("link", { name, exact: true });
    }

    private filterableAttributeOption(name: string) {
        return this.checkboxLabel(name);
    }

    private async waitForSlugSuggestedFromName(): Promise<void> {
        await expect(this.slugInput).not.toHaveValue("");
    }

    private async openCreateForm(): Promise<void> {
        await this.openGrid();
        await this.createLink.click();
        await this.openFormPage();

        await expect(this.rootParentOption).toBeVisible();
    }

    private async openEditForm(name: string): Promise<void> {
        await this.openGrid();
        await this.searchFor(name);
        await this.editIcon(name).click();
        await this.openFormPage();

        await expect(this.rootParentOption).toBeVisible();
    }

    private async openEditFormInLocale(
        name: string,
        locale: LocaleData,
    ): Promise<void> {
        await this.openEditForm(name);
        await this.localeSwitcher.click();
        await this.localeOption(locale.name).click();

        await expect(this.editedLocaleInput).toHaveValue(locale.code);

        await this.openFormPage();
    }

    private async save(): Promise<void> {
        await this.saveButton.click();

        await expect(
            this.flashMessage("Category updated successfully."),
        ).toBeVisible();
    }

    private async fillCreateForm(data: CategoryData): Promise<void> {
        await this.nameInput.fill(data.name);
        await this.waitForSlugSuggestedFromName();
        await this.slugInput.fill(data.slug);
        await this.parentOption(data.parent ?? "Root").click();
        await this.positionInput.fill(data.position ?? "1");
        await this.fillDescription(data.description);
        await this.setSwitch(this.statusToggle, this.statusInput, true);
        await this.filterableAttributeOption(
            data.filterableAttribute ?? "Price",
        ).click();

        await expect(this.slugInput).toHaveValue(data.slug);
    }

    private async fillDescription(description?: string): Promise<void> {
        if (!description) {
            await this.displayModeSelect.selectOption("products_only");

            return;
        }

        await (this.page as AdminPage).fillInTinymce(
            "#description_ifr",
            description,
        );
        await this.displayModeSelect.selectOption("products_and_description");
    }

    mediaField(field: CategoryMedia): MediaGalleryField {
        return MediaGalleryField.underHeading(this.page, field);
    }

    async attemptCreateCategoryWithMedia(
        data: CategoryData,
        field: CategoryMedia,
        file: MediaFile,
    ): Promise<void> {
        await this.openCreateForm();
        await this.fillCreateForm(data);
        await this.mediaField(field).attach(file);
        await this.saveButton.click();
    }

    async attemptSaveMedia(
        name: string,
        field: CategoryMedia,
        file: MediaFile,
    ): Promise<void> {
        await this.openEditForm(name);
        await this.mediaField(field).attach(file);
        await this.saveButton.click();
    }

    async saveMedia(
        name: string,
        field: CategoryMedia,
        file: MediaFile,
    ): Promise<void> {
        await this.attemptSaveMedia(name, field, file);

        await expect(
            this.flashMessage("Category updated successfully."),
        ).toBeVisible();
    }

    async saveMediaInLocale(
        name: string,
        field: CategoryMedia,
        file: MediaFile,
        locale: LocaleData,
    ): Promise<void> {
        await this.openEditFormInLocale(name, locale);
        await this.mediaField(field).attach(file);
        await this.save();
    }

    async removeMediaInLocale(
        name: string,
        field: CategoryMedia,
        locale: LocaleData,
    ): Promise<void> {
        await this.openEditFormInLocale(name, locale);
        await this.mediaField(field).removeAt(0);
        await this.save();
    }

    async readMediaUrl(name: string, field: CategoryMedia): Promise<string> {
        await this.openEditForm(name);

        return this.mediaField(field).readStoredUrl();
    }

    async readMediaUrlInLocale(
        name: string,
        field: CategoryMedia,
        locale: LocaleData,
    ): Promise<string> {
        await this.openEditFormInLocale(name, locale);

        return this.mediaField(field).readStoredUrl();
    }

    async createCategory(data: CategoryData): Promise<void> {
        await this.openCreateForm();
        await this.fillCreateForm(data);
        await this.saveButton.click();

        await expect(
            this.flashMessage("Category created successfully."),
        ).toBeVisible();
    }

    async attemptCreateCategory(data: CategoryData): Promise<void> {
        await this.openCreateForm();
        await this.fillCreateForm(data);
        await this.saveButton.click();
    }

    async submitEmptyCreateForm(): Promise<void> {
        await this.openCreateForm();
        await this.saveButton.click();
    }

    async renameCategory(name: string, newName: string): Promise<void> {
        await this.openEditForm(name);
        await this.localeNameInput.fill(newName);
        await this.saveButton.click();

        await expect(
            this.flashMessage("Category updated successfully."),
        ).toBeVisible();
    }

    async deleteCategory(name: string): Promise<void> {
        await this.openGrid();
        await this.searchFor(name);
        await this.deleteRow(
            name,
            "The category has been successfully deleted.",
        );
    }

    async attemptDeleteCategory(name: string): Promise<void> {
        await this.openGrid();
        await this.applyTextFilter("Name", name);

        const row = await this.rowWithColumnValue("Name", name);

        await row.locator("span.icon-delete").click();
        await this.agreeButton.click();
    }

    async deleteCategoriesIfPresent(names: string[]): Promise<void> {
        await this.deleteRowsIfPresent(
            names,
            "The category has been successfully deleted.",
        );
    }

    async massUpdateStatus(
        names: string[],
        status: "Active" | "Inactive",
    ): Promise<void> {
        await this.openGrid();
        await this.selectRows(names);
        await this.applyMassAction("Update Status", status);

        await expect(
            this.flashMessage("Category updated successfully."),
        ).toBeVisible();
    }

    async massDeleteCategories(names: string[]): Promise<void> {
        await this.openGrid();
        await this.selectRows(names);
        await this.applyMassAction("Delete");

        await expect(
            this.flashMessage("The category has been successfully deleted."),
        ).toBeVisible();
    }

    async filterByParent(parent: string): Promise<void> {
        await this.openGrid();
        await this.applyDropdownFilter("Parent Category", parent);
    }

    async expectCategoryListed(
        name: string,
        status: "Active" | "Inactive",
    ): Promise<void> {
        await this.expectSearchedRowCount(name, 1);

        await expect(this.row(name)).toContainText(status);
    }

    async expectCategoryParent(name: string, parent: string): Promise<void> {
        await this.openGrid();
        await this.searchFor(name);

        const row = await this.rowWithColumnValue("Name", name);

        await expect(row).toHaveCount(1);
        await expect(await this.cellOf(row, "Parent Category")).toHaveText(
            parent,
        );
    }

    async expectFilteredCategoryListed(name: string): Promise<void> {
        await expect(await this.rowWithColumnValue("Name", name)).toHaveCount(
            1,
        );
    }

    async expectFilteredCategoryAbsent(name: string): Promise<void> {
        await expect(await this.rowWithColumnValue("Name", name)).toHaveCount(
            0,
        );
    }

    async expectCategoryAbsent(name: string): Promise<void> {
        await this.expectSearchedRowCount(name, 0);
    }

    async expectRootCategoryListed(): Promise<void> {
        await this.openGrid();
        await this.applyTextFilter("Name", "Root");

        await expect(await this.rowWithColumnValue("Name", "Root")).toHaveCount(
            1,
        );
    }

    async expectNameInEditForm(name: string): Promise<void> {
        await this.openEditForm(name);

        await expect(this.localeNameInput).toHaveValue(name);
    }

    async expectMediaInEditForm(
        name: string,
        field: CategoryMedia,
    ): Promise<void> {
        await this.openEditForm(name);
        await this.mediaField(field).expectStored();
    }

    async expectNoMediaInLocale(
        name: string,
        field: CategoryMedia,
        locale: LocaleData,
    ): Promise<void> {
        await this.openEditFormInLocale(name, locale);
        await this.mediaField(field).expectEmpty();
    }

    async expectValidationError(message: string): Promise<void> {
        await this.expectValidationMessage(message);
    }

    async expectErrorMessage(message: string): Promise<void> {
        await expect(this.flashMessage(message)).toBeVisible();
    }

    async expectStillOnCreateForm(): Promise<void> {
        await expect(this.page).toHaveURL(/catalog\/categories\/create/);
    }
}
