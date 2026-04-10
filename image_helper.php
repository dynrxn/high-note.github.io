<?php
// image_helper.php - Helper functions for product images

/**
 * Get product image URL or fallback to placeholder
 */
function getProductImage($image_url, $product_name) {
    if (!empty($image_url)) {
        return $image_url;
    }
    
    // Return placeholder with product name
    return 'https://placehold.co/400x400/3b82f6/white?text=' . urlencode(substr($product_name, 0, 20));
}

/**
 * Get placeholder image for product
 */
function getPlaceholderImage($product_name) {
    return 'https://placehold.co/400x400/3b82f6/white?text=' . urlencode(substr($product_name, 0, 20));
}

/**
 * Get valid product image URL for category pages
 */
function getProductImageUrl($image_url, $product_name, $category_name = '') {
    if (!empty($image_url)) {
        return $image_url;
    }
    return 'https://placehold.co/400x300/3b82f6/white?text=' . urlencode(substr($product_name, 0, 25));
}
?>