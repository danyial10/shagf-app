<?php

if (!function_exists('getTranslation')) {
    function getTranslation($key, $language, $placeholders = []) {
        $column = $language === 'ar' ? 'translation_ar' : 'translation';
        $translation = DB::table('sms_customize')
            ->where('key', $key)
            ->value($column);

        if (!$translation) {
            return $key;
        }

        foreach ($placeholders as $placeholder => $value) {
            $translation = str_replace("{" . $placeholder . "}", $value, $translation);
        }

        return $translation;
    }
}

?>
