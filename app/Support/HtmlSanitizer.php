<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(mixed $html): string
    {
        if ($html === null) {
            return '';
        }

        $config = HTMLPurifier_Config::createDefault();
        $cachePath = storage_path('framework/cache/htmlpurifier');

        if (! is_dir($cachePath)) {
            mkdir($cachePath, 0775, true);
        }

        $config->set('Cache.SerializerPath', $cachePath);
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('HTML.Allowed',
            'p,br,strong,b,em,i,u,s,sub,sup,blockquote,pre,code,'
            .'h1,h2,h3,h4,h5,h6,ul,ol,li,a[href|title|target|rel],'
            .'span[class|style],div[class|style],table,thead,tbody,tfoot,tr,th,td,'
            .'img[src|alt|title|width|height],hr'
        );
        $config->set('CSS.AllowedProperties', [
            'color', 'background-color', 'text-align', 'font-weight', 'font-style',
            'text-decoration', 'vertical-align', 'width', 'height',
        ]);
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('AutoFormat.RemoveEmpty', true);

        self::$purifier ??= new HTMLPurifier($config);

        return self::$purifier->purify((string) $html);
    }
}
