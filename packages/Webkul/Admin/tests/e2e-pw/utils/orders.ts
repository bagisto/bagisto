import type { AdminPage } from "../setup";
import type { ProductCreatePage } from "../pages/admin/catalog/products/ProductCreatePage";
import type { BaseProduct } from "../pages/admin/types/product.types";
import {
    CustomersPage,
    type CustomerData,
} from "../pages/admin/customers/CustomersPage";
import { CustomerDetailsPage } from "../pages/admin/customers/CustomerDetailsPage";
import { OrderCreatePage } from "../pages/admin/sales/OrderCreatePage";
import {
    generateDescription,
    generateFirstName,
    generateLastName,
    generatePhoneNumber,
    generateSKU,
    uniqueStamp,
} from "./faker";

export function buildCustomer(): CustomerData {
    const stamp = uniqueStamp();

    return {
        firstName: generateFirstName(),
        lastName: `${generateLastName()}${stamp}`,
        email: `order-${stamp}@example.com`,
        phone: generatePhoneNumber(),
        gender: "Other",
    };
}

export async function createSimpleProduct(
    productCreatePage: ProductCreatePage,
    overrides: Partial<BaseProduct> = {},
): Promise<string> {
    const name = `Simple ${uniqueStamp()}`;

    await productCreatePage.createSimpleProduct({
        name,
        productNumber: generateSKU(),
        shortDescription: generateDescription(),
        description: generateDescription(),
        price: "199",
        weight: "1",
        inventory: "100",
        ...overrides,
    });

    return name;
}

export async function createCustomerWithAddress(
    adminPage: AdminPage,
): Promise<CustomerData> {
    const customer = buildCustomer();
    const customersPage = new CustomersPage(adminPage);

    await customersPage.createCustomer(customer);
    await customersPage.openCustomer(customer.email);
    await new CustomerDetailsPage(adminPage).addAddress({
        firstName: customer.firstName,
        lastName: customer.lastName,
        email: customer.email,
        street: "Sector 62",
        city: "Noida",
        postcode: "201301",
        phone: customer.phone,
    });

    return customer;
}

export async function placeOrderForNewCustomer(
    adminPage: AdminPage,
    productName: string,
    shipping: "free" | "flatrate" = "free",
): Promise<string> {
    const customer = await createCustomerWithAddress(adminPage);

    return new OrderCreatePage(adminPage).placeOrderForCustomer(
        customer.email,
        productName,
        shipping,
    );
}
