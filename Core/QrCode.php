<?php 

// A QR code encoder with nothing behind it. The application has no package
// manager and no build step, so a feature that needs a QR code either brings a
// dependency into a project that has none, calls somebody else's server with
// the payload, or encodes the thing itself. This does the last one.
//
// Byte mode, versions 1 to 10, all four error correction levels. That tops out
// at 271 characters, which is more than fits on a card or a screen and keeps
// the specification's block tables to a size worth reading.

$GLOBALS['QrCode_blocks'] = [
        1 => [
            'L' => [7, [[1, 19]]],
            'M' => [10, [[1, 16]]],
            'Q' => [13, [[1, 13]]],
            'H' => [17, [[1, 9]]],
        ],
        2 => [
            'L' => [10, [[1, 34]]],
            'M' => [16, [[1, 28]]],
            'Q' => [22, [[1, 22]]],
            'H' => [28, [[1, 16]]],
        ],
        3 => [
            'L' => [15, [[1, 55]]],
            'M' => [26, [[1, 44]]],
            'Q' => [18, [[2, 17]]],
            'H' => [22, [[2, 13]]],
        ],
        4 => [
            'L' => [20, [[1, 80]]],
            'M' => [18, [[2, 32]]],
            'Q' => [26, [[2, 24]]],
            'H' => [16, [[4, 9]]],
        ],
        5 => [
            'L' => [26, [[1, 108]]],
            'M' => [24, [[2, 43]]],
            'Q' => [18, [[2, 15], [2, 16]]],
            'H' => [22, [[2, 11], [2, 12]]],
        ],
        6 => [
            'L' => [18, [[2, 68]]],
            'M' => [16, [[4, 27]]],
            'Q' => [24, [[4, 19]]],
            'H' => [28, [[4, 15]]],
        ],
        7 => [
            'L' => [20, [[2, 78]]],
            'M' => [18, [[4, 31]]],
            'Q' => [18, [[2, 14], [4, 15]]],
            'H' => [26, [[4, 13], [1, 14]]],
        ],
        8 => [
            'L' => [24, [[2, 97]]],
            'M' => [22, [[2, 38], [2, 39]]],
            'Q' => [22, [[4, 18], [2, 19]]],
            'H' => [26, [[4, 14], [2, 15]]],
        ],
        9 => [
            'L' => [30, [[2, 116]]],
            'M' => [22, [[3, 36], [2, 37]]],
            'Q' => [20, [[4, 16], [4, 17]]],
            'H' => [24, [[4, 12], [4, 13]]],
        ],
        10 => [
            'L' => [18, [[2, 68], [2, 69]]],
            'M' => [26, [[4, 43], [1, 44]]],
            'Q' => [24, [[6, 19], [2, 20]]],
            'H' => [28, [[6, 15], [2, 16]]],
        ],
    ];
$GLOBALS['QrCode_levelBits'] = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];

function QrCode_levels()
{
        return [
            'L' => 'Low (7% recoverable)',
            'M' => 'Medium (15% recoverable)',
            'Q' => 'Quartile (25% recoverable)',
            'H' => 'High (30% recoverable)',
        ];
    }

function QrCode_highestVersion()
{
        return 10;
    }

// The whole encode. Returns the finished modules along with what it took to// hold the text, so a caller can report the size or pin the mask in a test.
function QrCode_matrix(string $text, string $level = 'M', int $mask = -1)
{
    global $QrCode_levelBits;

        $level = strtoupper(trim($level));

        if (!isset($QrCode_levelBits[$level])){
            throw new Exception("{$level} is not a QR error correction level");
        }

        if ($text === ''){
            throw new Exception("There is nothing to put in a QR code");
        }

        $version = QrCode_versionFor($text, $level);
        $size = $version * 4 + 17;
        $codewords = QrCode_interleave(QrCode_encode($text, $version, $level), $version, $level);

        $modules = array_fill(0, $size, array_fill(0, $size, 0));
        $reserved = array_fill(0, $size, array_fill(0, $size, 0));

        QrCode_drawPatterns($modules, $reserved, $version, $size);
        QrCode_placeCodewords($modules, $reserved, $codewords, $size);

        // Eight ways to break up the runs of identical modules that confuse a
        // scanner. The specification scores each one and keeps the calmest.
        $candidates = ($mask >= 0 && $mask <= 7) ? [$mask] : [0, 1, 2, 3, 4, 5, 6, 7];
        $best = [];
        $bestMask = 0;
        $bestScore = -1;

        foreach ($candidates as $candidate){
            $trial = $modules;
            QrCode_applyMask($trial, $reserved, $candidate, $size);
            QrCode_drawFormat($trial, $level, $candidate, $size);
            $score = QrCode_penalty($trial, $size);

            if ($bestScore < 0 || $score < $bestScore){
                $best = $trial;
                $bestMask = $candidate;
                $bestScore = $score;
            }
        }

        return [
            'modules' => $best,
            'size' => $size,
            'version' => $version,
            'level' => $level,
            'mask' => $bestMask,
        ];
    }

