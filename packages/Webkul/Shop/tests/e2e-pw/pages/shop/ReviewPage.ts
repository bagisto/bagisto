import { expect, type Page } from "@playwright/test";
import type { MediaFile } from "@shared/media-files";
import { BasePage } from "../BasePage";

export interface ReviewData {
    title: string;
    comment: string;
    rating: 1 | 2 | 3 | 4 | 5;
}

export class ReviewPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get searchInput() {
        return this.page.getByPlaceholder("Search products here");
    }

    private get cookieConsentAccept() {
        return this.page
            .locator(".js-cookie-consent")
            .getByRole("button", { name: "Accept" });
    }

    private get reviewsTab() {
        return this.page.getByRole("tab", { name: "Reviews" });
    }

    private get reviewTabPanel() {
        return this.page.locator("#review-tab");
    }

    private get writeReviewButton() {
        return this.reviewTabPanel.getByText("Write a Review");
    }

    private get titleInput() {
        return this.page.getByPlaceholder("Title");
    }

    private get commentInput() {
        return this.page.getByPlaceholder("Comment");
    }

    private get submitButton() {
        return this.page.getByRole("button", { name: "Submit Review" });
    }

    private get attachmentsInput() {
        return this.reviewTabPanel.locator(
            'input[type="file"][id$="_fileInput"]',
        );
    }

    private productLink(productName: string) {
        return this.page
            .locator("div.group")
            .filter({ has: this.page.locator(`p:text-is("${productName}")`) })
            .getByRole("link", { name: productName });
    }

    private ratingStar(rating: number) {
        return this.reviewTabPanel.getByRole("button", {
            name: `Rating ${rating} Stars`,
        });
    }

    private accountReview(title: string) {
        return this.page.getByRole("link", { name: title, exact: true });
    }

    private async dismissCookieConsent(): Promise<void> {
        if (await this.cookieConsentAccept.count()) {
            await this.cookieConsentAccept.click();

            await expect(this.cookieConsentAccept).toBeHidden();
        }
    }

    async openProduct(productName: string): Promise<void> {
        await this.visit("");
        await this.searchInput.fill(productName);
        await this.searchInput.press("Enter");

        await expect(this.productLink(productName)).toHaveCount(1);

        await this.productLink(productName).click();
        await this.dismissCookieConsent();

        await expect(this.reviewsTab).toBeVisible();
    }

    async openAccountReviews(): Promise<void> {
        await this.visit("customer/account/reviews");

        await expect(this.page).toHaveURL(/customer\/account\/reviews$/);
    }

    async openProductFromAccountReview(title: string): Promise<void> {
        await this.accountReview(title).click();
        await this.dismissCookieConsent();

        await expect(this.reviewsTab).toBeVisible();
    }

    async openReviewsTab(): Promise<void> {
        await this.reviewsTab.click();

        await expect(this.reviewTabPanel).toBeVisible();
    }

    async openReviewForm(): Promise<void> {
        await this.openReviewsTab();
        await this.writeReviewButton.click();

        await expect(this.submitButton).toBeVisible();
    }

    async submitReview(review: ReviewData): Promise<void> {
        await this.openReviewForm();
        await this.ratingStar(review.rating).click();

        await expect(this.ratingStar(review.rating)).toHaveAttribute(
            "aria-pressed",
            "true",
        );

        await this.titleInput.fill(review.title);
        await this.commentInput.fill(review.comment);
        await this.submitButton.click();

        await expect(
            this.page.getByText("Review submitted successfully.").first(),
        ).toBeVisible();
    }

    async attemptReviewWithAttachment(
        review: ReviewData,
        attachment: MediaFile,
    ): Promise<void> {
        await this.openReviewForm();
        await this.ratingStar(review.rating).click();

        await expect(this.ratingStar(review.rating)).toHaveAttribute(
            "aria-pressed",
            "true",
        );

        await this.attachmentsInput.setInputFiles(attachment);
        await this.titleInput.fill(review.title);
        await this.commentInput.fill(review.comment);
        await this.submitButton.click();
    }

    async pickAttachment(attachment: MediaFile): Promise<void> {
        await this.openReviewForm();
        await this.attachmentsInput.setInputFiles(attachment);
    }

    async submitEmptyReview(): Promise<void> {
        await this.openReviewForm();
        await this.submitButton.click();
    }

    async expectValidationError(message: string): Promise<void> {
        await expect(
            this.reviewTabPanel.getByText(message).first(),
        ).toBeVisible();
    }

    async expectAttachmentNotPicked(attachment: MediaFile): Promise<void> {
        await expect(
            this.reviewTabPanel.getByAltText(attachment.name),
        ).toHaveCount(0);
    }

    async expectReviewFormStillOpen(title: string): Promise<void> {
        await expect(this.submitButton).toBeVisible();
        await expect(this.titleInput).toHaveValue(title);
    }

    async expectAccountReviewListed(review: ReviewData): Promise<void> {
        const listed = this.accountReview(review.title);

        await expect(listed).toBeVisible();
        await expect(
            listed.getByText(review.comment).filter({ visible: true }),
        ).toBeVisible();
    }

    async expectNoAccountReviews(): Promise<void> {
        await expect(
            this.page.getByText("You have not reviewed any product yet"),
        ).toBeVisible();
    }

    async expectReviewHidden(title: string): Promise<void> {
        await this.openReviewsTab();

        await expect(
            this.reviewTabPanel.getByText(title, { exact: true }),
        ).toHaveCount(0);
    }

    async expectWriteReviewUnavailable(): Promise<void> {
        await this.openReviewsTab();

        await expect(this.writeReviewButton).toHaveCount(0);
    }
}
