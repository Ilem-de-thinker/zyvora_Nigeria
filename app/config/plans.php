<?php
declare(strict_types=1);

/**
 * Purpose: Define Zyvora subscription plan defaults with prices strictly in integer kobo.
 * Inputs: None.
 * Outputs: Indexed array of plan configuration arrays.
 * Security notes: Static configuration only; billing checks must verify prices server-side from database/config.
 * Uses: None.
 */

return [
    [
        'code' => 'free',
        'name' => 'Starter',
        'monthly_kobo' => 0,
        'yearly_kobo' => 0,
        'max_items' => 10,
        'max_images' => 6,
        'allow_custom_color' => false,
        'allow_ai_tools' => false,
        'allow_remove_branding' => false,
        'is_active' => 1,
    ],
    [
        'code' => 'pro',
        'name' => 'Pro',
        'monthly_kobo' => 450000,
        'yearly_kobo' => 4500000,
        'max_items' => 100,
        'max_images' => 8,
        'allow_custom_color' => true,
        'allow_ai_tools' => true,
        'allow_remove_branding' => true,
        'is_active' => 1,
    ],
    [
        'code' => 'growth',
        'name' => 'Growth',
        'monthly_kobo' => 1200000,
        'yearly_kobo' => 12000000,
        'max_items' => 500,
        'max_images' => 10,
        'allow_custom_color' => true,
        'allow_ai_tools' => true,
        'allow_remove_branding' => true,
        'is_active' => 1,
    ],
];