// The smallest version the text fits into. Failing here rather than// silently truncating matters: half a payload still scans.
function QrCode_versionFor(string $text, string $level)
{
        $length = strlen($text);

        for ($version = 1; $version <= QrCode_highestVersion(); $version++){
            $needed = 4 + QrCode_lengthBits($version) + $length * 8;
            if ($needed <= QrCode_dataCodewords($version, $level) * 8){
                return $version;
            }
        }

        throw new Exception("That is too long for a QR code this encoder can build");
    }

function QrCode_lengthBits(int $version)
{
        return $version < 10 ? 8 : 16;
    }

function QrCode_dataCodewords(int $version, string $level)
{
    global $QrCode_blocks;

        list($ecc, $blocks) = $QrCode_blocks[$version][$level];

        $total = 0;
        foreach ($blocks as $block){
            $total += $block[0] * $block[1];
        }

        return $total;
    }

// Mode indicator, length, the bytes themselves, then the padding the// specification asks for: a terminator, a run up to the next byte, and// 236/17 repeated until the version is full.
function QrCode_encode(string $text, int $version, string $level)
{
        $capacity = QrCode_dataCodewords($version, $level) * 8;
        $bits = '';
        $bits .= '0100';
        $bits .= str_pad(decbin(strlen($text)), QrCode_lengthBits($version), '0', STR_PAD_LEFT);

        for ($index = 0; $index < strlen($text); $index++){
            $bits .= str_pad(decbin(ord($text[$index])), 8, '0', STR_PAD_LEFT);
        }

        $terminator = $capacity - strlen($bits);
        $bits .= str_repeat('0', $terminator > 4 ? 4 : $terminator);

        if (strlen($bits) % 8 != 0){
            $bits .= str_repeat('0', 8 - (strlen($bits) % 8));
        }

        $codewords = [];
        foreach (str_split($bits, 8) as $byte){
            $codewords[] = bindec($byte);
        }

        $padding = [0xEC, 0x11];
        $index = 0;
        while (count($codewords) < $capacity / 8){
            $codewords[] = $padding[$index % 2];
            $index++;
        }

        return $codewords;
    }

// Data is split into blocks, each gets its own error correction, and then// the lot is read out column-wise so a scratch across the code damages a// little of every block instead of destroying one.
function QrCode_interleave(array $codewords, int $version, string $level)
{
    global $QrCode_blocks;

        list($eccLength, $groups) = $QrCode_blocks[$version][$level];

        $data = [];
        $ecc = [];
        $offset = 0;
        $longest = 0;

        foreach ($groups as $group){
            for ($block = 0; $block < $group[0]; $block++){
                $chunk = array_slice($codewords, $offset, $group[1]);
                $offset += $group[1];
                $data[] = $chunk;
                $ecc[] = QrCode_remainder($chunk, $eccLength);
                $longest = $group[1] > $longest ? $group[1] : $longest;
            }
        }

        $result = [];

        for ($index = 0; $index < $longest; $index++){
            foreach ($data as $block){
                if (isset($block[$index])){
                    $result[] = $block[$index];
                }
            }
        }

        for ($index = 0; $index < $eccLength; $index++){
            foreach ($ecc as $block){
                $result[] = $block[$index];
            }
        }

        return $result;
    }

// Reed-Solomon over GF(256). Multiplication is done the long way instead of// through log tables, which is slower and impossible to get subtly wrong.
function QrCode_multiply(int $x, int $y)
{
        $z = 0;

        for ($i = 7; $i >= 0; $i--){
            $z = ($z << 1) ^ ((($z >> 7) & 1) * 0x11D);
            $z ^= ((($y >> $i) & 1) * $x);
            $z &= 0xFF;
        }

        return $z;
    }

