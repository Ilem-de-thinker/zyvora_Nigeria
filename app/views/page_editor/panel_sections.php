<?php
declare(strict_types=1);

/**
 * Purpose: Sections tab container for the Page editor; populated dynamically by page_editor_sections.js.
 * Inputs: $draft (array), $allowedSections (array).
 * Outputs: Container HTML for ordered section cards with reorder, toggle, variant, fields, crop, and reset controls.
 * Security notes: Dynamic rendering uses textContent/safe DOM creation in JS; no untrusted innerHTML.
 * Uses: public/assets/js/page_editor_sections.js, public/assets/js/page_editor_crop.js.
 */
?>
<div>
    <p class="small text-muted mb-3">Click a section here or in the preview to edit. Drag the handle or use the arrow buttons to reorder.</p>
    <div id="mp-pe-sections-list"></div>
</div>
