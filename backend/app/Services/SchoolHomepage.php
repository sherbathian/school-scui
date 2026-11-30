<?php

namespace App\Services;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class SchoolHomepage
{
    public const SECTIONS = ['about', 'academics', 'steam', 'admissions', 'facilities', 'gallery', 'news', 'contact'];

    public static function enabled(array $settings): bool
    {
        return ($settings['use_reusable_layout'] ?? null) === true;
    }

    public static function validate(array $settings): void
    {
        Validator::make(['homepage_sections' => $settings], [
            'homepage_sections.use_reusable_layout' => ['sometimes', 'boolean'],
            'homepage_sections.about_heading' => ['nullable', 'string', 'max:180'],
            'homepage_sections.about_intro' => ['nullable', 'string', 'max:2000'],
            'homepage_sections.vision' => ['nullable', 'string', 'max:1000'],
            'homepage_sections.mission' => ['nullable', 'string', 'max:1000'],
            'homepage_sections.hero_headline' => ['nullable', 'string', 'max:180'],
            'homepage_sections.hero_image_id' => ['nullable', 'integer', 'min:1'],
            'homepage_sections.about_image_id' => ['nullable', 'integer', 'min:1'],
            'homepage_sections.gallery_image_ids' => ['nullable', 'array', 'max:12'],
            'homepage_sections.gallery_image_ids.*' => ['integer', 'min:1', 'distinct'],
            'homepage_sections.hidden_sections' => ['nullable', 'array', 'max:'.count(self::SECTIONS)],
            'homepage_sections.hidden_sections.*' => [Rule::in(self::SECTIONS), 'distinct'],
            'homepage_sections.statistics' => ['nullable', 'array', 'max:4'],
            'homepage_sections.statistics.*.label' => ['required', 'string', 'max:80'],
            'homepage_sections.statistics.*.value' => ['required', 'string', 'max:40'],
        ])->validate();
    }
}
