import { largeImage, notAnImage } from "@shared/media-files";
import { test } from "../setup";
import { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import { ProductListPage } from "../pages/admin/catalog/products/ProductListPage";
import { AuthPage } from "../pages/shop/AuthPage";
import { ReviewPage, type ReviewData } from "../pages/shop/ReviewPage";
import { loginAsCustomer } from "../utils/customer";
import { generateDescription, generateName, uniqueStamp } from "../utils/faker";

test.describe("product reviews", () => {
    let productName: string;
    let productListPage: ProductListPage;

    test.beforeEach(async ({ adminPage }) => {
        productListPage = new ProductListPage(adminPage);
        productName = `Reviewed-${uniqueStamp()}`;

        await new ProductCreatePage(adminPage).createProduct({
            type: "simple",
            sku: `SKU-${uniqueStamp()}`,
            name: productName,
            shortDescription: "Short desc",
            description: "Full desc",
            price: 199,
            weight: 1,
            inventory: 100,
        });
    });

    test.afterEach(async () => {
        await productListPage.deleteProductsIfPresent([productName]);
    });

    test("should accept a review from a signed in customer and hold it for approval", async ({
        shopPage,
    }) => {
        const reviewPage = new ReviewPage(shopPage);
        const title = `${generateName()} ${uniqueStamp()}`;

        await loginAsCustomer(shopPage);
        await reviewPage.openProduct(productName);
        await reviewPage.submitReview({
            title,
            comment: generateDescription(),
            rating: 5,
        });

        await reviewPage.openProduct(productName);
        await reviewPage.expectReviewHidden(title);
    });

    test("should list a review in its author's account only and open its product from there", async ({
        shopPage,
    }) => {
        const reviewPage = new ReviewPage(shopPage);
        const review: ReviewData = {
            title: `${generateName()} ${uniqueStamp()}`,
            comment: generateDescription(),
            rating: 4,
        };

        await loginAsCustomer(shopPage);
        await reviewPage.openProduct(productName);
        await reviewPage.submitReview(review);

        await reviewPage.openAccountReviews();
        await reviewPage.expectAccountReviewListed(review);

        await reviewPage.openProductFromAccountReview(review.title);

        await new AuthPage(shopPage).logout();
        await loginAsCustomer(shopPage);

        await reviewPage.openAccountReviews();
        await reviewPage.expectNoAccountReviews();
    });

    test("should reject a review without a title, comment and rating", async ({
        shopPage,
    }) => {
        const reviewPage = new ReviewPage(shopPage);

        await loginAsCustomer(shopPage);
        await reviewPage.openProduct(productName);
        await reviewPage.submitEmptyReview();

        await reviewPage.expectValidationError("The Title field is required");
        await reviewPage.expectValidationError("The Comment field is required");
    });

    test("should say why an attachment was refused and keep the form open", async ({
        shopPage,
    }) => {
        const reviewPage = new ReviewPage(shopPage);
        const title = `${generateName()} ${uniqueStamp()}`;

        await loginAsCustomer(shopPage);
        await reviewPage.openProduct(productName);
        await reviewPage.attemptReviewWithAttachment(
            { title, comment: generateDescription(), rating: 5 },
            notAnImage(),
        );

        await reviewPage.expectValidationError(
            "The Attachments field must be a file of type",
        );
        await reviewPage.expectReviewFormStillOpen(title);
    });

    test("should refuse an attachment larger than the review takes before sending it", async ({
        shopPage,
    }) => {
        const reviewPage = new ReviewPage(shopPage);
        const attachment = largeImage(10241);

        await loginAsCustomer(shopPage);
        await reviewPage.openProduct(productName);
        await reviewPage.pickAttachment(attachment);

        await reviewPage.expectValidationError(
            "The file exceeds the maximum upload size of",
        );
        await reviewPage.expectAttachmentNotPicked(attachment);
    });
});
