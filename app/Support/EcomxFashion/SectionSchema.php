<?php

namespace App\Support\EcomxFashion;

use App\Support\SectionKey;

/**
 * Declares editable field schemas per section key, consumed by the admin
 * SectionConfigPage (/admin/frontend/{page}/{section}/edit) to render a
 * dynamic form and by each section's frontend Livewire component to read
 * saved values with sane defaults.
 *
 * Field shape: ['key' => string, 'label' => string, 'type' => ..., ...].
 * Supported types:
 *   - 'text': single-line plain text (value stored as a bare string, not a list)
 *   - 'media_list': repeatable media-picker images (each item: id/url/thumbnail/link)
 *   - 'text_list': repeatable plain-text items (each item: text)
 *   - 'category_list': checklist of real App\Models\Category rows to show as
 *     homepage tiles (value stored as an ordered list of bare category ids
 *     via PageSectionConfigRegistry, like 'category_multi_select' — this
 *     project's Category model has no is_homepage_show/display_order columns
 *     of its own, so unlike the original design this never writes to the
 *     categories table).
 *   - 'category_select': single-category dropdown (value stored as a bare
 *     category id, or '' for none) — picks which category's products a
 *     section pulls from, distinct from 'category_list' which picks which
 *     categories themselves are shown as tiles.
 *   - 'category_multi_select': checklist of real App\Models\Category rows,
 *     capped at the field's 'max' (value stored as an ordered list of bare
 *     category ids via PageSectionConfigRegistry). Unlike 'category_list',
 *     this does not touch categories.is_homepage_show — it's a section-scoped
 *     selection, so two sections can each pick their own subset of categories
 *     without fighting over the same shared flag.
 *   - 'faq_list': repeatable {q, a} question/answer pairs, drag-reorderable.
 *   - 'stat_list': repeatable {val, label} stat-tile pairs, drag-reorderable.
 *   - 'select': dropdown of the field's 'options' (value => label).
 *   - 'number': whole number input (optional 'min'/'max').
 *   - 'datetime': date + time picker, entered in the site timezone.
 *
 * Optional on any field: 'default' (initial value), 'help' (hint text),
 * 'rules' (validation on save), 'after' (key of a datetime field this one must
 * be later than) and 'showWhen' => [key, value] (only shown/validated while
 * another field holds that value).
 *
 * New field types can be added here + a matching form partial as sections
 * gain more configurable fields.
 */