function QrCode_divisor(int $degree)
{
        $divisor = array_fill(0, $degree, 0);
        $divisor[$degree - 1] = 1;
        $root = 1;

        for ($i = 0; $i < $degree; $i++){
            for ($j = 0; $j < $degree; $j++){
                $divisor[$j] = QrCode_multiply($divisor[$j], $root);
                if ($j + 1 < $degree){
                    $divisor[$j] ^= $divisor[$j + 1];
                }
            }

            $root = QrCode_multiply($root, 0x02);
        }

        return $divisor;
    }

function QrCode_remainder(array $data, int $degree)
{
        $divisor = QrCode_divisor($degree);
        $remainder = array_fill(0, $degree, 0);

        foreach ($data as $byte){
            $factor = ($byte ^ $remainder[0]) & 0xFF;
            array_shift($remainder);
            $remainder[] = 0;

            for ($i = 0; $i < $degree; $i++){
                $remainder[$i] ^= QrCode_multiply($divisor[$i], $factor);
            }
        }

        return $remainder;
    }

// Everything a scanner looks for before it reads a single bit: the three// corners, the timing lines between them, the alignment squares, and the// space kept clear for the format and version information.
function QrCode_drawPatterns(array &$modules, array &$reserved, int $version, int $size)
{
        for ($i = 0; $i < $size; $i++){
            QrCode_place($modules, $reserved, 6, $i, $i % 2 == 0 ? 1 : 0);
            QrCode_place($modules, $reserved, $i, 6, $i % 2 == 0 ? 1 : 0);
        }

        QrCode_drawFinder($modules, $reserved, 3, 3, $size);
        QrCode_drawFinder($modules, $reserved, 3, $size - 4, $size);
        QrCode_drawFinder($modules, $reserved, $size - 4, 3, $size);

        $centres = QrCode_alignmentCentres($version, $size);
        $count = count($centres);

        for ($i = 0; $i < $count; $i++){
            for ($j = 0; $j < $count; $j++){
                // The three corners already carry a finder pattern.
                if (($i == 0 && $j == 0) || ($i == 0 && $j == $count - 1) || ($i == $count - 1 && $j == 0)){
                    continue;
                }

                QrCode_drawAlignment($modules, $reserved, $centres[$i], $centres[$j]);
            }
        }

        foreach (QrCode_formatPositions($size) as $positions){
            foreach ($positions as $position){
                $reserved[$position[0]][$position[1]] = 1;
            }
        }

        QrCode_place($modules, $reserved, $size - 8, 8, 1);

        // From version 7 the code is big enough that the version has to be
        // written down twice rather than counted off the timing pattern.
        if ($version >= 7){
            $bits = $version;
            for ($i = 0; $i < 12; $i++){
                $bits = ($bits << 1) ^ ((($bits >> 11) & 1) * 0x1F25);
            }
            $bits = ($version << 12) | ($bits & 0xFFF);

            for ($i = 0; $i < 18; $i++){
                $bit = ($bits >> $i) & 1;
                $a = $size - 11 + $i % 3;
                $b = intdiv($i, 3);
                QrCode_place($modules, $reserved, $b, $a, $bit);
                QrCode_place($modules, $reserved, $a, $b, $bit);
            }
        }
    }

function QrCode_place(array &$modules, array &$reserved, int $row, int $col, int $value)
{
        $modules[$row][$col] = $value;
        $reserved[$row][$col] = 1;
    }

function QrCode_drawFinder(array &$modules, array &$reserved, int $row, int $col, int $size)
{
        for ($dy = -4; $dy <= 4; $dy++){
            for ($dx = -4; $dx <= 4; $dx++){
                $y = $row + $dy;
                $x = $col + $dx;

                if ($y < 0 || $y >= $size || $x < 0 || $x >= $size){
                    continue;
                }

                // Rings, counted outward from the centre. The fifth ring is the
                // separator that keeps the pattern away from the data.
                $ring = max(abs($dy), abs($dx));
                QrCode_place($modules, $reserved, $y, $x, ($ring == 2 || $ring == 4) ? 0 : 1);
            }
        }
    }

