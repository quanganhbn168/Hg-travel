<?php

return [
    'enabled' => (bool) env('SEO_BRIDGE_ENABLED', true),
    'prefix' => env('SEO_BRIDGE_PREFIX', 'api/seo-bridge/v1'),
    'token' => env('SEO_BRIDGE_TOKEN'),
    'throttle' => env('SEO_BRIDGE_THROTTLE', '60,1'),
    'allow_auto_publish' => (bool) env('SEO_BRIDGE_ALLOW_AUTO_PUBLISH', false),
    'default_author_id' => (int) env('SEO_BRIDGE_DEFAULT_AUTHOR_ID', 1),

    'models' => [
        'post' => \App\Models\Post::class,
        'category' => \App\Models\PostCategory::class,
        'slug' => \App\Models\Slug::class,
        'author' => \App\Models\User::class,
    ],

    'media' => [
        'driver' => 'disk',
        'disk' => 'public_media',
        'directory' => 'seo-bridge',
        'value' => 'path',
        'path_prefix' => 'media/',
        'max_kb' => 4096,
    ],

    'columns' => [
        'title' => 'name',
        'summary' => 'summary',
        'content' => 'content',
        'category_id' => 'post_category_id',
        'author_id' => 'created_by',
        'slug' => 'slug',
        'featured_media' => 'cover_image',
        'og_media' => null,
        'meta_title' => 'seo_title',
        'meta_description' => 'seo_description',
        'meta_keywords' => 'seo_keywords',
        'faqs' => 'faqs',
        'published_at' => 'published_at',
        'audit_data' => 'seo_data',
    ],

    'status' => [
        'column' => 'is_active',
        'draft' => false,
        'published' => true,
    ],

    'slug' => [
        'mode' => 'column',
        'relation' => 'slugs',
        'slug_table_column' => 'slug',
        'morph_type_column' => 'sluggable_type',
        'morph_id_column' => 'sluggable_id',
        'locale_column' => 'locale',
        'category_slug_mode' => 'column',
        'category_slug_relation' => 'slugs',
    ],

    'faqs' => [
        'strategy' => 'json',
        'column' => 'faqs',
    ],

    'url_resolver' => null,
    'analytics_resolver' => null,
    'after_save_hook' => null,

    'adapters' => [
        'post' => \WebAppBacNinh\SeoBridge\Adapters\ConfigurablePostAdapter::class,
        'media' => null,
    ],
];
