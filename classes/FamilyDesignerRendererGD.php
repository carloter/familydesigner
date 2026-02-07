<?php

class FamilyDesignerRendererGD
{
    public static function renderPreview($idCart, $configJson)
    {
        self::renderImage(
            _PS_IMG_DIR_ . 'familydesigner/cart/' . (int)$idCart . '/preview.png',
            $configJson,
            1800,
            2160
        );
    }

    public static function renderFinal($idOrder, $configJson)
    {
        self::renderImage(
            _PS_IMG_DIR_ . 'familydesigner/orders/' . (int)$idOrder . '/final.png',
            $configJson,
            4500,
            5400
        );
    }

    private static function renderImage($outputPath, $configJson, $width, $height)
    {
        if (!$configJson) return;

        $config = json_decode($configJson, true);
        if (!is_array($config)) return;

        $theme = isset($config['theme']) ? (string)$config['theme'] : 'fantasy01';
        $theme = preg_replace('/[^a-zA-Z0-9_\-]/', '', $theme);
        if ($theme === '') $theme = 'fantasy01';

        $themePath = dirname(__FILE__) . '/../assets/themes/' . $theme;

        // Crear carpeta destino
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        // Canvas transparente
        $img = imagecreatetruecolor($width, $height);
        imagesavealpha($img, true);
        $transparent = imagecolorallocatealpha($img, 0, 0, 0, 127);
        imagefill($img, 0, 0, $transparent);

        // Escalas respecto al canvas de referencia (4500x5400)
        $sx = $width / 4500;
        $sy = $height / 5400;

        // Cargar PNGs
        $dad     = self::loadPng($themePath . '/dad/dad_base.png');
        $boy     = self::loadPng($themePath . '/kids/boy_base.png');
        $girl    = self::loadPng($themePath . '/kids/girl_base.png');
        $product = self::loadPng($themePath . '/ui/product_mock.png');

        // Fuentes
        $titleFont = $themePath . '/fonts/title.ttf';
        $nameFont  = $themePath . '/fonts/name.ttf';
        $hasTitleFont = file_exists($titleFont) && filesize($titleFont) > 0;
        $hasNameFont  = file_exists($nameFont) && filesize($nameFont) > 0;

        $textColor = imagecolorallocate($img, 90, 62, 43); // #5a3e2b

        // Producto base
        if ($product) {
            imagecopyresampled(
                $img, $product,
                0, 0, 0, 0,
                $width, $height,
                imagesx($product), imagesy($product)
            );
        }

        // Texto superior (top_text) — Bug #5 fix
        $topText = isset($config['top_text']) ? trim($config['top_text']) : '';
        if ($topText !== '') {
            $fontSize = (int)(72 * $sy);
            if ($hasTitleFont) {
                $bbox = imagettfbbox($fontSize, 0, $titleFont, $topText);
                $textWidth = abs($bbox[2] - $bbox[0]);
                $tx = (int)(($width - $textWidth) / 2);
                $ty = (int)($height * 0.07);
                imagettftext($img, $fontSize, 0, $tx, $ty, $textColor, $titleFont, $topText);
            } else {
                // Fallback sin fuente TTF
                $fw = imagefontwidth(5) * strlen($topText);
                $tx = (int)(($width - $fw) / 2);
                $ty = (int)($height * 0.05);
                imagestring($img, 5, $tx, $ty, $topText, $textColor);
            }
        }

        // Padre
        if ($dad) {
            self::drawFeet($img, $dad, (int)(2250 * $sx), (int)(3900 * $sy), $sx, $sy);
        }

        // Hijos (máx 5)
        $positions = [
            ['x' => 1950, 'y' => 4050],
            ['x' => 2650, 'y' => 4050],
            ['x' => 1650, 'y' => 4050],
            ['x' => 2950, 'y' => 4050],
            ['x' => 1350, 'y' => 4050],
        ];

        $kidsCount = min(5, max(0, (int)($config['kids_count'] ?? 0)));

        for ($i = 0; $i < $kidsCount; $i++) {
            $type = ($config['kids_type'][$i] ?? 'boy') === 'girl' ? 'girl' : 'boy';
            $kidImg = $type === 'girl' ? $girl : $boy;

            $px = (int)($positions[$i]['x'] * $sx);
            $py = (int)($positions[$i]['y'] * $sy);

            if ($kidImg) {
                self::drawFeet($img, $kidImg, $px, $py, $sx, $sy);

                // Nombre del hijo debajo del personaje — Bug #5 fix
                $kidName = isset($config['kids_name'][$i]) ? trim($config['kids_name'][$i]) : '';
                if ($kidName !== '') {
                    $nameFontSize = (int)(48 * $sy);
                    if ($hasNameFont) {
                        $bbox = imagettfbbox($nameFontSize, 0, $nameFont, $kidName);
                        $nw = abs($bbox[2] - $bbox[0]);
                        $nx = (int)($px - $nw / 2);
                        $ny = (int)($py + 20 * $sy);
                        imagettftext($img, $nameFontSize, 0, $nx, $ny, $textColor, $nameFont, $kidName);
                    } else {
                        $fw = imagefontwidth(4) * strlen($kidName);
                        $nx = (int)($px - $fw / 2);
                        $ny = (int)($py + 10 * $sy);
                        imagestring($img, 4, $nx, $ny, $kidName, $textColor);
                    }
                }
            }
        }

        imagepng($img, $outputPath);
        imagedestroy($img);
    }

    private static function loadPng($path)
    {
        if (!file_exists($path)) return null;
        $img = imagecreatefrompng($path);
        imagesavealpha($img, true);
        return $img;
    }

    /**
     * Dibuja una imagen centrada horizontalmente con los pies en ($feetX, $feetY),
     * escalando al tamaño correcto para el canvas de salida.
     * Bug #4 fix: usa imagecopyresampled en vez de imagecopy.
     */
    private static function drawFeet($canvas, $img, $feetX, $feetY, $sx, $sy)
    {
        $origW = imagesx($img);
        $origH = imagesy($img);

        // Escalar el personaje al canvas de salida
        // Factor 0.22 es el mismo que usa el canvas JS del cliente
        $scale = 0.22;
        $dstW = (int)($origW * $scale * $sx);
        $dstH = (int)($origH * $scale * $sy);

        $x = (int)($feetX - $dstW / 2);
        $y = (int)($feetY - $dstH);

        imagecopyresampled(
            $canvas, $img,
            $x, $y, 0, 0,
            $dstW, $dstH, $origW, $origH
        );
    }
}