function QrCode_drawAlignment(array &$modules, array &$reserved, int $row, int $col)
{
        for ($dy = -2; $dy <= 2; $dy++){
            for ($dx = -2; $dx <= 2; $dx++){
                $ring = max(abs($dy), abs($dx));
                QrCode_place($modules, $reserved, $row + $dy, $col + $dx, $ring == 1 ? 0 : 1);
            }
        }
    }

function QrCode_alignmentCentres(int $version, int $size)
{
        if ($version == 1){
            return [];
        }

        $count = intdiv($version, 7) + 2;
        $step = intdiv($version * 4 + $count * 2 + 1, $count * 2 - 2) * 2;

        $centres = array_fill(0, $count, 0);
        $centres[0] = 6;
        $position = $size - 7;

        for ($i = $count - 1; $i >= 1; $i--){
            $centres[$i] = $position;
            $position -= $step;
        }

        return $centres;
    }

// Two modules wide, snaking up and down the code from the bottom right and// stepping over the vertical timing line.
function QrCode_placeCodewords(array &$modules, array &$reserved, array $codewords, int $size)
{
        $bit = 0;
        $total = count($codewords) * 8;

        for ($right = $size - 1; $right >= 1; $right -= 2){
            if ($right == 6){
                $right = 5;
            }

            for ($vertical = 0; $vertical < $size; $vertical++){
                for ($column = 0; $column < 2; $column++){
                    $x = $right - $column;
                    $upward = (($right + 1) & 2) == 0;
                    $y = $upward ? $size - 1 - $vertical : $vertical;

                    if ($reserved[$y][$x] == 1 || $bit >= $total){
                        continue;
                    }

                    $modules[$y][$x] = ($codewords[$bit >> 3] >> (7 - ($bit & 7))) & 1;
                    $bit++;
                }
            }
        }
    }

function QrCode_applyMask(array &$modules, array $reserved, int $mask, int $size)
{
        for ($row = 0; $row < $size; $row++){
            for ($col = 0; $col < $size; $col++){
                if ($reserved[$row][$col] == 1){
                    continue;
                }

                if (QrCode_masked($mask, $row, $col)){
                    $modules[$row][$col] ^= 1;
                }
            }
        }
    }

function QrCode_masked(int $mask, int $row, int $col)
{
        switch ($mask){
            case 0: return ($row + $col) % 2 == 0;
            case 1: return $row % 2 == 0;
            case 2: return $col % 3 == 0;
            case 3: return ($row + $col) % 3 == 0;
            case 4: return (intdiv($row, 2) + intdiv($col, 3)) % 2 == 0;
            case 5: return ($row * $col) % 2 + ($row * $col) % 3 == 0;
            case 6: return (($row * $col) % 2 + ($row * $col) % 3) % 2 == 0;
            case 7: return ((($row + $col) % 2) + ($row * $col) % 3) % 2 == 0;
        }

        throw new Exception("{$mask} is not a QR mask");
    }

function QrCode_formatPositions(int $size)
{
        $positions = [];

        for ($i = 0; $i <= 5; $i++){
            $positions[$i] = [[$i, 8]];
        }

        $positions[6] = [[7, 8]];
        $positions[7] = [[8, 8]];
        $positions[8] = [[8, 7]];

        for ($i = 9; $i < 15; $i++){
            $positions[$i] = [[8, 14 - $i]];
        }

        for ($i = 0; $i < 8; $i++){
            $positions[$i][] = [8, $size - 1 - $i];
        }

        for ($i = 8; $i < 15; $i++){
            $positions[$i][] = [$size - 15 + $i, 8];
        }

        return $positions;
    }

// Fifteen bits: the level, the mask, and a BCH remainder, all flipped// against a fixed pattern so a blank run of modules cannot read as valid.
function QrCode_drawFormat(array &$modules, string $level, int $mask, int $size)
{
    global $QrCode_levelBits;

        $data = ($QrCode_levelBits[$level] << 3) | $mask;
        $remainder = $data;

        for ($i = 0; $i < 10; $i++){
            $remainder = ($remainder << 1) ^ ((($remainder >> 9) & 1) * 0x537);
        }

        $bits = ((($data << 10) | ($remainder & 0x3FF)) ^ 0x5412) & 0x7FFF;

        foreach (QrCode_formatPositions($size) as $index => $positions){
            $bit = ($bits >> $index) & 1;
            foreach ($positions as $position){
                $modules[$position[0]][$position[1]] = $bit;
            }
        }
    }

