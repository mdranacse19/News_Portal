<?php

namespace App\Support;

/**
 * Common ISO 639-1 languages with BCP 47 tags, writing direction, ISO 15924
 * script, font stack and CLDR numbering system, used to prefill the
 * "Add language" form.
 */
class LanguagePresets
{
    /**
     * @return list<array{code: string, bcp47: string, name: string, native_name: string, direction: string, script: string, font_stack: string, number_system: string|null}>
     */
    public static function all(): array
    {
        $presets = [
            ['bn', 'bn-BD', 'Bengali', 'বাংলা', 'ltr', 'Beng', 'bengali', 'beng'],
            ['en', 'en-US', 'English', 'English', 'ltr', 'Latn', 'latin', null],
            ['ar', 'ar-SA', 'Arabic', 'العربية', 'rtl', 'Arab', 'arabic', 'arab'],
            ['ur', 'ur-PK', 'Urdu', 'اردو', 'rtl', 'Arab', 'urdu', 'arabext'],
            ['fa', 'fa-IR', 'Persian', 'فارسی', 'rtl', 'Arab', 'arabic', 'arabext'],
            ['he', 'he-IL', 'Hebrew', 'עברית', 'rtl', 'Hebr', 'system', null],
            ['hi', 'hi-IN', 'Hindi', 'हिन्दी', 'ltr', 'Deva', 'devanagari', null],
            ['ne', 'ne-NP', 'Nepali', 'नेपाली', 'ltr', 'Deva', 'devanagari', 'deva'],
            ['ta', 'ta-IN', 'Tamil', 'தமிழ்', 'ltr', 'Taml', 'system', null],
            ['zh', 'zh-CN', 'Chinese (Simplified)', '简体中文', 'ltr', 'Hans', 'cjk', null],
            ['ja', 'ja-JP', 'Japanese', '日本語', 'ltr', 'Jpan', 'cjk', null],
            ['ko', 'ko-KR', 'Korean', '한국어', 'ltr', 'Kore', 'cjk', null],
            ['es', 'es-ES', 'Spanish', 'Español', 'ltr', 'Latn', 'latin', null],
            ['fr', 'fr-FR', 'French', 'Français', 'ltr', 'Latn', 'latin', null],
            ['de', 'de-DE', 'German', 'Deutsch', 'ltr', 'Latn', 'latin', null],
            ['it', 'it-IT', 'Italian', 'Italiano', 'ltr', 'Latn', 'latin', null],
            ['pt', 'pt-BR', 'Portuguese', 'Português', 'ltr', 'Latn', 'latin', null],
            ['ru', 'ru-RU', 'Russian', 'Русский', 'ltr', 'Cyrl', 'latin', null],
            ['tr', 'tr-TR', 'Turkish', 'Türkçe', 'ltr', 'Latn', 'latin', null],
            ['id', 'id-ID', 'Indonesian', 'Bahasa Indonesia', 'ltr', 'Latn', 'latin', null],
            ['ms', 'ms-MY', 'Malay', 'Bahasa Melayu', 'ltr', 'Latn', 'latin', null],
            ['th', 'th-TH', 'Thai', 'ไทย', 'ltr', 'Thai', 'system', null],
            ['vi', 'vi-VN', 'Vietnamese', 'Tiếng Việt', 'ltr', 'Latn', 'latin', null],
            ['sw', 'sw-KE', 'Swahili', 'Kiswahili', 'ltr', 'Latn', 'latin', null],
        ];

        return array_values(array_map(fn (array $preset): array => [
            'code' => $preset[0],
            'bcp47' => $preset[1],
            'name' => $preset[2],
            'native_name' => $preset[3],
            'direction' => $preset[4],
            'script' => $preset[5],
            'font_stack' => $preset[6],
            'number_system' => $preset[7],
        ], $presets));
    }
}