class SectionSchema
{
    /** Field definitions for a section key, or [] if nothing is configurable yet. */
    public static function fieldsFor(string $section): array
    {
        $section = SectionKey::type($section); // copies share their type's fields

        return match ($section) {
            'hero' => [
                ['key' => 'bigSlides', 'label' => 'Big Slider', 'type' => 'media_list'],
                ['key' => 'sideSlides', 'label' => 'Side Slider', 'type' => 'media_list'],
            ],
            'marquee' => [
                ['key' => 'items', 'label' => 'Marquee Items', 'type' => 'text_list'],
            ],
            'categories' => [
                ['key' => 'categories', 'label' => 'Homepage Categories', 'type' => 'category_list'],
            ],
            'flash-sale' => [
                ['key' => 'badge', 'label' => 'Badge text', 'type' => 'text', 'placeholder' => '⚡ Flash Sale'],
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'Up to 40% off — ends in'],
                ['key' => 'buttonLabel', 'label' => 'Button label', 'type' => 'text', 'placeholder' => 'View all deals →'],
                ['key' => 'timerMode', 'label' => 'Timer type', 'type' => 'select', 'default' => 'repeat', 'rules' => ['required', 'in:repeat,once'], 'options' => [
                    'repeat' => 'Repeat — restart the countdown automatically',
                    'once' => 'One time — end at a fixed date & time',
                ]],
                ['key' => 'startsAt', 'label' => 'Start time (optional)', 'type' => 'datetime', 'rules' => ['nullable', 'date'], 'help' => 'The flash sale stays hidden until this time. In repeat mode the countdown cycles are also counted from it; leave empty to start from midnight.'],
                ['key' => 'repeatHours', 'label' => 'Repeat every (hours)', 'type' => 'number', 'default' => 24, 'min' => 1, 'max' => 720, 'rules' => ['required', 'integer', 'min:1', 'max:720'], 'showWhen' => ['timerMode', 'repeat']],
                ['key' => 'endsAt', 'label' => 'End time', 'type' => 'datetime', 'rules' => ['required', 'date'], 'after' => 'startsAt', 'showWhen' => ['timerMode', 'once'], 'help' => 'The flash sale section and countdown disappear after this time. Product sale prices are not changed.'],
            ],
            'promo-strip' => [
                ['key' => 'banner', 'label' => 'Banner', 'type' => 'media_list'],
            ],
            'trending' => [
                ['key' => 'kicker', 'label' => 'Kicker text', 'type' => 'text', 'placeholder' => 'Trending now'],
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'The Trending Collection'],
                ['key' => 'categoryId', 'label' => 'Source category', 'type' => 'category_select'],
            ],
            'shop-by-style' => [
                ['key' => 'categoryIds', 'label' => 'Style Categories (max 6)', 'type' => 'category_multi_select', 'max' => 6],
            ],
            'product-grid' => [
                ['key' => 'kicker', 'label' => 'Kicker text', 'type' => 'text', 'placeholder' => 'Trending now'],
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'The Trending Collection'],
                ['key' => 'categoryId', 'label' => 'Source category (empty = all products)', 'type' => 'category_select'],
                ['key' => 'buttonLabel', 'label' => 'Button label', 'type' => 'text', 'placeholder' => 'Browse All Products'],
            ],
            'brands' => [
                ['key' => 'kicker', 'label' => 'Kicker text', 'type' => 'text', 'placeholder' => 'Our brands'],
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'Shop by brand'],
                ['key' => 'source', 'label' => 'Which brands (only active brands with active products show)', 'type' => 'select', 'default' => 'all', 'rules' => ['required', 'in:all,featured'], 'options' => [
                    'all' => 'All brands',
                    'featured' => 'Featured brands only (starred in Catalog > Brands)',
                ]],
                ['key' => 'layout', 'label' => 'Layout', 'type' => 'select', 'default' => 'grid', 'rules' => ['required', 'in:grid,slider'], 'options' => [
                    'grid' => 'Grid',
                    'slider' => 'Slider — one scrolling row',
                ]],
                ['key' => 'limit', 'label' => 'Maximum brands', 'type' => 'number', 'default' => 12, 'min' => 1, 'max' => 60, 'rules' => ['required', 'integer', 'min:1', 'max:60']],
            ],
            'reviews' => [
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'Loved by our customers'],
                ['key' => 'linkLabel', 'label' => 'Link label', 'type' => 'text', 'placeholder' => 'Read all reviews →'],
            ],
            'why-faq' => [
                ['key' => 'kicker', 'label' => 'Kicker text', 'type' => 'text', 'placeholder' => 'Why Seldom Fashion'],
                ['key' => 'heading', 'label' => 'Heading', 'type' => 'text', 'placeholder' => 'Made rarely. Made well. Made for Bangladesh.'],
                ['key' => 'description', 'label' => 'Description', 'type' => 'text', 'placeholder' => "Since 2021 we've designed and finished every piece in our Dhaka atelier…"],
                ['key' => 'stats', 'label' => 'Trust Stats', 'type' => 'stat_list'],
                ['key' => 'faqs', 'label' => 'FAQs', 'type' => 'faq_list'],
            ],
            default => [],
        };
    }

    /** Default value per field key, used when a section has never been configured. */
    public static function defaultsFor(string $section): array
    {
        return array_map(
            fn (array $field) => $field['default']
                ?? (in_array($field['type'], ['text', 'category_select', 'select', 'number', 'datetime'], true) ? '' : []),
            array_column(static::fieldsFor($section), null, 'key')
        );
    }
}