// The specification's four complaints about a finished code, added up. A// lower total is a code a scanner has an easier time with.
function QrCode_penalty(array $modules, int $size)
{
        $score = 0;
        $dark = 0;

        for ($row = 0; $row < $size; $row++){
            for ($col = 0; $col < $size; $col++){
                $dark += $modules[$row][$col];
            }
        }

        $lines = [];
        for ($row = 0; $row < $size; $row++){
            $lines[] = $modules[$row];
        }
        for ($col = 0; $col < $size; $col++){
            $line = [];
            for ($row = 0; $row < $size; $row++){
                $line[] = $modules[$row][$col];
            }
            $lines[] = $line;
        }

        $finder = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
        $reversed = array_reverse($finder);

        foreach ($lines as $line){
            // Rule one: any run of five or more.
            $run = 1;
            for ($i = 1; $i < $size; $i++){
                if ($line[$i] == $line[$i - 1]){
                    $run++;
                    continue;
                }

                if ($run >= 5){
                    $score += 3 + ($run - 5);
                }

                $run = 1;
            }
            if ($run >= 5){
                $score += 3 + ($run - 5);
            }

            // Rule three: anything that could be mistaken for a corner.
            for ($i = 0; $i + 11 <= $size; $i++){
                $window = array_slice($line, $i, 11);
                if ($window === $finder || $window === $reversed){
                    $score += 40;
                }
            }
        }

        // Rule two: solid two by two squares.
        for ($row = 0; $row + 1 < $size; $row++){
            for ($col = 0; $col + 1 < $size; $col++){
                $value = $modules[$row][$col];
                if ($value == $modules[$row][$col + 1] && $value == $modules[$row + 1][$col] && $value == $modules[$row + 1][$col + 1]){
                    $score += 3;
                }
            }
        }

        // Rule four: how far the balance of dark to light strays from even.
        $total = $size * $size;
        $score += (intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1) * 10;

        return $score;
    }

// Scalable, so the same code is readable in a card on the wallet page and// on a printout, and cheap enough to inline in a page.
function QrCode_svg(string $text, string $level = 'M', int $scale = 6, int $margin = 4)
{
        $code = QrCode_matrix($text, $level);
        $scale = $scale > 0 ? $scale : 6;
        $margin = $margin < 0 ? 0 : $margin;
        $span = ($code['size'] + $margin * 2) * $scale;

        $path = '';
        for ($row = 0; $row < $code['size']; $row++){
            for ($col = 0; $col < $code['size']; $col++){
                if ($code['modules'][$row][$col] != 1){
                    continue;
                }

                $x = ($col + $margin) * $scale;
                $y = ($row + $margin) * $scale;
                $path .= "M{$x} {$y}h{$scale}v{$scale}h-{$scale}z";
            }
        }

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $span . '" height="' . $span . '"'
            . ' viewBox="0 0 ' . $span . ' ' . $span . '" shape-rendering="crispEdges" role="img">'
            . '<rect width="' . $span . '" height="' . $span . '" fill="#ffffff"/>'
            . '<path d="' . $path . '" fill="#000000"/>'
            . '</svg>';
    }

// For the phones and scanners that would rather be handed an image file.
function QrCode_png(string $text, string $level = 'M', int $scale = 6, int $margin = 4)
{
        if (!function_exists('imagecreate')){
            throw new Exception("This server cannot draw images");
        }

        $code = QrCode_matrix($text, $level);
        $scale = $scale > 0 ? $scale : 6;
        $margin = $margin < 0 ? 0 : $margin;
        $span = ($code['size'] + $margin * 2) * $scale;

        $image = imagecreate($span, $span);
        $light = imagecolorallocate($image, 255, 255, 255);
        $ink = imagecolorallocate($image, 0, 0, 0);
        imagefilledrectangle($image, 0, 0, $span - 1, $span - 1, $light);

        for ($row = 0; $row < $code['size']; $row++){
            for ($col = 0; $col < $code['size']; $col++){
                if ($code['modules'][$row][$col] != 1){
                    continue;
                }

                $x = ($col + $margin) * $scale;
                $y = ($row + $margin) * $scale;
                imagefilledrectangle($image, $x, $y, $x + $scale - 1, $y + $scale - 1, $ink);
            }
        }

        ob_start();
        imagepng($image);

        return ob_get_clean();
    }

