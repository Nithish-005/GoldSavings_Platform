<?php
// Generate icons for PWA
header('Content-Type: text/plain');

$sizes = [72, 96, 128, 144, 152, 192, 384, 512];
$iconDir = 'icons/';

if (!is_dir($iconDir)) {
    mkdir($iconDir, 0755, true);
}

foreach ($sizes as $size) {
    // Create a simple gold coin icon
    $image = imagecreatetruecolor($size, $size);
    imagesavealpha($image, true);
    
    // Transparent background
    $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);
    imagefill($image, 0, 0, $transparent);
    
    // Gold color for circle
    $gold = imagecolorallocate($image, 255, 215, 0);
    $darkGold = imagecolorallocate($image, 184, 134, 11);
    
    // Draw gold circle
    $center = $size / 2;
    $radius = $size / 2 - 10;
    imagefilledellipse($image, $center, $center, $radius * 2, $radius * 2, $gold);
    
    // Add border
    imageellipse($image, $center, $center, $radius * 2, $radius * 2, $darkGold);
    
    // Add "G" letter
    $textColor = imagecolorallocate($image, 139, 69, 19);
    $fontSize = $size * 0.4;
    
    // Using GD's built-in font for simplicity
    // For better quality, you'd need a TrueType font
    imagestring($image, 5, $center - 20, $center - 20, 'G', $textColor);
    
    // Save image
    imagepng($image, $iconDir . "icon-{$size}x{$size}.png");
    imagedestroy($image);
    
    echo "Created: icon-{$size}x{$size}.png\n";
}

echo "\nAll icons created successfully in 'icons/' directory!\n";
echo "You can now access the PWA features.\n";
?>