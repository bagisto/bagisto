<?php

namespace Webkul\Attribute\Enums;

/**
 * The cases reflect from AttributeTableSeeder
 *
 * @see \Webkul\Installer\Database\Seeders\Attribute\AttributeTableSeeder.php
 */
enum AttributeCodeEnum: string
{
    case SKU = 'sku';
    case NAME = 'name';
    case URL_KEY = 'url_key';
    case TAX_CATEGORY_ID = 'tax_category_id';
    case NEW = 'new';
    case FEATURED = 'featured';
    case VISIBLE_INDIVIDUALLY = 'visible_individually';
    case STATUS = 'status';
    case SHORT_DESCRIPTION = 'short_description';
    case DESCRIPTION = 'description';
    case PRICE = 'price';
    case COST = 'cost';
    case SPECIAL_PRICE = 'special_price';
    case SPECIAL_PRICE_FROM = 'special_price_from';
    case SPECIAL_PRICE_TO = 'special_price_to';
    case META_TITLE = 'meta_title';
    case META_KEYWORDS = 'meta_keywords';
    case META_DESCRIPTION = 'meta_description';
    case LENGTH = 'length';
    case WIDTH = 'width';
    case HEIGHT = 'height';
    case WEIGHT = 'weight';
    case COLOR = 'color';
    case SIZE = 'size';
    case BRAND = 'brand';
    case GUEST_CHECKOUT = 'guest_checkout';
    case PRODUCT_NUMBER = 'product_number';
    case MANAGE_STOCK = 'manage_stock';
    case ALLOW_RMA = 'allow_rma';
    case RMA_RULE_ID = 'rma_rule_id';
}
