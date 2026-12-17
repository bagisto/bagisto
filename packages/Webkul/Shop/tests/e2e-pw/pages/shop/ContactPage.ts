import { expect, type Page } from "@playwright/test";
import { BasePage } from "../BasePage";

export interface ContactMessage {
    name: string;
    email: string;
    phone: string;
    message: string;
}

export class ContactPage extends BasePage {
    constructor(page: Page) {
        super(page);
    }

    private get contactForm() {
        return this.page.locator('form[action$="/contact-us/send-mail"]');
    }

    private get nameInput() {
        return this.contactForm.getByRole("textbox", {
            name: "Name",
            exact: true,
        });
    }

    private get emailInput() {
        return this.contactForm.getByRole("textbox", {
            name: "Email",
            exact: true,
        });
    }

    private get phoneInput() {
        return this.contactForm.getByRole("textbox", {
            name: "Phone Number",
            exact: true,
        });
    }

    private get messageInput() {
        return this.contactForm.getByRole("textbox", {
            name: "Message",
            exact: true,
        });
    }

    private get submitButton() {
        return this.contactForm.getByRole("button", {
            name: "Submit",
            exact: true,
        });
    }

    async send(contact: ContactMessage): Promise<void> {
        await this.visit("contact-us");
        await this.waitForVueMount();

        await this.nameInput.fill(contact.name);
        await this.emailInput.fill(contact.email);
        await this.phoneInput.fill(contact.phone);
        await this.messageInput.fill(contact.message);
        await this.submitButton.click();
    }

    async expectThanked(): Promise<void> {
        await expect(
            this.page
                .getByText(
                    "Thanks for contacting us with your comments and questions.",
                )
                .filter({ visible: true }),
        ).toBeVisible();
    }

    async expectFieldError(message: string): Promise<void> {
        await expect(
            this.page.getByText(message, { exact: true }),
        ).toBeVisible();
    }

    async expectStillOnForm(): Promise<void> {
        await expect(this.page).toHaveURL(/\/contact-us$/);
        await expect(this.submitButton).toBeVisible();
    }
}
