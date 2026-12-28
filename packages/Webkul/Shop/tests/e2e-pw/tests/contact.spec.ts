import { test } from "../setup";
import { ContactPage, type ContactMessage } from "../pages/shop/ContactPage";
import { generateEmail, generateFirstName } from "../utils/faker";

function buildContactMessage(): ContactMessage {
    return {
        name: generateFirstName(),
        email: generateEmail(),
        phone: "9876543210",
        message: "Do you ship to Canada?",
    };
}

test.describe("contact us", () => {
    let contactPage: ContactPage;

    test.beforeEach(async ({ shopPage }) => {
        contactPage = new ContactPage(shopPage);
    });

    test("should thank a visitor who sends the contact form", async () => {
        await contactPage.send(buildContactMessage());

        await contactPage.expectThanked();
    });

    test("should keep a visitor on the form until they describe what they want", async () => {
        await contactPage.send({ ...buildContactMessage(), message: "" });

        await contactPage.expectFieldError("The Message field is required");
        await contactPage.expectStillOnForm();
    });
});
