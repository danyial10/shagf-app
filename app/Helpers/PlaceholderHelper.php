<?php

namespace App\Helpers;

class PlaceholderHelper
{
    public static function replacePlaceholders($template, $variables) {
        return preg_replace_callback('/\{(\w+)\}/', function ($matches) use ($variables) {
            return isset($variables[$matches[0]]) ? $variables[$matches[0]] : $matches[0];
        }, $template);
    }
}