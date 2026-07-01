<?php
/**
 * THE GRAND ANTIGRAVITY RESORT - Offline GD CAPTCHA Generator
 */
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Generate random question
$num1 = rand(1, 10);
$num2 = rand(1, 9);
$ops = ['+', '-', '*'];
$op = $ops[rand(0, 2)];

// Handle minus order to avoid negative answers for simplicity
if ($op === '-' && $num1 < $num2) {
    $temp = $num1;
    $num1 = $num2;
    $num2 = $temp;
}

$equation = "$num1 $op $num2";
$answer = 0;

switch ($op) {
    case '+':
        $answer = $num1 + $num2;
        break;
    case '-':
        $answer = $num1 - $num2;
        break;
    case '*':
        $answer = $num1 * $num2;
        break;
}

$_SESSION['captcha_answer'] = $answer;

// Create Image using PHP GD library (or fallback to plain SVG if GD is missing)
if (function_exists('imagecreate')) {
    header("Content-Type: image/png");
    $width = 120;
    $height = 40;
    $im = imagecreate($width, $height);
    
    // Theme dark slate background & gold text
    $bg = imagecolorallocate($im, 15, 23, 42); // slate-900
    $text_color = imagecolorallocate($im, 197, 168, 128); // gold
    $noise_color = imagecolorallocate($im, 30, 41, 59); // slate-800
    
    // Draw some noise lines
    for ($i = 0; $i < 5; $i++) {
        imageline($im, rand(0, $width), rand(0, $height), rand(0, $width), rand(0, $height), $noise_color);
    }
    
    // Draw text equation
    $font_size = 5;
    $x = ($width - (strlen($equation) * imagefontwidth($font_size))) / 2;
    $y = ($height - imagefontheight($font_size)) / 2;
    imagestring($im, $font_size, $x, $y, $equation . " = ?", $text_color);
    
    imagepng($im);
    imagedestroy($im);
} else {
    // Fallback vector SVG output if GD library is disabled in local PHP configuration
    header("Content-Type: image/svg+xml");
    echo '<svg xmlns="http://www.w3.org/2000/svg" width="120" height="40" viewBox="0 0 120 40">';
    echo '<rect width="100%" height="100%" fill="#0f172a"/>';
    echo '<text x="50%" y="55%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="16" fill="#c5a880" font-weight="bold">' . $equation . ' = ?</text>';
    echo '</svg>';
}
?>
