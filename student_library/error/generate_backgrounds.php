<?php
// Function to create a simple gradient background
function createGradientBackground($filename, $width = 300, $height = 400, $startColor = [100, 100, 200], $endColor = [50, 50, 150]) {
    // Create image
    $image = imagecreatetruecolor($width, $height);
    
    // Create gradient
    $steps = $height;
    for ($i = 0; $i < $steps; $i++) {
        $ratio = $i / $steps;
        $r = $startColor[0] * (1 - $ratio) + $endColor[0] * $ratio;
        $g = $startColor[1] * (1 - $ratio) + $endColor[1] * $ratio;
        $b = $startColor[2] * (1 - $ratio) + $endColor[2] * $ratio;
        
        $color = imagecolorallocate($image, $r, $g, $b);
        imageline($image, 0, $i, $width, $i, $color);
    }
    
    // Add some pattern for visual interest
    for ($i = 0; $i < 50; $i++) {
        $x = rand(0, $width);
        $y = rand(0, $height);
        $size = rand(1, 3);
        $color = imagecolorallocate($image, 255, 255, 255, 50);
        imagefilledellipse($image, $x, $y, $size, $size, $color);
    }
    
    // Save image
    imagepng($image, $filename);
    imagedestroy($image);
    
    echo "Created background image: $filename<br>";
}

// Create directory if it doesn't exist
if (!file_exists('img')) {
    mkdir('img', 0755, true);
    echo "Created directory: img<br>";
}

// Create background images
createGradientBackground("img/admin_bg.png", 300, 400, [80, 80, 150], [40, 40, 100]);
createGradientBackground("img/student_bg.png", 300, 400, [60, 120, 180], [30, 60, 120]);

echo "Background images created successfully!";
?>
