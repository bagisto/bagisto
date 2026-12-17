import { test } from "../setup";
import { LoginPage } from "../pages/admin/auth/LoginPage";
import { TwoFactorPage } from "../pages/admin/auth/TwoFactorPage";
import { UsersPage } from "../pages/admin/settings/UsersPage";
import { actFromOwnClientAddress } from "../utils/client-address";
import { env } from "../utils/env";
import { generateFullName, uniqueStamp } from "../utils/faker";
import { totpCode } from "../utils/totp";

test.describe("admin authentication", () => {
    test("should sign in with valid credentials and reach the dashboard", async ({
        page,
    }) => {
        const loginPage = new LoginPage(page);

        await loginPage.login(env.adminEmail, env.adminPassword);
    });

    test("should refuse a wrong password", async ({ page }) => {
        const loginPage = new LoginPage(page);

        await loginPage.attemptLogin(env.adminEmail, `${env.adminPassword}x`);

        await loginPage.expectLoginRefused(
            "Please check your credentials and try again.",
        );
        await loginPage.expectDashboardRequiresLogin();
    });

    test("should end the session on logout", async ({ page }) => {
        const loginPage = new LoginPage(page);

        await loginPage.login(env.adminEmail, env.adminPassword);
        await loginPage.logout();

        await loginPage.expectDashboardRequiresLogin();
    });
});

test.describe("admin two factor verification page", () => {
    test("should send an admin with two factor authentication off to the dashboard", async ({
        adminPage,
    }) => {
        const twoFactorPage = new TwoFactorPage(adminPage);

        await twoFactorPage.openVerificationPage();

        await twoFactorPage.expectSentToDashboard();
    });

    test("should send a signed out visitor to the login page", async ({
        page,
    }) => {
        const twoFactorPage = new TwoFactorPage(page);

        await twoFactorPage.openVerificationPage();

        await twoFactorPage.expectSentToLogin();
    });
});

test.describe("admin two factor enrolment", () => {
    let usersPage: UsersPage;
    let enrolledEmail: string | null;

    test.beforeEach(async ({ adminPage, page }) => {
        usersPage = new UsersPage(adminPage);
        enrolledEmail = null;

        await actFromOwnClientAddress(page);
    });

    test.afterEach(async () => {
        if (enrolledEmail) {
            await usersPage.deleteUsersIfPresent([enrolledEmail]);
        }
    });

    test("should show the qr code to scan and ask for a code at the next sign in once enrolled", async ({
        page,
    }) => {
        const stamp = uniqueStamp();
        const user = {
            name: `${generateFullName()} ${stamp}`,
            email: `two-factor-${stamp}@example.com`,
            password: "user12345",
            role: "Administrator",
            active: true,
        };

        enrolledEmail = user.email;

        await usersPage.createUser(user);

        const loginPage = new LoginPage(page);
        const twoFactorPage = new TwoFactorPage(page);

        await loginPage.login(user.email, user.password);

        const secret = await twoFactorPage.startEnrolment();

        await twoFactorPage.expectQrCodeShown();

        await twoFactorPage.confirmEnrolment(totpCode(secret));
        await twoFactorPage.expectBackupCodesShown(8);
        await twoFactorPage.closeBackupCodes();

        await loginPage.logout();
        await loginPage.attemptLogin(user.email, user.password);

        await twoFactorPage.expectAskedForCode();

        await twoFactorPage.verifySignIn(totpCode(secret, 1));
    });

    test("should sign an admin in with a backup code and stop asking for a code once two factor is off", async ({
        page,
    }) => {
        const stamp = uniqueStamp();
        const user = {
            name: `${generateFullName()} ${stamp}`,
            email: `backup-code-${stamp}@example.com`,
            password: "user12345",
            role: "Administrator",
            active: true,
        };

        enrolledEmail = user.email;

        await usersPage.createUser(user);

        const loginPage = new LoginPage(page);
        const twoFactorPage = new TwoFactorPage(page);

        await loginPage.login(user.email, user.password);

        const secret = await twoFactorPage.startEnrolment();

        await twoFactorPage.confirmEnrolment(totpCode(secret));

        const [backupCode] = await twoFactorPage.readBackupCodes();

        await twoFactorPage.closeBackupCodes();
        await loginPage.logout();
        await loginPage.attemptLogin(user.email, user.password);

        await twoFactorPage.expectAskedForCode();

        await twoFactorPage.verifySignIn(backupCode);
        await twoFactorPage.switchOff();
        await loginPage.logout();

        await loginPage.login(user.email, user.password);
    });
});

test.describe("admin password reset", () => {
    test.beforeEach(async ({ page }) => {
        await actFromOwnClientAddress(page);
    });

    test("should answer a reset request alike whether or not the email is registered", async ({
        page,
    }) => {
        const loginPage = new LoginPage(page);

        await loginPage.requestPasswordReset(env.adminEmail);
        await loginPage.expectResetLinkSent();

        await loginPage.requestPasswordReset(
            `nobody-${uniqueStamp()}@example.com`,
        );
        await loginPage.expectResetLinkSent();
    });
});
