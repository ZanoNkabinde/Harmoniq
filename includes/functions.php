<?php

/**
 * Display instrument image or placeholder
 * @param string|null $imagePath - Path to image from database
 * @param string $alt - Alt text for image
 * @param string $class - Additional CSS classes ('small', 'large', or empty)
 * @return string - HTML for image or placeholder
 */
function displayImage($imagePath, $alt = 'Instrument', $class = '')
{
    if (!empty($imagePath) && file_exists($_SERVER['DOCUMENT_ROOT'] . '/harmoniq/' . $imagePath)) {
        // Image exists — display it
        $sizeClass = '';
        if ($class == 'small') $sizeClass = 'height: 100px; object-fit: cover;';
        elseif ($class == 'large') $sizeClass = 'height: 400px; object-fit: cover;';
        else $sizeClass = 'height: 200px; object-fit: cover;';

        return '<img src="/harmoniq/' . htmlspecialchars($imagePath) . '"
    alt="' . htmlspecialchars($alt) . '"
    style="width: 100%; ' . $sizeClass . '"
    class="rounded">';
    } else {
        // No image — show placeholder
        return '<div class="img-placeholder ' . $class . '"></div>';
    }
}
