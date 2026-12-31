<?php

use Webkul\Core\Enums\SupportedFilesystemEnum;
use Webkul\Core\Mail\Transport\DynamicMailTransport;
use Webkul\Core\Repositories\CountryRepository;
use Webkul\MagicAI\AiProvider;
use Webkul\Product\Enums\ElasticAuthEnum;
use Webkul\Product\Services\Search\SearchEngineOptions;
use Webkul\Sales\Models\Order;
use Webkul\Tax\Repositories\TaxCategoryRepository;

return [
    /**
     * General.
     */
    [
        'key' => 'general',
        'name' => 'admin::app.configuration.index.general.title',
        'info' => 'admin::app.configuration.index.general.info',
        'sort' => 1,
    ], [
        'key' => 'general.general',
        'name' => 'admin::app.configuration.index.general.general.title',
        'info' => 'admin::app.configuration.index.general.general.info',
        'icon' => 'settings/store.svg',
        'sort' => 1,
    ], [
        'key' => 'general.general.locale_options',
        'name' => 'admin::app.configuration.index.general.general.unit-options.title',
        'info' => 'admin::app.configuration.index.general.general.unit-options.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'weight_unit',
                'title' => 'admin::app.configuration.index.general.general.unit-options.weight-unit',
                'type' => 'select',
                'default' => 'kgs',
                'options' => [
                    [
                        'title' => 'lbs',
                        'value' => 'lbs',
                    ], [
                        'title' => 'kgs',
                        'value' => 'kgs',
                    ],
                ],
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'general.general.breadcrumbs',
        'name' => 'admin::app.configuration.index.general.general.breadcrumbs.title',
        'info' => 'admin::app.configuration.index.general.general.breadcrumbs.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'shop',
                'title' => 'admin::app.configuration.index.general.general.breadcrumbs.shop',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'general.content',
        'name' => 'admin::app.configuration.index.general.content.title',
        'info' => 'admin::app.configuration.index.general.content.info',
        'icon' => 'settings/content.svg',
        'sort' => 2,
    ], [
        'key' => 'general.content.header_offer',
        'name' => 'admin::app.configuration.index.general.content.header-offer.title',
        'info' => 'admin::app.configuration.index.general.content.header-offer.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.general.content.header-offer.offer-title',
                'type' => 'text',
                'default' => 'Get UPTO 40% OFF on your 1st order',
                'validation' => 'max:100',
            ], [
                'name' => 'redirection_title',
                'title' => 'admin::app.configuration.index.general.content.header-offer.redirection-title',
                'type' => 'text',
                'default' => 'SHOP NOW',
                'validation' => 'max:25',
            ], [
                'name' => 'redirection_link',
                'title' => 'admin::app.configuration.index.general.content.header-offer.redirection-link',
                'type' => 'text',
            ],
        ],
    ], [
        'key' => 'general.content.footer',
        'name' => 'admin::app.configuration.index.general.content.copyright-content.title',
        'info' => 'admin::app.configuration.index.general.content.copyright-content.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'copyright_content',
                'title' => 'admin::app.configuration.index.general.content.copyright-content.title',
                'type' => 'text',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'general.content.speculation_rules',
        'name' => 'admin::app.configuration.index.general.content.speculation-rules.title',
        'info' => 'admin::app.configuration.index.general.content.speculation-rules.info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.enable-speculation',
                'type' => 'boolean',
                'default' => 0,
            ], [
                'name' => 'prerender_enabled',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.enabled',
                'type' => 'boolean',
                'default' => 0,
            ], [
                'name' => 'prerender_ignore_urls',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.ignore-urls',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.ignore-urls-info',
                'type' => 'textarea',
                'default' => '/customer/account/*|/checkout/*',
                'depends' => 'prerender_enabled:1',
            ], [
                'name' => 'prerender_ignore_url_params',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.ignore-url-params',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.ignore-url-params-info',
                'type' => 'textarea',
                'depends' => 'prerender_enabled:1',
            ], [
                'name' => 'prerender_eagerness',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.eagerness',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.eagerness-info',
                'type' => 'select',
                'default' => 'moderate',
                'depends' => 'prerender_enabled:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.eager',
                        'value' => 'eager',
                    ],
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.moderate',
                        'value' => 'moderate',
                    ],
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prerender.conservative',
                        'value' => 'conservative',
                    ],
                ],
            ], [
                'name' => 'prefetch_enabled',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.enabled',
                'type' => 'boolean',
                'default' => 0,
            ], [
                'name' => 'prefetch_ignore_urls',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.ignore-urls',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.ignore-urls-info',
                'type' => 'textarea',
                'default' => '/customer/account/*|/checkout/*',
                'depends' => 'prefetch_enabled:1',
            ], [
                'name' => 'prefetch_ignore_url_params',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.ignore-url-params',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.ignore-url-params-info',
                'type' => 'textarea',
                'depends' => 'prefetch_enabled:1',
            ], [
                'name' => 'prefetch_eagerness',
                'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.eagerness',
                'info' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.eagerness-info',
                'type' => 'select',
                'default' => 'moderate',
                'depends' => 'prefetch_enabled:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.eager',
                        'value' => 'eager',
                    ],
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.moderate',
                        'value' => 'moderate',
                    ],
                    [
                        'title' => 'admin::app.configuration.index.general.content.speculation-rules.prefetch.conservative',
                        'value' => 'conservative',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'general.content.custom_scripts',
        'name' => 'admin::app.configuration.index.general.content.custom-scripts.title',
        'info' => 'admin::app.configuration.index.general.content.custom-scripts.title-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'custom_css',
                'title' => 'admin::app.configuration.index.general.content.custom-scripts.custom-css',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'custom_javascript',
                'title' => 'admin::app.configuration.index.general.content.custom-scripts.custom-javascript',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'general.design',
        'name' => 'admin::app.configuration.index.general.design.title',
        'info' => 'admin::app.configuration.index.general.design.info',
        'icon' => 'settings/theme.svg',
        'sort' => 3,
    ], [
        'key' => 'general.design.admin_logo',
        'name' => 'admin::app.configuration.index.general.design.admin-logo.title',
        'info' => 'admin::app.configuration.index.general.design.admin-logo.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'logo_image',
                'title' => 'admin::app.configuration.index.general.design.admin-logo.logo-image',
                'type' => 'image',
                'channel_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp,svg',
            ], [
                'name' => 'favicon',
                'title' => 'admin::app.configuration.index.general.design.admin-logo.favicon',
                'type' => 'image',
                'channel_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp,svg,ico',
            ],
        ],
    ], [
        'key' => 'general.design.categories',
        'name' => 'admin::app.configuration.index.general.design.menu-category.title',
        'info' => 'admin::app.configuration.index.general.design.menu-category.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'category_view',
                'title' => 'admin::app.configuration.index.general.design.menu-category.title',
                'type' => 'select',
                'default' => 'default',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.design.menu-category.default',
                        'value' => 'default',
                    ], [
                        'title' => 'admin::app.configuration.index.general.design.menu-category.sidebar',
                        'value' => 'sidebar',
                    ],
                ],
            ], [
                'name' => 'preview',
                'title' => 'admin::app.configuration.index.general.design.menu-category.preview',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.category-menu',
            ],
        ],
    ], [
        'key' => 'general.exchange_rates',
        'name' => 'admin::app.configuration.index.general.exchange-rates.title',
        'info' => 'admin::app.configuration.index.general.exchange-rates.info',
        'icon' => 'settings/exchange-rate.svg',
        'sort' => 4,
    ], [
        'key' => 'general.exchange_rates.settings',
        'name' => 'admin::app.configuration.index.general.exchange-rates.settings.title',
        'info' => 'admin::app.configuration.index.general.exchange-rates.settings.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'default_service',
                'title' => 'admin::app.configuration.index.general.exchange-rates.settings.default-service',
                'type' => 'select',
                'default' => 'exchange_rates',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.exchange-rates.settings.exchange-rates-api',
                        'value' => 'exchange_rates',
                    ], [
                        'title' => 'admin::app.configuration.index.general.exchange-rates.settings.fixer-api',
                        'value' => 'fixer',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'general.exchange_rates.exchange_rates_api',
        'name' => 'admin::app.configuration.index.general.exchange-rates.exchange-rates-api-section.title',
        'info' => 'admin::app.configuration.index.general.exchange-rates.exchange-rates-api-section.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.general.exchange-rates.exchange-rates-api-section.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'general.exchange_rates.fixer',
        'name' => 'admin::app.configuration.index.general.exchange-rates.fixer.title',
        'info' => 'admin::app.configuration.index.general.exchange-rates.fixer.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.general.exchange-rates.fixer.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'general.exchange_rates.schedule',
        'name' => 'admin::app.configuration.index.general.exchange-rates.schedule.title',
        'info' => 'admin::app.configuration.index.general.exchange-rates.schedule.title-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.enabled',
                'type' => 'boolean',
                'default' => 0,
            ], [
                'name' => 'frequency',
                'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.frequency',
                'type' => 'select',
                'default' => 'daily',
                'depends' => 'enabled:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.daily',
                        'value' => 'daily',
                    ], [
                        'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.weekly',
                        'value' => 'weekly',
                    ], [
                        'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.monthly',
                        'value' => 'monthly',
                    ],
                ],
            ], [
                'name' => 'time',
                'title' => 'admin::app.configuration.index.general.exchange-rates.schedule.time',
                'type' => 'text',
                'default' => '00:00',
                'depends' => 'enabled:1',
                'validation' => 'date_format:H:i',
            ],
        ],
    ], [
        'key' => 'general.sitemap',
        'name' => 'admin::app.configuration.index.general.sitemap.title',
        'info' => 'admin::app.configuration.index.general.sitemap.info',
        'icon' => 'settings/sitemap.svg',
        'sort' => 5,
    ], [
        'key' => 'general.sitemap.settings',
        'name' => 'admin::app.configuration.index.general.sitemap.settings.title',
        'info' => 'admin::app.configuration.index.general.sitemap.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.sitemap.settings.enabled',
                'type' => 'boolean',
                'default' => 1,
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'general.sitemap.file_limits',
        'name' => 'admin::app.configuration.index.general.sitemap.file-limits.title',
        'info' => 'admin::app.configuration.index.general.sitemap.file-limits.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'max_url_per_file',
                'title' => 'admin::app.configuration.index.general.sitemap.file-limits.max-url-per-file',
                'type' => 'text',
                'default' => 50000,
                'validation' => 'integer|min:1',
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'general.gdpr',
        'name' => 'admin::app.configuration.index.general.gdpr.title',
        'info' => 'admin::app.configuration.index.general.gdpr.info',
        'icon' => 'settings/gdpr.svg',
        'sort' => 6,
    ], [
        'key' => 'general.gdpr.settings',
        'name' => 'admin::app.configuration.index.general.gdpr.settings.title',
        'info' => 'admin::app.configuration.index.general.gdpr.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.gdpr.settings.enabled',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'general.gdpr.agreement',
        'name' => 'admin::app.configuration.index.general.gdpr.agreement.title',
        'info' => 'admin::app.configuration.index.general.gdpr.agreement.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.gdpr.agreement.enable',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'agreement_label',
                'title' => 'admin::app.configuration.index.general.gdpr.agreement.checkbox-label',
                'type' => 'text',
                'default' => 'I agree with the terms and conditions.',
                'validation' => 'max:255',
                'depends' => 'enabled:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'agreement_content',
                'title' => 'admin::app.configuration.index.general.gdpr.agreement.content',
                'type' => 'editor',
                'depends' => 'enabled:1',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'general.gdpr.cookie',
        'name' => 'admin::app.configuration.index.general.gdpr.cookie.title',
        'info' => 'admin::app.configuration.index.general.gdpr.cookie.info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie.enable',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'position',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie.position',
                'type' => 'select',
                'default' => 'bottom-left',
                'depends' => 'enabled:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.general.gdpr.cookie.bottom-left',
                        'value' => 'bottom-left',
                    ], [
                        'title' => 'admin::app.configuration.index.general.gdpr.cookie.bottom-right',
                        'value' => 'bottom-right',
                    ], [
                        'title' => 'admin::app.configuration.index.general.gdpr.cookie.top-left',
                        'value' => 'top-left',
                    ], [
                        'title' => 'admin::app.configuration.index.general.gdpr.cookie.top-right',
                        'value' => 'top-right',
                    ], [
                        'title' => 'admin::app.configuration.index.general.gdpr.cookie.center',
                        'value' => 'center',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'static_block_identifier',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie.identifier',
                'type' => 'text',
                'default' => 'Cookie Block',
                'validation' => 'max:255',
                'depends' => 'enabled:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie.description',
                'type' => 'textarea',
                'default' => 'This website uses cookies to ensure you get the best experience on our website.',
                'validation' => 'max:500',
                'depends' => 'enabled:1',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'general.gdpr.cookie_consent',
        'name' => 'admin::app.configuration.index.general.gdpr.cookie-consent.title',
        'info' => 'admin::app.configuration.index.general.gdpr.cookie-consent.info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'strictly_necessary',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie-consent.strictly-necessary',
                'type' => 'editor',
                'default' => 'I agree with the terms and conditions.',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'basic_interaction',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie-consent.basic-interaction',
                'type' => 'editor',
                'default' => 'These trackers enable basic interactions and functionalities that allow you to access selected features of our service and facilitate your communication with us.',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'experience_enhancement',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie-consent.experience-enhancement',
                'type' => 'editor',
                'default' => 'These trackers help us to provide a personalized user experience by improving the quality of your preference management options, and by enabling the interaction with external networks and platforms.',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'measurements',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie-consent.measurement',
                'type' => 'editor',
                'default' => 'These trackers help us to measure traffic and analyze your behavior with the goal of improving our service.',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'targeting_advertising',
                'title' => 'admin::app.configuration.index.general.gdpr.cookie-consent.targeting-advertising',
                'type' => 'editor',
                'default' => 'These trackers help us to deliver personalized marketing content to you based on your behavior and to operate, serve and track ads.',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ],

    /**
     * Magic AI.
     */
    [
        'key' => 'magic_ai',
        'name' => 'admin::app.configuration.index.magic-ai.title',
        'info' => 'admin::app.configuration.index.magic-ai.info',
        'sort' => 2,
    ], [
        'key' => 'magic_ai.general',
        'name' => 'admin::app.configuration.index.magic-ai.general.title',
        'info' => 'admin::app.configuration.index.magic-ai.general.info',
        'icon' => 'settings/magic-ai.svg',
        'sort' => 1,
    ], [
        'key' => 'magic_ai.general.settings',
        'name' => 'admin::app.configuration.index.magic-ai.general.settings.title',
        'info' => 'admin::app.configuration.index.magic-ai.general.settings.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.general.settings.enabled',
                'type' => 'boolean',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers',
        'name' => 'admin::app.configuration.index.magic-ai.providers.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.info',
        'icon' => 'settings/magic-ai-providers.svg',
        'sort' => 2,
    ], [
        'key' => 'magic_ai.providers.anthropic',
        'name' => 'admin::app.configuration.index.magic-ai.providers.anthropic.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.anthropic.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.deepseek',
        'name' => 'admin::app.configuration.index.magic-ai.providers.deepseek.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.deepseek.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.gemini',
        'name' => 'admin::app.configuration.index.magic-ai.providers.gemini.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.gemini.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.groq',
        'name' => 'admin::app.configuration.index.magic-ai.providers.groq.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.groq.title-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.mistral',
        'name' => 'admin::app.configuration.index.magic-ai.providers.mistral.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.mistral.title-info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.ollama',
        'name' => 'admin::app.configuration.index.magic-ai.providers.ollama.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.ollama.title-info',
        'sort' => 6,
        'fields' => [
            [
                'name' => 'url',
                'title' => 'admin::app.configuration.index.magic-ai.providers.ollama.url',
                'type' => 'text',
                'default' => 'http://localhost:11434',
            ], [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.openai',
        'name' => 'admin::app.configuration.index.magic-ai.providers.openai.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.openai.title-info',
        'sort' => 7,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.providers.xai',
        'name' => 'admin::app.configuration.index.magic-ai.providers.xai.title',
        'info' => 'admin::app.configuration.index.magic-ai.providers.xai.title-info',
        'sort' => 8,
        'fields' => [
            [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.magic-ai.providers.api-key',
                'type' => 'password',
            ],
        ],
    ], [
        'key' => 'magic_ai.admin_features',
        'name' => 'admin::app.configuration.index.magic-ai.admin-features.title',
        'info' => 'admin::app.configuration.index.magic-ai.admin-features.info',
        'icon' => 'settings/magic-ai-admin-features.svg',
        'sort' => 3,
    ], [
        'key' => 'magic_ai.admin_features.text_generation',
        'name' => 'admin::app.configuration.index.magic-ai.admin-features.text-generation.title',
        'info' => 'admin::app.configuration.index.magic-ai.admin-features.text-generation.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.admin-features.text-generation.enabled',
                'type' => 'boolean',
            ], [
                'name' => 'providers',
                'title' => 'admin::app.configuration.index.magic-ai.admin-features.text-generation.providers',
                'type' => 'multiselect',
                'options' => AiProvider::textProviderOptions(),
            ],
        ],
    ], [
        'key' => 'magic_ai.admin_features.image_generation',
        'name' => 'admin::app.configuration.index.magic-ai.admin-features.image-generation.title',
        'info' => 'admin::app.configuration.index.magic-ai.admin-features.image-generation.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.admin-features.image-generation.enabled',
                'type' => 'boolean',
            ], [
                'name' => 'providers',
                'title' => 'admin::app.configuration.index.magic-ai.admin-features.image-generation.providers',
                'type' => 'multiselect',
                'options' => AiProvider::imageProviderOptions(),
            ],
        ],
    ], [
        'key' => 'magic_ai.storefront_features',
        'name' => 'admin::app.configuration.index.magic-ai.storefront-features.title',
        'info' => 'admin::app.configuration.index.magic-ai.storefront-features.info',
        'icon' => 'settings/magic-ai-storefront-features.svg',
        'sort' => 4,
    ], [
        'key' => 'magic_ai.storefront_features.image_search',
        'name' => 'admin::app.configuration.index.magic-ai.storefront-features.image-search.title',
        'info' => 'admin::app.configuration.index.magic-ai.storefront-features.image-search.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.image-search.enabled',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'model',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.image-search.model',
                'type' => 'select',
                'channel_based' => true,
                'options' => AiProvider::textModelOptions(),
            ],
        ],
    ], [
        'key' => 'magic_ai.storefront_features.review_translation',
        'name' => 'admin::app.configuration.index.magic-ai.storefront-features.review-translation.title',
        'info' => 'admin::app.configuration.index.magic-ai.storefront-features.review-translation.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.review-translation.enabled',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'model',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.review-translation.model',
                'type' => 'select',
                'channel_based' => true,
                'options' => AiProvider::textModelOptions(),
            ],
        ],
    ], [
        'key' => 'magic_ai.storefront_features.checkout_message',
        'name' => 'admin::app.configuration.index.magic-ai.storefront-features.checkout-message.title',
        'info' => 'admin::app.configuration.index.magic-ai.storefront-features.checkout-message.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.checkout-message.enabled',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'model',
                'title' => 'admin::app.configuration.index.magic-ai.storefront-features.checkout-message.model',
                'type' => 'select',
                'channel_based' => true,
                'options' => AiProvider::textModelOptions(),
            ],
        ],
    ],

    /**
     * Sales.
     */
    [
        'key' => 'sales',
        'name' => 'admin::app.configuration.index.sales.title',
        'info' => 'admin::app.configuration.index.sales.info',
        'sort' => 3,
    ], [
        'key' => 'sales.shipping',
        'name' => 'admin::app.configuration.index.sales.shipping-setting.title',
        'info' => 'admin::app.configuration.index.sales.shipping-setting.info',
        'icon' => 'settings/shipping.svg',
        'sort' => 1,
    ], [
        'key' => 'sales.shipping.origin',
        'name' => 'admin::app.configuration.index.sales.shipping-setting.origin.title',
        'info' => 'admin::app.configuration.index.sales.shipping-setting.origin.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'country',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.country',
                'type' => 'country',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'state',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.state',
                'type' => 'state',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'city',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.city',
                'type' => 'text',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'address',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.street-address',
                'type' => 'text',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'zipcode',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.zip',
                'type' => 'text',
                'validation' => 'required|postcode',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'store_name',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.store-name',
                'type' => 'text',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'vat_number',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.vat-number',
                'type' => 'text',
                'channel_based' => true,
            ], [
                'name' => 'contact',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.contact-number',
                'type' => 'text',
                'validation' => 'phone',
                'channel_based' => true,
            ], [
                'name' => 'bank_details',
                'title' => 'admin::app.configuration.index.sales.shipping-setting.origin.bank-details',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.carriers',
        'name' => 'admin::app.configuration.index.sales.shipping-methods.title',
        'info' => 'admin::app.configuration.index.sales.shipping-methods.info',
        'icon' => 'settings/shipping-method.svg',
        'sort' => 2,
    ], [
        'key' => 'sales.carriers.free',
        'name' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.page-title',
        'info' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.description',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'minimum_order_amount',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.minimum-order-amount',
                'info' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.minimum-order-amount-info',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'nullable|numeric|min:0',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.free-shipping.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.carriers.flatrate',
        'name' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.page-title',
        'info' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.description',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'default_rate',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.rate',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|numeric',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'type',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.type.title',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.type.per-unit',
                        'value' => 'per_unit',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.type.per-order',
                        'value' => 'per_order',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.shipping-methods.flat-rate-shipping.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods',
        'name' => 'admin::app.configuration.index.sales.payment-methods.page-title',
        'info' => 'admin::app.configuration.index.sales.payment-methods.info',
        'icon' => 'settings/payment-method.svg',
        'sort' => 3,
    ], [
        'key' => 'sales.payment_methods.stripe',
        'name' => 'admin::app.configuration.index.sales.payment-methods.stripe',
        'info' => 'admin::app.configuration.index.sales.payment-methods.stripe-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.api-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.applicable-production',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'api_publishable_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.api-publishable-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.applicable-production',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'webhook_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.webhook-secret',
                'info' => 'admin::app.configuration.index.sales.payment-methods.webhook-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'api_test_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.api-test-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.applicable-sandbox',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'api_test_publishable_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.api-test-publishable-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.applicable-sandbox',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'webhook_test_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.webhook-test-secret',
                'info' => 'admin::app.configuration.index.sales.payment-methods.webhook-test-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.razorpay',
        'name' => 'admin::app.configuration.index.sales.payment-methods.razorpay',
        'info' => 'admin::app.configuration.index.sales.payment-methods.razorpay-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'validation' => 'required',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'merchant_name',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-name',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'merchant_desc',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'client_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-id',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.sales.payment-methods.production-mode-info',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'client_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-secret',
                'type' => 'password',
                'info' => 'admin::app.configuration.index.sales.payment-methods.production-mode-info',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'webhook_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.webhook-secret',
                'info' => 'admin::app.configuration.index.sales.payment-methods.razorpay-webhook-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'test_client_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.test-client-id',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.sales.payment-methods.test-mode-info',
                'validation' => 'max:200',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'test_client_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.test-client-secret',
                'type' => 'password',
                'info' => 'admin::app.configuration.index.sales.payment-methods.test-mode-info',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'webhook_test_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.webhook-test-secret',
                'info' => 'admin::app.configuration.index.sales.payment-methods.razorpay-webhook-test-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'validation' => 'max:200',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.payu',
        'name' => 'admin::app.configuration.index.sales.payment-methods.payu',
        'info' => 'admin::app.configuration.index.sales.payment-methods.payu-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'merchant_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payu-merchant-key-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'merchant_salt',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-salt',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payu-merchant-salt-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.phonepe',
        'name' => 'admin::app.configuration.index.sales.payment-methods.phonepe',
        'info' => 'admin::app.configuration.index.sales.payment-methods.phonepe-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'client_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-id',
                'type' => 'password',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'info' => 'admin::app.configuration.index.sales.payment-methods.phonepe-client-id-info',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'client_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-secret',
                'type' => 'password',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'info' => 'admin::app.configuration.index.sales.payment-methods.phonepe-client-secret-info',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'merchant_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-id',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'info' => 'admin::app.configuration.index.sales.payment-methods.phonepe-merchant-info',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.paypal_smart_button',
        'name' => 'admin::app.configuration.index.sales.payment-methods.paypal-smart-button',
        'info' => 'admin::app.configuration.index.sales.payment-methods.paypal-smart-button-info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'client_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-id',
                'info' => 'admin::app.configuration.index.sales.payment-methods.client-id-info',
                'type' => 'text',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'client_secret',
                'title' => 'admin::app.configuration.index.sales.payment-methods.client-secret',
                'info' => 'admin::app.configuration.index.sales.payment-methods.client-secret-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'accepted_currencies',
                'title' => 'admin::app.configuration.index.sales.payment-methods.accepted-currencies',
                'info' => 'admin::app.configuration.index.sales.payment-methods.accepted-currencies-info',
                'type' => 'text',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.paypal_standard',
        'name' => 'admin::app.configuration.index.sales.payment-methods.paypal-standard',
        'info' => 'admin::app.configuration.index.sales.payment-methods.paypal-standard-info',
        'sort' => 6,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'business_account',
                'title' => 'admin::app.configuration.index.sales.payment-methods.business-account',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => false,
            ],  [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.payglocal',
        'name' => 'admin::app.configuration.index.sales.payment-methods.payglocal',
        'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-info',
        'sort' => 7,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'type' => 'image',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'merchant_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-id',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-merchant-id-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'public_key_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.public-key-id',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-public-key-id-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'private_key_id',
                'title' => 'admin::app.configuration.index.sales.payment-methods.private-key-id',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-private-key-id-info',
                'type' => 'password',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'payglocal_public_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.payglocal-public-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-public-key-info',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'merchant_private_key',
                'title' => 'admin::app.configuration.index.sales.payment-methods.merchant-private-key',
                'info' => 'admin::app.configuration.index.sales.payment-methods.merchant-private-key-info',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'accepted_currencies',
                'title' => 'admin::app.configuration.index.sales.payment-methods.accepted-currencies',
                'info' => 'admin::app.configuration.index.sales.payment-methods.accepted-currencies-info',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:sales.payment_methods.payglocal.active,1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sandbox',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sandbox',
                'info' => 'admin::app.configuration.index.sales.payment-methods.payglocal-sandbox-info',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.cashondelivery',
        'name' => 'admin::app.configuration.index.sales.payment-methods.cash-on-delivery',
        'info' => 'admin::app.configuration.index.sales.payment-methods.cash-on-delivery-info',
        'sort' => 8,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'instructions',
                'title' => 'admin::app.configuration.index.sales.payment-methods.instructions',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'generate_invoice',
                'title' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'invoice_status',
                'title' => 'admin::app.configuration.index.sales.payment-methods.set-invoice-status',
                'depends' => 'active:1',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending',
                        'value' => 'pending',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.paid',
                        'value' => 'paid',
                    ],
                ],
                'info' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice-applicable',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'order_status',
                'title' => 'admin::app.configuration.index.sales.payment-methods.set-order-status',
                'type' => 'select',
                'depends' => 'active:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending',
                        'value' => Order::STATUS_PENDING,
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending-payment',
                        'value' => Order::STATUS_PENDING_PAYMENT,
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.processing',
                        'value' => Order::STATUS_PROCESSING,
                    ],
                ],
                'info' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice-applicable',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.payment_methods.moneytransfer',
        'name' => 'admin::app.configuration.index.sales.payment-methods.money-transfer',
        'info' => 'admin::app.configuration.index.sales.payment-methods.money-transfer-info',
        'sort' => 9,
        'fields' => [
            [
                'name' => 'active',
                'title' => 'admin::app.configuration.index.sales.payment-methods.status',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'title',
                'title' => 'admin::app.configuration.index.sales.payment-methods.title',
                'type' => 'text',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.payment-methods.description',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'image',
                'title' => 'admin::app.configuration.index.sales.payment-methods.logo',
                'type' => 'image',
                'info' => 'admin::app.configuration.index.sales.payment-methods.logo-information',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp',
            ], [
                'name' => 'generate_invoice',
                'title' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice',
                'type' => 'boolean',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'invoice_status',
                'depends' => 'active:1',
                'title' => 'admin::app.configuration.index.sales.payment-methods.set-invoice-status',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending',
                        'value' => 'pending',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.paid',
                        'value' => 'paid',
                    ],
                ],
                'info' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice-applicable',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'order_status',
                'title' => 'admin::app.configuration.index.sales.payment-methods.set-order-status',
                'type' => 'select',
                'depends' => 'active:1',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending',
                        'value' => 'pending',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.pending-payment',
                        'value' => 'pending_payment',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.payment-methods.processing',
                        'value' => 'processing',
                    ],
                ],
                'info' => 'admin::app.configuration.index.sales.payment-methods.generate-invoice-applicable',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'mailing_address',
                'title' => 'admin::app.configuration.index.sales.payment-methods.mailing-address',
                'type' => 'textarea',
                'depends' => 'active:1',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'sort',
                'title' => 'admin::app.configuration.index.sales.payment-methods.sort-order',
                'type' => 'number',
                'depends' => 'active:1',
                'validation' => 'required_if:active,1|integer|min:1',
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.checkout',
        'name' => 'admin::app.configuration.index.sales.checkout.title',
        'info' => 'admin::app.configuration.index.sales.checkout.info',
        'icon' => 'settings/checkout.svg',
        'sort' => 4,
    ], [
        'key' => 'sales.checkout.shopping_cart',
        'name' => 'admin::app.configuration.index.sales.checkout.shopping-cart.title',
        'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'cart_page',
                'title' => 'admin::app.configuration.index.sales.checkout.shopping-cart.cart-page',
                'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.cart-page-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'allow_guest_checkout',
                'title' => 'admin::app.configuration.index.sales.checkout.shopping-cart.guest-checkout',
                'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.guest-checkout-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'cross_sell',
                'title' => 'admin::app.configuration.index.sales.checkout.shopping-cart.cross-sell',
                'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.cross-sell-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'estimate_shipping',
                'title' => 'admin::app.configuration.index.sales.checkout.shopping-cart.estimate-shipping',
                'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.estimate-shipping-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'order_note',
                'title' => 'admin::app.configuration.index.sales.checkout.shopping-cart.order-note',
                'info' => 'admin::app.configuration.index.sales.checkout.shopping-cart.order-note-info',
                'type' => 'boolean',
                'default' => 0,
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.checkout.mini_cart',
        'name' => 'admin::app.configuration.index.sales.checkout.mini-cart.title',
        'info' => 'admin::app.configuration.index.sales.checkout.mini-cart.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'display_mini_cart',
                'title' => 'admin::app.configuration.index.sales.checkout.mini-cart.display-mini-cart',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'summary',
                'title' => 'admin::app.configuration.index.sales.checkout.mini-cart.summary',
                'type' => 'select',
                'default' => 'display_number_of_items_in_cart',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.checkout.mini-cart.display-item-quantities',
                        'value' => 'display_item_quantity',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.checkout.mini-cart.display-number-in-cart',
                        'value' => 'display_number_of_items_in_cart',
                    ],
                ],
            ], [
                'name' => 'offer_info',
                'title' => 'admin::app.configuration.index.sales.checkout.mini-cart.mini-cart-offer-info',
                'type' => 'text',
                'default' => 'Get Up To 30% OFF on your 1st order',
                'validation' => 'max:200',
            ],
        ],
    ], [
        'key' => 'sales.order_settings',
        'name' => 'admin::app.configuration.index.sales.order-settings.title',
        'info' => 'admin::app.configuration.index.sales.order-settings.info',
        'icon' => 'settings/order.svg',
        'sort' => 5,
    ], [
        'key' => 'sales.order_settings.order_number',
        'name' => 'admin::app.configuration.index.sales.order-settings.order-number.title',
        'info' => 'admin::app.configuration.index.sales.order-settings.order-number.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'order_number_prefix',
                'title' => 'admin::app.configuration.index.sales.order-settings.order-number.prefix',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
            ], [
                'name' => 'order_number_length',
                'title' => 'admin::app.configuration.index.sales.order-settings.order-number.length',
                'type' => 'text',
                'validation' => 'between:1,10|integer',
                'channel_based' => true,
            ], [
                'name' => 'order_number_suffix',
                'title' => 'admin::app.configuration.index.sales.order-settings.order-number.suffix',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
            ], [
                'name' => 'order_number_generator',
                'title' => 'admin::app.configuration.index.sales.order-settings.order-number.generator',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.order_settings.minimum_order',
        'name' => 'admin::app.configuration.index.sales.order-settings.minimum-order.title',
        'info' => 'admin::app.configuration.index.sales.order-settings.minimum-order.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'enable',
                'title' => 'admin::app.configuration.index.sales.order-settings.minimum-order.enable',
                'type' => 'boolean',
            ], [
                'name' => 'minimum_order_amount',
                'title' => 'admin::app.configuration.index.sales.order-settings.minimum-order.minimum-order-amount',
                'type' => 'number',
                'validation' => 'required_if:enable,1|numeric',
                'depends' => 'enable:1',
                'channel_based' => true,
            ], [
                'name' => 'include_discount_amount',
                'title' => 'admin::app.configuration.index.sales.order-settings.minimum-order.include-discount-amount',
                'type' => 'boolean',
                'depends' => 'enable:1',
            ], [
                'name' => 'include_tax_to_amount',
                'title' => 'admin::app.configuration.index.sales.order-settings.minimum-order.include-tax-amount',
                'type' => 'boolean',
                'depends' => 'enable:1',
            ], [
                'name' => 'description',
                'title' => 'admin::app.configuration.index.sales.order-settings.minimum-order.description',
                'type' => 'textarea',
                'depends' => 'enable:1',
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.order_settings.reorder',
        'name' => 'admin::app.configuration.index.sales.order-settings.reorder.title',
        'info' => 'admin::app.configuration.index.sales.order-settings.reorder.info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'admin',
                'title' => 'admin::app.configuration.index.sales.order-settings.reorder.admin-reorder',
                'info' => 'admin::app.configuration.index.sales.order-settings.reorder.admin-reorder-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'shop',
                'title' => 'admin::app.configuration.index.sales.order-settings.reorder.shop-reorder',
                'info' => 'admin::app.configuration.index.sales.order-settings.reorder.shop-reorder-info',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'sales.order_settings.order_creation',
        'name' => 'admin::app.configuration.index.sales.order-settings.order-creation.title',
        'info' => 'admin::app.configuration.index.sales.order-settings.order-creation.info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'max_retry_attempts',
                'title' => 'admin::app.configuration.index.sales.order-settings.order-creation.max-retry-attempts',
                'type' => 'number',
                'validation' => 'required|integer|min:1',
                'default' => 3,
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.invoice_settings',
        'name' => 'admin::app.configuration.index.sales.invoice-settings.title',
        'info' => 'admin::app.configuration.index.sales.invoice-settings.info',
        'icon' => 'settings/invoice.svg',
        'sort' => 6,
    ], [
        'key' => 'sales.invoice_settings.invoice_number',
        'name' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.title',
        'info' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'invoice_number_prefix',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.prefix',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'invoice_number_length',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.length',
                'type' => 'text',
                'validation' => 'numeric|min:0|max:10',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'invoice_number_suffix',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.suffix',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'invoice_number_generator_class',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-number.generator',
                'type' => 'text',
                'validation' => false,
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.invoice_settings.payment_terms',
        'name' => 'admin::app.configuration.index.sales.invoice-settings.payment-terms.title',
        'info' => 'admin::app.configuration.index.sales.invoice-settings.payment-terms.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'due_duration',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.payment-terms.due-duration',
                'type' => 'text',
                'validation' => 'numeric',
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.invoice_settings.pdf_print_outs',
        'name' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.title',
        'info' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'invoice_id',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.invoice-id-title',
                'info' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.invoice-id-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'order_id',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.order-id-title',
                'info' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.order-id-info',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'logo',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.logo',
                'info' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.logo-info',
                'type' => 'image',
                'validation' => 'mimes:bmp,jpeg,jpg,png,webp|max:2048',
                'channel_based' => true,
            ], [
                'name' => 'footer_text',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.footer-text',
                'info' => 'admin::app.configuration.index.sales.invoice-settings.pdf-print-outs.footer-text-info',
                'type' => 'textarea',
                'channel_based' => true,
                'locale_based' => true,
            ],
        ],
    ], [
        'key' => 'sales.invoice_settings.invoice_reminders',
        'name' => 'admin::app.configuration.index.sales.invoice-settings.invoice-reminders.title',
        'info' => 'admin::app.configuration.index.sales.invoice-settings.invoice-reminders.info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'reminders_limit',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-reminders.maximum-limit-of-reminders',
                'type' => 'text',
                'validation' => 'numeric',
                'channel_based' => true,
            ], [
                'name' => 'interval_between_reminders',
                'title' => 'admin::app.configuration.index.sales.invoice-settings.invoice-reminders.interval-between-reminders',
                'type' => 'select',
                'options' => [
                    [
                        'title' => '1 day',
                        'value' => 'P1D',
                    ], [
                        'title' => '2 days',
                        'value' => 'P2D',
                    ], [
                        'title' => '3 days',
                        'value' => 'P3D',
                    ], [
                        'title' => '4 days',
                        'value' => 'P4D',
                    ], [
                        'title' => '5 days',
                        'value' => 'P4D',
                    ], [
                        'title' => '6 days',
                        'value' => 'P4D',
                    ], [
                        'title' => '7 days',
                        'value' => 'P4D',
                    ], [
                        'title' => '2 weeks',
                        'value' => 'P2W',
                    ], [
                        'title' => '3 weeks',
                        'value' => 'P3W',
                    ], [
                        'title' => '4 weeks',
                        'value' => 'P4W',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'sales.taxes',
        'name' => 'admin::app.configuration.index.sales.taxes.title',
        'info' => 'admin::app.configuration.index.sales.taxes.title-info',
        'icon' => 'settings/tax.svg',
        'sort' => 7,
    ], [
        'key' => 'sales.taxes.categories',
        'name' => 'admin::app.configuration.index.sales.taxes.categories.title',
        'info' => 'admin::app.configuration.index.sales.taxes.categories.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'shipping',
                'title' => 'admin::app.configuration.index.sales.taxes.categories.shipping',
                'type' => 'select',
                'default' => 0,
                'options' => TaxCategoryRepository::class.'@getConfigOptions',
            ], [
                'name' => 'product',
                'title' => 'admin::app.configuration.index.sales.taxes.categories.product',
                'type' => 'select',
                'default' => 0,
                'options' => TaxCategoryRepository::class.'@getConfigOptions',
            ],
        ],
    ], [
        'key' => 'sales.taxes.calculation',
        'name' => 'admin::app.configuration.index.sales.taxes.calculation.title',
        'info' => 'admin::app.configuration.index.sales.taxes.calculation.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'based_on',
                'title' => 'admin::app.configuration.index.sales.taxes.calculation.based-on',
                'type' => 'select',
                'default' => 'shipping_address',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.shipping-address',
                        'value' => 'shipping_address',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.billing-address',
                        'value' => 'billing_address',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.shipping-origin',
                        'value' => 'shipping_origin',
                    ],
                ],
            ], [
                'name' => 'product_prices',
                'title' => 'admin::app.configuration.index.sales.taxes.calculation.product-prices',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.including-tax',
                        'value' => 'including_tax',
                    ],
                ],
            ], [
                'name' => 'shipping_prices',
                'title' => 'admin::app.configuration.index.sales.taxes.calculation.shipping-prices',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.including-tax',
                        'value' => 'including_tax',
                    ],
                ],
            ], [
                'name' => 'apply_tax_on',
                'title' => 'admin::app.configuration.index.sales.taxes.calculation.apply-tax-on',
                'info' => 'admin::app.configuration.index.sales.taxes.calculation.apply-tax-on-info',
                'type' => 'select',
                'default' => 'after_discount',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.before-discount',
                        'value' => 'before_discount',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.calculation.after-discount',
                        'value' => 'after_discount',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'sales.taxes.default_destination_calculation',
        'name' => 'admin::app.configuration.index.sales.taxes.default-destination-calculation.title',
        'info' => 'admin::app.configuration.index.sales.taxes.default-destination-calculation.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'country',
                'title' => 'admin::app.configuration.index.sales.taxes.default-destination-calculation.default-country',
                'type' => 'country',
                'default' => '',
            ], [
                'name' => 'state',
                'title' => 'admin::app.configuration.index.sales.taxes.default-destination-calculation.default-state',
                'type' => 'state',
                'default' => '',
            ], [
                'name' => 'post_code',
                'title' => 'admin::app.configuration.index.sales.taxes.default-destination-calculation.default-post-code',
                'type' => 'text',
                'default' => '',
            ],
        ],
    ], [
        'key' => 'sales.taxes.shopping_cart',
        'name' => 'admin::app.configuration.index.sales.taxes.shopping-cart.title',
        'info' => 'admin::app.configuration.index.sales.taxes.shopping-cart.title-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'display_prices',
                'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.display-prices',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.both',
                        'value' => 'both',
                    ],
                ],
            ], [
                'name' => 'display_subtotal',
                'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.display-subtotal',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.both',
                        'value' => 'both',
                    ],
                ],
            ], [
                'name' => 'display_shipping_amount',
                'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.display-shipping-amount',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.both',
                        'value' => 'both',
                    ],
                ],
            ], [
                'name' => 'show_tax_breakdown',
                'title' => 'admin::app.configuration.index.sales.taxes.shopping-cart.show-tax-breakdown',
                'info' => 'admin::app.configuration.index.sales.taxes.shopping-cart.show-tax-breakdown-info',
                'type' => 'boolean',
                'default' => 0,
            ],
        ],
    ], [
        'key' => 'sales.taxes.sales',
        'name' => 'admin::app.configuration.index.sales.taxes.sales.title',
        'info' => 'admin::app.configuration.index.sales.taxes.sales.title-info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'display_prices',
                'title' => 'admin::app.configuration.index.sales.taxes.sales.display-prices',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.both',
                        'value' => 'both',
                    ],
                ],
            ], [
                'name' => 'display_subtotal',
                'title' => 'admin::app.configuration.index.sales.taxes.sales.display-subtotal',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.both',
                        'value' => 'both',
                    ],
                ],
            ], [
                'name' => 'display_shipping_amount',
                'title' => 'admin::app.configuration.index.sales.taxes.sales.display-shipping-amount',
                'type' => 'select',
                'default' => 'excluding_tax',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.excluding-tax',
                        'value' => 'excluding_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.including-tax',
                        'value' => 'including_tax',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.taxes.sales.both',
                        'value' => 'both',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'sales.rma',
        'name' => 'admin::app.configuration.index.sales.rma.title',
        'info' => 'admin::app.configuration.index.sales.rma.info',
        'icon' => 'settings/store-information.svg',
        'sort' => 8,
    ], [
        'key' => 'sales.rma.setting',
        'name' => 'admin::app.configuration.index.sales.rma.setting.title',
        'info' => 'admin::app.configuration.index.sales.rma.setting.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'default_allow_days',
                'title' => 'admin::app.configuration.index.sales.rma.default-allow-days',
                'info' => 'admin::app.configuration.index.sales.rma.days-info',
                'type' => 'text',
                'validation' => 'required|numeric',
                'default' => '7',
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'return_policy',
                'title' => 'admin::app.configuration.index.sales.rma.return-policy',
                'info' => 'admin::app.configuration.index.sales.rma.return-policy-info',
                'type' => 'textarea',
                'validation' => 'required',
                'default' => '7 days return policy.',
                'channel_based' => true,
                'locale_based' => true,
            ], [
                'name' => 'allowed_file_extension',
                'title' => 'admin::app.configuration.index.sales.rma.allowed-file-extension',
                'info' => 'admin::app.configuration.index.sales.rma.file-extension-info',
                'validation' => 'required',
                'default' => 'image/jpeg,image/png,image/webp',
                'type' => 'multiselect',
                'options' => [
                    [
                        'title' => 'JPG / JPEG',
                        'value' => 'image/jpeg',
                    ], [
                        'title' => 'PNG',
                        'value' => 'image/png',
                    ], [
                        'title' => 'WEBP',
                        'value' => 'image/webp',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'allowed_new_rma_request_for_cancelled_request',
                'title' => 'admin::app.configuration.index.sales.rma.allowed-request-cancelled-request',
                'info' => 'admin::app.configuration.index.sales.rma.cancelled-request-info',
                'type' => 'select',
                'validation' => 'required',
                'default' => 'yes',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.rma.yes',
                        'value' => 'yes',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.rma.no',
                        'value' => 'no',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'allowed_new_rma_request_for_declined_request',
                'title' => 'admin::app.configuration.index.sales.rma.allowed-request-declined-request',
                'info' => 'admin::app.configuration.index.sales.rma.declined-request-info',
                'type' => 'select',
                'validation' => 'required',
                'default' => 'yes',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.sales.rma.yes',
                        'value' => 'yes',
                    ], [
                        'title' => 'admin::app.configuration.index.sales.rma.no',
                        'value' => 'no',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => false,
            ], [
                'name' => 'select_allowed_product_type',
                'title' => 'admin::app.configuration.index.sales.rma.allow-product-type-for-rma',
                'info' => 'admin::app.configuration.index.sales.rma.product-type-info',
                'type' => 'multiselect',
                'default' => 'simple,configurable,bundle,grouped',
                'options' => [
                    [
                        'title' => 'product::app.type.simple',
                        'value' => 'simple',
                    ], [
                        'title' => 'product::app.type.configurable',
                        'value' => 'configurable',
                    ], [
                        'title' => 'product::app.type.bundle',
                        'value' => 'bundle',
                    ], [
                        'title' => 'product::app.type.grouped',
                        'value' => 'grouped',
                    ],
                ],
                'channel_based' => true,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'sales.eu_withdrawal',
        'name' => 'admin::app.eu-withdrawal.config.title',
        'info' => 'admin::app.eu-withdrawal.config.info',
        'icon' => 'settings/eu-withdrawal.svg',
        'sort' => 9,
    ], [
        'key' => 'sales.eu_withdrawal.general',
        'name' => 'admin::app.eu-withdrawal.config.general.title',
        'info' => 'admin::app.eu-withdrawal.config.general.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.eu-withdrawal.config.general.enabled',
                'info' => 'admin::app.eu-withdrawal.config.general.enabled-info',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
                'default' => 0,
            ],
        ],
    ],

    /**
     * Catalog.
     */
    [
        'key' => 'catalog',
        'name' => 'admin::app.configuration.index.catalog.title',
        'info' => 'admin::app.configuration.index.catalog.info',
        'sort' => 4,
    ], [
        'key' => 'catalog.products',
        'name' => 'admin::app.configuration.index.catalog.products.title',
        'info' => 'admin::app.configuration.index.catalog.products.info',
        'icon' => 'settings/product.svg',
        'sort' => 1,
    ], [
        'key' => 'catalog.products.settings',
        'name' => 'admin::app.configuration.index.catalog.products.settings.title',
        'info' => 'admin::app.configuration.index.catalog.products.settings.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'compare_option',
                'title' => 'admin::app.configuration.index.catalog.products.settings.compare-options',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'image_search',
                'title' => 'admin::app.configuration.index.catalog.products.settings.image-search-option',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'catalog.products.storefront',
        'name' => 'admin::app.configuration.index.catalog.products.storefront.title',
        'info' => 'admin::app.configuration.index.catalog.products.storefront.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'mode',
                'title' => 'admin::app.configuration.index.catalog.products.storefront.default-list-mode',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.grid',
                        'value' => 'grid',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.list',
                        'value' => 'list',
                    ],
                ],
                'channel_based' => true,
            ], [
                'name' => 'products_per_page',
                'title' => 'admin::app.configuration.index.catalog.products.storefront.products-per-page',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.catalog.products.storefront.comma-separated',
                'validation' => 'comma_separated_integer',
                'channel_based' => true,
            ], [
                'name' => 'sort_by',
                'title' => 'admin::app.configuration.index.catalog.products.storefront.sort-by',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.from-a-z',
                        'value' => 'name-asc',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.from-z-a',
                        'value' => 'name-desc',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.latest-first',
                        'value' => 'created_at-desc',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.oldest-first',
                        'value' => 'created_at-asc',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.cheapest-first',
                        'value' => 'price-asc',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.storefront.expensive-first',
                        'value' => 'price-desc',
                    ],
                ],
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'catalog.products.category_view_page',
        'name' => 'admin::app.configuration.index.catalog.products.category-view-page.title',
        'info' => 'admin::app.configuration.index.catalog.products.category-view-page.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'description_position',
                'title' => 'admin::app.configuration.index.catalog.products.category-view-page.description-position',
                'type' => 'select',
                'default' => 'top',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.catalog.products.category-view-page.top',
                        'value' => 'top',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.category-view-page.bottom',
                        'value' => 'bottom',
                    ],
                ],
                'channel_based' => true,
            ], [
                'name' => 'collapsible_description',
                'title' => 'admin::app.configuration.index.catalog.products.category-view-page.collapsible-description',
                'info' => 'admin::app.configuration.index.catalog.products.category-view-page.collapsible-description-info',
                'type' => 'boolean',
                'default' => 0,
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'catalog.products.product_view_page',
        'name' => 'admin::app.configuration.index.catalog.products.product-view-page.title',
        'info' => 'admin::app.configuration.index.catalog.products.product-view-page.title-info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'no_of_related_products',
                'title' => 'admin::app.configuration.index.catalog.products.product-view-page.allow-no-of-related-products',
                'type' => 'number',
                'validation' => 'integer|min:0',
            ], [
                'name' => 'no_of_up_sells_products',
                'title' => 'admin::app.configuration.index.catalog.products.product-view-page.allow-no-of-up-sells-products',
                'type' => 'number',
                'validation' => 'integer|min:0',
            ], [
                'name' => 'buy_now_button_display',
                'title' => 'admin::app.configuration.index.catalog.products.product-view-page.buy-now-button-display',
                'type' => 'boolean',
            ],
        ],
    ], [
        'key' => 'catalog.products.review',
        'name' => 'admin::app.configuration.index.catalog.products.review.title',
        'info' => 'admin::app.configuration.index.catalog.products.review.title-info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'customer_review',
                'title' => 'admin::app.configuration.index.catalog.products.review.allow-customer-review',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'guest_review',
                'title' => 'admin::app.configuration.index.catalog.products.review.allow-guest-review',
                'type' => 'boolean',
            ], [
                'name' => 'censoring_reviewer_name',
                'title' => 'admin::app.configuration.index.catalog.products.review.censoring-reviewer-name',
                'type' => 'boolean',
                'default' => 1,
            ], [
                'name' => 'summary',
                'title' => 'admin::app.configuration.index.catalog.products.review.summary',
                'type' => 'select',
                'default' => 'review_counts',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.catalog.products.review.display-star-count',
                        'value' => 'star_counts',
                    ], [
                        'title' => 'admin::app.configuration.index.catalog.products.review.display-review-count',
                        'value' => 'review_counts',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'catalog.products.social_share',
        'name' => 'admin::app.configuration.index.catalog.products.social-share.title',
        'info' => 'admin::app.configuration.index.catalog.products.social-share.title-info',
        'sort' => 6,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-social-share',
                'type' => 'boolean',
            ], [
                'name' => 'facebook',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-facebook',
                'type' => 'boolean',
            ], [
                'name' => 'twitter',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-twitter',
                'type' => 'boolean',
            ], [
                'name' => 'pinterest',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-pinterest',
                'type' => 'boolean',
            ], [
                'name' => 'whatsapp',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-whatsapp',
                'type' => 'boolean',
                'info' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-whatsapp-info',
            ], [
                'name' => 'linkedin',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-linkedin',
                'type' => 'boolean',
            ], [
                'name' => 'email',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.enable-share-email',
                'type' => 'boolean',
            ], [
                'name' => 'share_message',
                'title' => 'admin::app.configuration.index.catalog.products.social-share.share-message',
                'type' => 'text',
            ],
        ],
    ], [
        'key' => 'catalog.products.cart_view_page',
        'name' => 'admin::app.configuration.index.catalog.products.cart-view-page.title',
        'info' => 'admin::app.configuration.index.catalog.products.cart-view-page.title-info',
        'sort' => 7,
        'fields' => [
            [
                'name' => 'no_of_cross_sells_products',
                'title' => 'admin::app.configuration.index.catalog.products.cart-view-page.allow-no-of-cross-sells-products',
                'type' => 'number',
                'validation' => 'integer|min:0',
            ],
        ],
    ], [
        'key' => 'catalog.products.attribute',
        'name' => 'admin::app.configuration.index.catalog.products.attribute.title',
        'info' => 'admin::app.configuration.index.catalog.products.attribute.title-info',
        'sort' => 8,
        'fields' => [
            [
                'name' => 'image_attribute_upload_size',
                'title' => 'admin::app.configuration.index.catalog.products.attribute.image-upload-size',
                'type' => 'text',
                'validation' => 'numeric',
            ], [
                'name' => 'file_attribute_upload_size',
                'title' => 'admin::app.configuration.index.catalog.products.attribute.file-upload-size',
                'type' => 'text',
                'validation' => 'numeric',
            ],
        ],
    ], [
        'key' => 'catalog.products.omnibus',
        'name' => 'admin::app.configuration.index.catalog.products.omnibus.title',
        'info' => 'admin::app.configuration.index.catalog.products.omnibus.title-info',
        'sort' => 9,
        'fields' => [
            [
                'name' => 'is_enabled',
                'title' => 'admin::app.configuration.index.catalog.products.omnibus.enable',
                'type' => 'boolean',
                'channel_based' => true,
                'locale_based' => false,
                'default' => (int) config('omnibus.enabled', false),
            ],
        ],
    ], [
        'key' => 'catalog.inventory',
        'name' => 'admin::app.configuration.index.catalog.inventory.title',
        'info' => 'admin::app.configuration.index.catalog.inventory.title-info',
        'icon' => 'settings/inventory.svg',
        'sort' => 2,
    ], [
        'key' => 'catalog.inventory.stock_options',
        'name' => 'admin::app.configuration.index.catalog.inventory.product-stock-options.title',
        'info' => 'admin::app.configuration.index.catalog.inventory.product-stock-options.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'back_orders',
                'title' => 'admin::app.configuration.index.catalog.inventory.product-stock-options.allow-back-orders',
                'type' => 'boolean',
                'default',
            ], [
                'name' => 'out_of_stock_threshold',
                'title' => 'admin::app.configuration.index.catalog.inventory.product-stock-options.out-of-stock-threshold',
                'type' => 'number',
                'validation' => 'nullable|integer|min:0',
                'default' => '0',
            ],
        ],
    ], [
        'key' => 'catalog.rich_snippets',
        'name' => 'admin::app.configuration.index.catalog.rich-snippets.title',
        'info' => 'admin::app.configuration.index.catalog.rich-snippets.info',
        'icon' => 'settings/settings.svg',
        'sort' => 3,
    ], [
        'key' => 'catalog.rich_snippets.products',
        'name' => 'admin::app.configuration.index.catalog.rich-snippets.products.title',
        'info' => 'admin::app.configuration.index.catalog.rich-snippets.products.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enable',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.enable',
                'type' => 'boolean',
            ], [
                'name' => 'show_sku',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-sku',
                'type' => 'boolean',
            ], [
                'name' => 'show_weight',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-weight',
                'type' => 'boolean',
            ], [
                'name' => 'show_categories',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-categories',
                'type' => 'boolean',
            ], [
                'name' => 'show_images',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-images',
                'type' => 'boolean',
            ], [
                'name' => 'show_reviews',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-reviews',
                'type' => 'boolean',
            ], [
                'name' => 'show_ratings',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-ratings',
                'type' => 'boolean',
            ], [
                'name' => 'show_offers',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.products.show-offers',
                'type' => 'boolean',
            ],
        ],
    ], [
        'key' => 'catalog.rich_snippets.categories',
        'name' => 'admin::app.configuration.index.catalog.rich-snippets.categories.title',
        'info' => 'admin::app.configuration.index.catalog.rich-snippets.categories.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'enable',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.categories.enable',
                'type' => 'boolean',
            ], [
                'name' => 'show_search_input_field',
                'title' => 'admin::app.configuration.index.catalog.rich-snippets.categories.show-search-input-field',
                'type' => 'boolean',
            ],
        ],
    ],

    /**
     * Customer.
     */
    [
        'key' => 'customer',
        'name' => 'admin::app.configuration.index.customer.title',
        'info' => 'admin::app.configuration.index.customer.info',
        'sort' => 5,
    ], [
        'key' => 'customer.settings',
        'name' => 'admin::app.configuration.index.customer.settings.title',
        'info' => 'admin::app.configuration.index.customer.settings.settings-info',
        'icon' => 'settings/settings.svg',
        'sort' => 1,
    ], [
        'key' => 'customer.settings.create_new_account_options',
        'name' => 'admin::app.configuration.index.customer.settings.create-new-account-option.title',
        'info' => 'admin::app.configuration.index.customer.settings.create-new-account-option.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'default_group',
                'title' => 'admin::app.configuration.index.customer.settings.create-new-account-option.default-group.title',
                'info' => 'admin::app.configuration.index.customer.settings.create-new-account-option.default-group.title-info',
                'type' => 'select',
                'default' => 'general',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.customer.settings.create-new-account-option.default-group.general',
                        'value' => 'general',
                    ], [
                        'title' => 'admin::app.configuration.index.customer.settings.create-new-account-option.default-group.guest',
                        'value' => 'guest',
                    ], [
                        'title' => 'admin::app.configuration.index.customer.settings.create-new-account-option.default-group.wholesale',
                        'value' => 'wholesale',
                    ],
                ],
            ], [
                'name' => 'news_letter',
                'title' => 'admin::app.configuration.index.customer.settings.create-new-account-option.news-letter',
                'info' => 'admin::app.configuration.index.customer.settings.create-new-account-option.news-letter-info',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'customer.settings.email',
        'name' => 'admin::app.configuration.index.customer.settings.email.title',
        'info' => 'admin::app.configuration.index.customer.settings.email.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'verification',
                'title' => 'admin::app.configuration.index.customer.settings.email.email-verification',
                'type' => 'boolean',
            ],
        ],
    ], [
        'key' => 'customer.settings.login_options',
        'name' => 'admin::app.configuration.index.customer.settings.login-options.title',
        'info' => 'admin::app.configuration.index.customer.settings.login-options.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'redirected_to_page',
                'title' => 'admin::app.configuration.index.customer.settings.login-options.redirect-to-page',
                'type' => 'select',
                'default' => 'home',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.customer.settings.login-options.home',
                        'value' => 'home',
                    ], [
                        'title' => 'admin::app.configuration.index.customer.settings.login-options.account',
                        'value' => 'account',
                    ],
                ],
            ],
        ],
    ], [
        'key' => 'customer.settings.social_login',
        'name' => 'admin::app.configuration.index.customer.settings.social-login.title',
        'info' => 'admin::app.configuration.index.customer.settings.social-login.info',
        'sort' => 4,
        'fields' => [
            [
                'name' => 'enable_facebook',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.facebook.enable-facebook',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'facebook_client_id',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.facebook.client-id.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.facebook.client-id.title-info',
                'type' => 'text',
                'depends' => 'enable_facebook:1',
            ], [
                'name' => 'facebook_client_secret',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.facebook.client-secret.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.facebook.client-secret.title-info',
                'type' => 'text',
                'depends' => 'enable_facebook:1',
            ], [
                'name' => 'facebook_callback_url',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.facebook.redirect.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.facebook.redirect.title-info',
                'type' => 'text',
                'validation' => 'url',
                'depends' => 'enable_facebook:1',
                'default' => config('app.url').'/customer/social-login/facebook/callback',
                'placeholder' => config('app.url').'/customer/social-login/facebook/callback',
            ], [
                'name' => 'enable_twitter',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.twitter.enable-twitter',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'twitter_client_id',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.twitter.client-id.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.twitter.client-id.title-info',
                'type' => 'text',
                'depends' => 'enable_twitter:1',
            ], [
                'name' => 'twitter_client_secret',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.twitter.client-secret.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.twitter.client-secret.title-info',
                'type' => 'text',
                'depends' => 'enable_twitter:1',
            ], [
                'name' => 'twitter_callback_url',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.twitter.redirect.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.twitter.redirect.title-info',
                'type' => 'text',
                'validation' => 'url',
                'depends' => 'enable_twitter:1',
                'default' => config('app.url').'/customer/social-login/twitter/callback',
                'placeholder' => config('app.url').'/customer/social-login/twitter/callback',
            ], [
                'name' => 'enable_google',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.google.enable-google',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'google_client_id',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.google.client-id.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.google.client-id.title-info',
                'type' => 'text',
                'depends' => 'enable_google:1',
            ], [
                'name' => 'google_client_secret',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.google.client-secret.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.google.client-secret.title-info',
                'type' => 'text',
                'depends' => 'enable_google:1',
            ], [
                'name' => 'google_callback_url',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.google.redirect.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.google.redirect.title-info',
                'type' => 'text',
                'validation' => 'url',
                'depends' => 'enable_google:1',
                'default' => config('app.url').'/customer/social-login/google/callback',
                'placeholder' => config('app.url').'/customer/social-login/google/callback',
            ], [
                'name' => 'enable_linkedin',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.enable-linkedin',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'linkedin_client_id',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.client-id.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.client-id.title-info',
                'type' => 'text',
                'depends' => 'enable_linkedin:1',
            ], [
                'name' => 'linkedin_client_secret',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.client-secret.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.client-secret.title-info',
                'type' => 'text',
                'depends' => 'enable_linkedin:1',
            ], [
                'name' => 'linkedin_callback_url',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.redirect.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.linkedin.redirect.title-info',
                'type' => 'text',
                'validation' => 'url',
                'depends' => 'enable_linkedin:1',
                'placeholder' => config('app.url').'/customer/social-login/linkedin-openid/callback',
                'default' => config('app.url').'/customer/social-login/linkedin-openid/callback',
            ], [
                'name' => 'enable_github',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.github.enable-github',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'github_client_id',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.github.client-id.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.github.client-id.title-info',
                'type' => 'text',
                'depends' => 'enable_github:1',
            ], [
                'name' => 'github_client_secret',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.github.client-secret.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.github.client-secret.title-info',
                'type' => 'text',
                'depends' => 'enable_github:1',
            ], [
                'name' => 'github_callback_url',
                'title' => 'admin::app.configuration.index.customer.settings.social-login.github.redirect.title',
                'info' => 'admin::app.configuration.index.customer.settings.social-login.github.redirect.title-info',
                'type' => 'text',
                'validation' => 'url',
                'depends' => 'enable_github:1',
                'placeholder' => config('app.url').'/customer/social-login/github/callback',
                'default' => config('app.url').'/customer/social-login/github/callback',
            ],
        ],
    ], [
        'key' => 'customer.settings.wishlist',
        'name' => 'admin::app.configuration.index.customer.settings.wishlist.title',
        'info' => 'admin::app.configuration.index.customer.settings.wishlist.title-info',
        'sort' => 5,
        'fields' => [
            [
                'name' => 'wishlist_option',
                'title' => 'admin::app.configuration.index.customer.settings.wishlist.allow-option',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'customer.settings.newsletter',
        'name' => 'admin::app.configuration.index.customer.settings.newsletter.title',
        'info' => 'admin::app.configuration.index.customer.settings.newsletter.title-info',
        'sort' => 6,
        'fields' => [
            [
                'name' => 'subscription',
                'title' => 'admin::app.configuration.index.customer.settings.newsletter.subscription',
                'info' => 'admin::app.configuration.index.customer.settings.newsletter.subscription-info',
                'type' => 'boolean',
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'customer.address',
        'name' => 'admin::app.configuration.index.customer.address.title',
        'info' => 'admin::app.configuration.index.customer.address.info',
        'icon' => 'settings/address.svg',
        'sort' => 2,
    ], [
        'key' => 'customer.address.requirements',
        'name' => 'admin::app.configuration.index.customer.address.requirements.title',
        'info' => 'admin::app.configuration.index.customer.address.requirements.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'country',
                'title' => 'admin::app.configuration.index.customer.address.requirements.country',
                'type' => 'boolean',
                'channel_based' => true,
                'default' => 1,
            ], [
                'name' => 'state',
                'title' => 'admin::app.configuration.index.customer.address.requirements.state',
                'type' => 'boolean',
                'channel_based' => true,
                'default' => 1,
            ], [
                'name' => 'postcode',
                'title' => 'admin::app.configuration.index.customer.address.requirements.zip',
                'type' => 'boolean',
                'channel_based' => true,
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'customer.address.information',
        'name' => 'admin::app.configuration.index.customer.address.information.title',
        'info' => 'admin::app.configuration.index.customer.address.information.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'street_lines',
                'title' => 'admin::app.configuration.index.customer.address.information.street-lines',
                'type' => 'text',
                'validation' => 'between:1,4|integer',
                'channel_based' => true,
                'default' => 1,
            ],
        ],
    ], [
        'key' => 'customer.address.countries',
        'name' => 'admin::app.configuration.index.customer.address.countries.title',
        'info' => 'admin::app.configuration.index.customer.address.countries.title-info',
        'sort' => 3,
        'fields' => [
            [
                'name' => 'allowed',
                'title' => 'admin::app.configuration.index.customer.address.countries.allowed',
                'info' => 'admin::app.configuration.index.customer.address.countries.allowed-info',
                'type' => 'multiselect',
                'options' => CountryRepository::class.'@getConfigOptions',
                'channel_based' => true,
            ],
        ],
    ], [
        'key' => 'customer.captcha',
        'name' => 'admin::app.configuration.index.customer.captcha.title',
        'info' => 'admin::app.configuration.index.customer.captcha.info',
        'icon' => 'settings/captcha.svg',
        'sort' => 3,
    ], [
        'key' => 'customer.captcha.credentials',
        'name' => 'admin::app.configuration.index.customer.captcha.credentials.title',
        'info' => 'admin::app.configuration.index.customer.captcha.credentials.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'status',
                'title' => 'admin::app.configuration.index.customer.captcha.credentials.status',
                'type' => 'boolean',
                'channel_based' => true,
            ], [
                'name' => 'project_id',
                'title' => 'admin::app.configuration.index.customer.captcha.credentials.project-id',
                'info' => 'admin::app.configuration.index.customer.captcha.credentials.project-id-info',
                'type' => 'text',
                'validation' => 'required_if:status,1',
                'depends' => 'status:1',
                'channel_based' => true,
            ], [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.customer.captcha.credentials.api-key',
                'info' => 'admin::app.configuration.index.customer.captcha.credentials.api-key-info',
                'type' => 'text',
                'validation' => 'required_if:status,1',
                'depends' => 'status:1',
                'channel_based' => true,
            ], [
                'name' => 'site_key',
                'title' => 'admin::app.configuration.index.customer.captcha.credentials.site-key',
                'info' => 'admin::app.configuration.index.customer.captcha.credentials.site-key-info',
                'type' => 'text',
                'validation' => 'required_if:status,1',
                'depends' => 'status:1',
                'channel_based' => true,
            ], [
                'name' => 'score_threshold',
                'title' => 'admin::app.configuration.index.customer.captcha.credentials.score-threshold',
                'info' => 'admin::app.configuration.index.customer.captcha.credentials.score-threshold-info',
                'type' => 'text',
                'validation' => 'required_if:status,1|numeric|between:0,1',
                'default' => '0.5',
                'depends' => 'status:1',
                'channel_based' => true,
            ],
        ],
    ],

    /**
     * Emails.
     */
    [
        'key' => 'emails',
        'name' => 'admin::app.configuration.index.email.title',
        'info' => 'admin::app.configuration.index.email.info',
        'sort' => 6,
    ], [
        'key' => 'emails.configure',
        'name' => 'admin::app.configuration.index.email.email-settings.title',
        'info' => 'admin::app.configuration.index.email.email-settings.info',
        'icon' => 'settings/email.svg',
        'sort' => 1,
    ], [
        'key' => 'emails.configure.smtp',
        'name' => 'admin::app.configuration.index.email.smtp.title',
        'info' => 'admin::app.configuration.index.email.smtp.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'driver_notice',
                'title' => 'admin::app.configuration.index.email.smtp.driver-notice',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.smtp-driver-notice',
            ],
            [
                'name' => 'driver',
                'title' => 'admin::app.configuration.index.email.smtp.driver',
                'info' => 'admin::app.configuration.index.email.smtp.driver-info',
                'type' => 'select',
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.email.smtp.driver-smtp',
                        'value' => DynamicMailTransport::DRIVER_SMTP,
                    ],
                    [
                        'title' => 'admin::app.configuration.index.email.smtp.driver-brevo-api',
                        'value' => DynamicMailTransport::DRIVER_BREVO_API,
                    ],
                ],
                'channel_based' => false,
                'default' => DynamicMailTransport::DRIVER_SMTP,
            ], [
                'name' => 'brevo_api_key',
                'title' => 'admin::app.configuration.index.email.smtp.brevo-api-key',
                'info' => 'admin::app.configuration.index.email.smtp.brevo-api-key-info',
                'type' => 'password',
                'channel_based' => false,
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_BREVO_API,
            ], [
                'name' => 'host',
                'title' => 'admin::app.configuration.index.email.smtp.host',
                'type' => 'text',
                'validation' => 'required',
                'channel_based' => false,
                'default' => config('mail.mailers.smtp.host'),
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_SMTP,
            ], [
                'name' => 'port',
                'title' => 'admin::app.configuration.index.email.smtp.port',
                'type' => 'text',
                'validation' => 'required|numeric',
                'channel_based' => false,
                'default' => config('mail.mailers.smtp.port'),
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_SMTP,
            ], [
                'name' => 'encryption',
                'title' => 'admin::app.configuration.index.email.smtp.encryption',
                'type' => 'select',
                'options' => [
                    ['title' => 'TLS',  'value' => 'tls'],
                    ['title' => 'SSL',  'value' => 'ssl'],
                    ['title' => 'None', 'value' => 'none'],
                ],
                'channel_based' => false,
                'default' => config('mail.mailers.smtp.encryption', 'tls'),
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_SMTP,
            ], [
                'name' => 'username',
                'title' => 'admin::app.configuration.index.email.smtp.username',
                'type' => 'text',
                'channel_based' => false,
                'default' => config('mail.mailers.smtp.username'),
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_SMTP,
            ], [
                'name' => 'password',
                'title' => 'admin::app.configuration.index.email.smtp.password',
                'type' => 'password',
                'channel_based' => false,
                'default' => config('mail.mailers.smtp.password'),
                'depends' => 'driver:'.DynamicMailTransport::DRIVER_SMTP,
            ],
        ],
    ], [
        'key' => 'emails.configure.email_settings',
        'name' => 'admin::app.configuration.index.email.email-settings.title',
        'info' => 'admin::app.configuration.index.email.email-settings.title-info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'sender_name',
                'title' => 'admin::app.configuration.index.email.email-settings.sender-name',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.sender-name-tip',
                'validation' => 'required|max:50',
                'channel_based' => true,
                'default' => config('mail.from.name'),
            ], [
                'name' => 'sender_email',
                'title' => 'admin::app.configuration.index.email.email-settings.sender-email',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.sender-email-tip',
                'validation' => 'required|email',
                'channel_based' => true,
                'default' => config('mail.from.address'),
            ], [
                'name' => 'admin_name',
                'title' => 'admin::app.configuration.index.email.email-settings.admin-name',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.admin-name-tip',
                'validation' => 'required|max:50',
                'channel_based' => true,
                'default' => config('mail.admin.name'),
            ], [
                'name' => 'admin_email',
                'title' => 'admin::app.configuration.index.email.email-settings.admin-email',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.admin-email-tip',
                'validation' => 'required|email',
                'channel_based' => true,
                'default' => config('mail.admin.address'),
            ], [
                'name' => 'contact_name',
                'title' => 'admin::app.configuration.index.email.email-settings.contact-name',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.contact-name-tip',
                'validation' => 'required|max:50',
                'channel_based' => true,
                'default' => config('mail.contact.name'),
            ], [
                'name' => 'contact_email',
                'title' => 'admin::app.configuration.index.email.email-settings.contact-email',
                'type' => 'text',
                'info' => 'admin::app.configuration.index.email.email-settings.contact-email-tip',
                'validation' => 'required|email',
                'channel_based' => true,
                'default' => config('mail.contact.address'),
            ],
        ],
    ], [
        'key' => 'emails.general',
        'name' => 'admin::app.configuration.index.email.notifications.title',
        'info' => 'admin::app.configuration.index.email.notifications.info',
        'icon' => 'settings/store.svg',
        'sort' => 2,
    ], [
        'key' => 'emails.general.notifications',
        'name' => 'admin::app.configuration.index.email.notifications.title',
        'info' => 'admin::app.configuration.index.email.notifications.title-info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'emails.general.notifications.registration',
                'title' => 'admin::app.configuration.index.email.notifications.registration',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.customer_registration_confirmation_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.customer-registration-confirmation-mail-to-admin',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.customer_account_credentials',
                'title' => 'admin::app.configuration.index.email.notifications.customer',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_order',
                'title' => 'admin::app.configuration.index.email.notifications.new-order',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_order_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.new-order-mail-to-admin',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_invoice',
                'title' => 'admin::app.configuration.index.email.notifications.new-invoice',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_invoice_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.new-invoice-mail-to-admin',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_refund',
                'title' => 'admin::app.configuration.index.email.notifications.new-refund',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_refund_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.new-refund-mail-to-admin',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_shipment',
                'title' => 'admin::app.configuration.index.email.notifications.new-shipment',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_shipment_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.new-shipment-mail-to-admin',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.new_inventory_source',
                'title' => 'admin::app.configuration.index.email.notifications.new-inventory-source',
                'type' => 'boolean',
            ], [
                'name' => 'emails.general.notifications.cancel_order',
                'title' => 'admin::app.configuration.index.email.notifications.cancel-order',
                'type' => 'boolean',
            ],  [
                'name' => 'emails.general.notifications.cancel_order_mail_to_admin',
                'title' => 'admin::app.configuration.index.email.notifications.cancel-order-mail-to-admin',
                'type' => 'boolean',
            ],
        ],
    ],

    /**
     * Search Engines.
     */
    [
        'key' => 'search_engines',
        'name' => 'admin::app.configuration.index.search-engines.title',
        'info' => 'admin::app.configuration.index.search-engines.info',
        'sort' => 7,
    ], [
        'key' => 'search_engines.general',
        'name' => 'admin::app.configuration.index.search-engines.general.title',
        'info' => 'admin::app.configuration.index.search-engines.general.info',
        'icon' => 'settings/search-engine.svg',
        'sort' => 1,
    ], [
        'key' => 'search_engines.general.settings',
        'name' => 'admin::app.configuration.index.search-engines.general.settings.title',
        'info' => 'admin::app.configuration.index.search-engines.general.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.search-engines.general.settings.enabled',
                'info' => 'admin::app.configuration.index.search-engines.general.settings.enabled-info',
                'type' => 'boolean',
                'default' => 0,
            ], [
                'name' => 'engine',
                'title' => 'admin::app.configuration.index.search-engines.general.settings.engine',
                'info' => 'admin::app.configuration.index.search-engines.general.settings.engine-info',
                'type' => 'select',
                'default' => 'database',
                'depends' => 'enabled:1',
                'options' => SearchEngineOptions::class.'@getEngineOptions',
            ],
        ],
    ], [
        'key' => 'search_engines.general.products',
        'name' => 'admin::app.configuration.index.search-engines.general.products.title',
        'info' => 'admin::app.configuration.index.search-engines.general.products.info',
        'sort' => 2,
        'fields' => [
            [
                'name' => 'admin_mode',
                'title' => 'admin::app.configuration.index.search-engines.general.products.admin-mode',
                'info' => 'admin::app.configuration.index.search-engines.general.products.admin-mode-info',
                'type' => 'select',
                'default' => '',
                'options' => SearchEngineOptions::class.'@getContextOptions',
            ], [
                'name' => 'storefront_mode',
                'title' => 'admin::app.configuration.index.search-engines.general.products.storefront-mode',
                'info' => 'admin::app.configuration.index.search-engines.general.products.storefront-mode-info',
                'type' => 'select',
                'default' => '',
                'options' => SearchEngineOptions::class.'@getContextOptions',
            ],
        ],
    ], [
        'key' => 'search_engines.elastic',
        'name' => 'admin::app.configuration.index.search-engines.engines.elastic',
        'info' => 'admin::app.configuration.index.search-engines.elastic.info',
        'icon' => 'settings/elasticsearch.svg',
        'sort' => 2,
    ], [
        'key' => 'search_engines.elastic.settings',
        'name' => 'admin::app.configuration.index.search-engines.elastic.settings.title',
        'info' => 'admin::app.configuration.index.search-engines.elastic.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'auth_type',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.auth-type',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.auth-type-info',
                'type' => 'select',
                'default' => ElasticAuthEnum::NONE->value,
                'options' => SearchEngineOptions::class.'@getElasticAuthOptions',
            ], [
                'name' => 'hosts',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.hosts',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.hosts-info',
                'type' => 'text',
                'depends' => 'auth_type:'.implode(',', ElasticAuthEnum::readers('hosts')),
            ], [
                'name' => 'cloud_id',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.cloud-id',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.cloud-id-info',
                'type' => 'text',
                'depends' => 'auth_type:'.implode(',', ElasticAuthEnum::readers('cloud_id')),
            ], [
                'name' => 'username',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.username',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.username-info',
                'type' => 'text',
                'depends' => 'auth_type:'.implode(',', ElasticAuthEnum::readers('username')),
            ], [
                'name' => 'password',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.password',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.password-info',
                'type' => 'password',
                'depends' => 'auth_type:'.implode(',', ElasticAuthEnum::readers('password')),
            ], [
                'name' => 'api_key',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.api-key',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.api-key-info',
                'type' => 'password',
                'depends' => 'auth_type:'.implode(',', ElasticAuthEnum::readers('api_key')),
            ], [
                'name' => 'index_prefix',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.index-prefix',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.index-prefix-info',
                'type' => 'text',
            ], [
                'name' => 'min_query_length',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.min-query-length',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.min-query-length-info',
                'type' => 'number',
                'validation' => 'numeric|integer|min:0|max:255',
                'default' => '0',
            ], [
                'name' => 'max_query_length',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.max-query-length',
                'info' => 'admin::app.configuration.index.search-engines.elastic.settings.max-query-length-info',
                'type' => 'number',
                'validation' => 'numeric|integer|min:1|max:1000|gte:search_engines.elastic.settings.min_query_length',
                'default' => '1000',
            ], [
                'name' => 'connection',
                'title' => 'admin::app.configuration.index.search-engines.elastic.settings.connection',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.search-engine-connection',
            ],
        ],
    ],

    /**
     * File Management.
     */
    [
        'key' => 'file_management',
        'name' => 'admin::app.configuration.index.file-management.title',
        'info' => 'admin::app.configuration.index.file-management.info',
        'sort' => 8,
    ], [
        'key' => 'file_management.general',
        'name' => 'admin::app.configuration.index.file-management.general.title',
        'info' => 'admin::app.configuration.index.file-management.general.info',
        'icon' => 'settings/file-management.svg',
        'sort' => 1,
    ], [
        'key' => 'file_management.general.settings',
        'name' => 'admin::app.configuration.index.file-management.general.settings.title',
        'info' => 'admin::app.configuration.index.file-management.general.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'default_driver',
                'title' => 'admin::app.configuration.index.file-management.general.settings.default-driver',
                'info' => 'admin::app.configuration.index.file-management.general.settings.default-driver-info',
                'type' => 'select',
                'default' => 'public',
                'channel_based' => false,
                'locale_based' => false,
                'options' => [
                    [
                        'title' => 'admin::app.configuration.index.file-management.general.settings.drivers.local',
                        'value' => 'public',
                    ], [
                        'title' => 'admin::app.configuration.index.file-management.general.settings.drivers.s3',
                        'value' => 's3',
                    ], [
                        'title' => 'admin::app.configuration.index.file-management.general.settings.drivers.r2',
                        'value' => 'r2',
                    ],
                ],
            ], [
                'name' => 'sync',
                'title' => 'admin::app.configuration.index.file-management.general.settings.sync.title',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.storage-sync',
                'depends' => 'default_driver:'.implode(',', SupportedFilesystemEnum::syncable()),
            ],
        ],
    ], [
        'key' => 'file_management.amazon_s3',
        'name' => 'admin::app.configuration.index.file-management.amazon-s3.title',
        'info' => 'admin::app.configuration.index.file-management.amazon-s3.info',
        'icon' => 'settings/amazon-s3.svg',
        'sort' => 2,
    ], [
        'key' => 'file_management.amazon_s3.settings',
        'name' => 'admin::app.configuration.index.file-management.amazon-s3.settings.title',
        'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'key',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.key',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.key-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'secret',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.secret',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.secret-info',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'region',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.region',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.region-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'bucket',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.bucket',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.bucket-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'url',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.url',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.url-info',
                'type' => 'text',
                'validation' => 'nullable|url',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'endpoint',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.endpoint',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.endpoint-info',
                'type' => 'text',
                'validation' => 'nullable|url',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'use_path_style_endpoint',
                'title' => 'admin::app.configuration.index.file-management.amazon-s3.settings.use-path-style-endpoint',
                'info' => 'admin::app.configuration.index.file-management.amazon-s3.settings.use-path-style-endpoint-info',
                'type' => 'boolean',
                'default' => 0,
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ], [
        'key' => 'file_management.cloudflare_r2',
        'name' => 'admin::app.configuration.index.file-management.cloudflare-r2.title',
        'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.info',
        'icon' => 'settings/cloudflare-r2.svg',
        'sort' => 3,
    ], [
        'key' => 'file_management.cloudflare_r2.settings',
        'name' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.title',
        'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'account_id',
                'title' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.account-id',
                'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.account-id-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'key',
                'title' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.key',
                'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.key-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'secret',
                'title' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.secret',
                'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.secret-info',
                'type' => 'password',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'bucket',
                'title' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.bucket',
                'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.bucket-info',
                'type' => 'text',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'url',
                'title' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.url',
                'info' => 'admin::app.configuration.index.file-management.cloudflare-r2.settings.url-info',
                'type' => 'text',
                'validation' => 'nullable|url',
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ],

    /**
     * Cache Management.
     */
    [
        'key' => 'cache_management',
        'name' => 'admin::app.configuration.index.cache-management.title',
        'info' => 'admin::app.configuration.index.cache-management.info',
        'sort' => 9,
    ], [
        'key' => 'cache_management.general',
        'name' => 'admin::app.configuration.index.cache-management.general.title',
        'info' => 'admin::app.configuration.index.cache-management.general.info',
        'icon' => 'settings/cache-management.svg',
        'sort' => 1,
        'layout' => [
            'save_button' => false,
            'channel_switcher' => false,
            'locale_switcher' => false,
        ],
    ], [
        'key' => 'cache_management.general.cache_actions',
        'name' => 'admin::app.configuration.index.cache-management.general.cache-actions.title',
        'info' => 'admin::app.configuration.index.cache-management.general.cache-actions.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'cache_management_ui',
                'title' => 'admin::app.configuration.index.cache-management.general.cache-actions.title',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.cache-management',
            ],
        ],
    ], [
        'key' => 'cache_management.full_page_cache',
        'name' => 'admin::app.configuration.index.cache-management.full-page-cache.title',
        'info' => 'admin::app.configuration.index.cache-management.full-page-cache.info',
        'icon' => 'settings/full-page-cache.svg',
        'sort' => 2,
    ], [
        'key' => 'cache_management.full_page_cache.settings',
        'name' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.title',
        'info' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'enabled',
                'title' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.enabled',
                'info' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.enabled-info',
                'type' => 'boolean',
                'default' => 1,
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'lifetime',
                'title' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.lifetime',
                'info' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.lifetime-info',
                'type' => 'text',
                'validation' => 'nullable|numeric|min:1',
                'default' => (int) (config('responsecache.cache.lifetime_in_seconds') / 60),
                'depends' => 'enabled:1',
                'channel_based' => false,
                'locale_based' => false,
            ], [
                'name' => 'flush',
                'title' => 'admin::app.configuration.index.cache-management.full-page-cache.settings.flush',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.full-page-cache-flush',
                'depends' => 'enabled:1',
                'channel_based' => false,
                'locale_based' => false,
            ],
        ],
    ],

    /**
     * About.
     */
    [
        'key' => 'about',
        'name' => 'admin::app.configuration.index.about.title',
        'info' => 'admin::app.configuration.index.about.info',
        'sort' => 10,
    ], [
        'key' => 'about.general',
        'name' => 'admin::app.configuration.index.about.general.title',
        'info' => 'admin::app.configuration.index.about.general.info',
        'icon' => 'settings/about.svg',
        'sort' => 1,
        'layout' => [
            'title_section' => false,
            'save_button' => false,
            'channel_switcher' => false,
            'locale_switcher' => false,
        ],
    ], [
        'key' => 'about.general.system_information',
        'name' => 'admin::app.configuration.index.about.general.title',
        'info' => 'admin::app.configuration.index.about.general.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'system_information',
                'title' => 'admin::app.configuration.index.about.general.title',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.about',
            ],
        ],
    ], [
        'key' => 'about.system_health',
        'name' => 'admin::app.configuration.index.about.system-health.title',
        'info' => 'admin::app.configuration.index.about.system-health.info',
        'icon' => 'settings/system-health.svg',
        'sort' => 2,
        'layout' => [
            'title_section' => false,
            'save_button' => false,
            'channel_switcher' => false,
            'locale_switcher' => false,
        ],
    ], [
        'key' => 'about.system_health.checks',
        'name' => 'admin::app.configuration.index.about.system-health.title',
        'info' => 'admin::app.configuration.index.about.system-health.info',
        'sort' => 1,
        'fields' => [
            [
                'name' => 'checks',
                'title' => 'admin::app.configuration.index.about.system-health.title',
                'type' => 'blade',
                'path' => 'admin::configuration.custom-views.system-health',
            ],
        ],
    ],
];
