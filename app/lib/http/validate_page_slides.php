<?php
declare(strict_types=1);

/**
 * Purpose: Validate and normalize hero carousel slides inside page_settings JSON.
 * Inputs: $rawSlides (mixed), $errors (array passed by reference).
 * Outputs: Normalized list of up to 5 validated hero slide arrays.
 * Security notes: Reuses strict /uploads/ image validation, safe link scheme checks, and plain-text truncation.
 * Uses: validate_page_image_path, validate_page_link, clean_page_plain_text.
 */

/**
 * Validate up to 5 hero carousel slides and append any field errors.
 *
 * @param mixed $rawSlides Raw slides array from request or stored JSON.
 * @param array<string, string> $errors Accumulated validation errors.
 * @return array<int, array<string, mixed>>
 */
function validate_hero_slides(mixed $rawSlides, array &$errors): array
{
    if (!is_array($rawSlides)) {
        return [];
    }

    $cleanSlides = [];
    foreach (array_slice($rawSlides, 0, 5) as $idx => $slide) {
        if (!is_array($slide)) {
            continue;
        }
        $img = validate_page_image_path($slide['image'] ?? '');
        if (!$img['ok']) {
            $errors['section_hero_slide_' . $idx] = 'Hero slide ' . ($idx + 1) . ' has an invalid image path.';
        }
        $link = validate_page_link($slide['button_link'] ?? '');
        if (!$link['ok']) {
            $errors['section_hero_slide_link_' . $idx] = $link['error'] ?? 'Invalid slide link.';
        }

        $eyebrow = clean_page_plain_text($slide['eyebrow'] ?? '', 60);
        $headline = clean_page_plain_text($slide['headline'] ?? '', 140);
        $text = clean_page_plain_text($slide['text'] ?? '', 320);
        $buttonLabel = clean_page_plain_text($slide['button_label'] ?? '', 60);

        // Keep slide if it has an image or meaningful headline/text.
        if ($img['value'] === '' && $headline === '' && $text === '') {
            continue;
        }

        $cleanSlides[] = [
            'eyebrow' => $eyebrow,
            'headline' => $headline,
            'text' => $text,
            'button_label' => $buttonLabel,
            'button_link' => $link['value'],
            'image' => $img['value'],
            'focal_x' => max(0, min(100, (int) ($slide['focal_x'] ?? 50))),
            'focal_y' => max(0, min(100, (int) ($slide['focal_y'] ?? 50))),
        ];
    }

    return $cleanSlides;
}
