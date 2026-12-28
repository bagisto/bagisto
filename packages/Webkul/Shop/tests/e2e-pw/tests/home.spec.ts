import { test } from "../setup";
import { generateEmail, uniqueStamp } from "../utils/faker";
import { deleteNewsletterSubscribersIfPresent } from "../utils/admin";
import { loginAsCustomer } from "../utils/customer";
import { HomePage } from "../pages/shop/HomePage";
import { NewsletterSubscribersAdminPage } from "../pages/admin/marketing/NewsletterSubscribersAdminPage";

const SUBSCRIBED = "You have successfully subscribed to our newsletter.";

const ALREADY_SUBSCRIBED = "You are already subscribed to our newsletter.";

const UNSUBSCRIBE_LINK_INVALID = "This unsubscribe link is no longer valid.";

test.describe("newsletter subscription", () => {
    let email: string;

    test.beforeEach(() => {
        email = generateEmail();
    });

    test.afterEach(async ({ adminPage }) => {
        await deleteNewsletterSubscribersIfPresent(adminPage, [email]);
    });

    test("should allow a guest to subscribe to the newsletter", async ({
        shopPage,
    }) => {
        const homePage = new HomePage(shopPage);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);
    });

    test("should tell a guest they are already subscribed when they subscribe twice", async ({
        shopPage,
    }) => {
        const homePage = new HomePage(shopPage);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(ALREADY_SUBSCRIBED);
    });

    test("should allow a signed in customer to subscribe to the newsletter", async ({
        shopPage,
    }) => {
        const homePage = new HomePage(shopPage);

        await loginAsCustomer(shopPage);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);
    });

    test("should tell a signed in customer they are already subscribed when they subscribe twice", async ({
        shopPage,
    }) => {
        const homePage = new HomePage(shopPage);

        await loginAsCustomer(shopPage);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(ALREADY_SUBSCRIBED);
    });

    test("should let a guest subscribe again once the admin unsubscribes them", async ({
        shopPage,
        adminPage,
    }) => {
        const homePage = new HomePage(shopPage);
        const subscribersPage = new NewsletterSubscribersAdminPage(adminPage);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);

        await subscribersPage.expectSubscribed(email, true);

        await subscribersPage.unsubscribe(email);
        await subscribersPage.expectSubscribed(email, false);

        await homePage.subscribeToNewsletter(email);
        await homePage.expectSubscriptionMessage(SUBSCRIBED);
    });

    test("should warn that an unsubscribe link no longer names a subscription", async ({
        shopPage,
    }) => {
        const homePage = new HomePage(shopPage);

        await homePage.openUnsubscribeLink(`gone-${uniqueStamp()}`);
        await homePage.expectSubscriptionMessage(UNSUBSCRIBE_LINK_INVALID);
    });
});
