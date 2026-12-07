<?php

namespace App\View\Components;

use Illuminate\View\Component;

/**
 * <x-icon name="solar:widget-2-linear" class="size-5" />
 * Menampilkan ikon sebagai SVG inline dari resources/icons.json
 * (dibuat oleh scripts/build-icons.mjs). Tidak ada request ke internet.
 */
class Icon extends Component
{
    private static ?array $icons = null;

    public function __construct(public string $name, public string $class = 'size-5') {}

    public static function svg(string $name): ?array
    {
        if (self::$icons === null) {
            $path = resource_path('icons.json');
            self::$icons = is_file($path) ? (json_decode(file_get_contents($path), true) ?: []) : [];
        }

        return self::$icons[$name] ?? null;
    }

    public function render(): string
    {
        $icon = self::svg($this->name);
        if (! $icon) {
            return '';
        }

        // Isi SVG berasal dari paket ikon resmi (bukan input pengguna), jadi aman ditampilkan apa adanya.
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="'.e($icon['viewBox']).'" class="'
            .e($this->class).' shrink-0" aria-hidden="true" focusable="false">'.$icon['body'].'</svg>';
    }
}
