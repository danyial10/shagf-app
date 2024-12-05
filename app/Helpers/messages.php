<?php

function getTranslation($key, $language, $placeholders = [])
{
    $column = $language == 'ar' ? 'translation_ar' : 'translation_en';

    // Fetch the translation from the database
    $translation = DB::table('sms_customize')
        ->where('key', $key)
        ->value($column);

    if (!$translation) {
        return $key; // Fallback to the key if translation not found
    }

    // Replace placeholders with actual values
    foreach ($placeholders as $placeholder => $value) {
        $translation = str_replace("{" . $placeholder . "}", $value, $translation);
    }

    return $translation;
}


?>