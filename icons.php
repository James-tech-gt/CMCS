<?php

function cmcs_icon(string $name, string $class = '', array $attrs = []): string
{
    static $icons = [
        'announcement' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M3 11.5 14 6v12L3 12.5z"/>',
                '<path d="M14 8h3a4 4 0 0 1 0 8h-3"/>',
                '<path d="M7 13.5 9 19h3"/>',
            ],
        ],
        'attendance' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="6" y="4" width="12" height="16" rx="2"/>',
                '<path d="M9 2v4M15 2v4M9 11l2 2 4-4M9 17h6"/>',
            ],
        ],
        'bank' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M3 10 12 5l9 5"/>',
                '<path d="M5 10v7M9 10v7M15 10v7M19 10v7"/>',
                '<path d="M3 19h18"/>',
            ],
        ],
        'bell' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M6 9a6 6 0 1 1 12 0c0 6 2 7 2 7H4s2-1 2-7"/>',
                '<path d="M10 20a2 2 0 0 0 4 0"/>',
            ],
        ],
        'book-open' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 7a4 4 0 0 0-4-2H5a2 2 0 0 0-2 2v10a2 2 0 0 1 2-2h3a4 4 0 0 1 4 2"/>',
                '<path d="M12 7a4 4 0 0 1 4-2h3a2 2 0 0 1 2 2v10a2 2 0 0 0-2-2h-3a4 4 0 0 0-4 2"/>',
            ],
        ],
        'calendar' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="3" y="4" width="18" height="17" rx="2"/>',
                '<path d="M8 2v4M16 2v4M3 10h18"/>',
            ],
        ],
        'camera' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 8h3l2-2h6l2 2h3a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Z"/>',
                '<circle cx="12" cy="13" r="3.5"/>',
            ],
        ],
        'chart' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 19h16"/>',
                '<path d="M7 16v-5M12 16V7M17 16v-8"/>',
            ],
        ],
        'check-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="12" r="9"/>',
                '<path d="m8.5 12 2.5 2.5 4.5-5"/>',
            ],
        ],
        'church' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 2v4M10.5 4h3"/>',
                '<path d="M5 10 12 5l7 5v10H5Z"/>',
                '<path d="M10 20v-5h4v5"/>',
            ],
        ],
        'clock' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="12" r="9"/>',
                '<path d="M12 7v5l3 2"/>',
            ],
        ],
        'dashboard' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="3" y="3" width="8" height="8" rx="2"/>',
                '<rect x="13" y="3" width="8" height="5" rx="2"/>',
                '<rect x="13" y="10" width="8" height="11" rx="2"/>',
                '<rect x="3" y="13" width="8" height="8" rx="2"/>',
            ],
        ],
        'delete' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 7h16"/>',
                '<path d="M9 7V4h6v3"/>',
                '<path d="M7 7l1 13h8l1-13"/>',
                '<path d="M10 11v5M14 11v5"/>',
            ],
        ],
        'edit' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 20h4l10-10-4-4L4 16v4Z"/>',
                '<path d="m12 6 4 4"/>',
            ],
        ],
        'eye' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/>',
                '<circle cx="12" cy="12" r="3"/>',
            ],
        ],
        'file-text' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8Z"/>',
                '<path d="M14 3v5h5M9 13h6M9 17h6M9 9h2"/>',
            ],
        ],
        'gift' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M20 12v8H4v-8"/>',
                '<path d="M2 7h20v5H2z"/>',
                '<path d="M12 7v13"/>',
                '<path d="M12 7H8.5a2.5 2.5 0 1 1 0-5c2.2 0 3.5 2.6 3.5 5Z"/>',
                '<path d="M12 7h3.5a2.5 2.5 0 1 0 0-5C13.3 2 12 4.6 12 7Z"/>',
            ],
        ],
        'logout' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M9 5H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h4"/>',
                '<path d="M16 17l5-5-5-5"/>',
                '<path d="M21 12H9"/>',
            ],
        ],
        'map-pin' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 21s-6-4.5-6-10a6 6 0 1 1 12 0c0 5.5-6 10-6 10Z"/>',
                '<circle cx="12" cy="11" r="2"/>',
            ],
        ],
        'key' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="8" cy="14" r="4"/>',
                '<path d="M12 14h9M17 14v-2M20 14v-2"/>',
            ],
        ],
        'lock' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="5" y="11" width="14" height="10" rx="2"/>',
                '<path d="M8 11V8a4 4 0 1 1 8 0v3"/>',
            ],
        ],
        'menu' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 7h16M4 12h16M4 17h16"/>',
            ],
        ],
        'money' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="3" y="6" width="18" height="12" rx="2"/>',
                '<circle cx="12" cy="12" r="2.5"/>',
                '<path d="M7 10h.01M17 14h.01"/>',
            ],
        ],
        'plus-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="12" r="9"/>',
                '<path d="M12 8v8M8 12h8"/>',
            ],
        ],
        'qr' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4z"/>',
                '<path d="M15 15h2v2h-2zM19 15h1v1h-1zM15 19h1v1h-1zM18 18h2v2h-2z"/>',
            ],
        ],
        'scan' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<rect x="7" y="2.5" width="10" height="19" rx="2"/>',
                '<path d="M10 5h4M9 18h6"/>',
                '<path d="M3 8V6a2 2 0 0 1 2-2h2M21 8V6a2 2 0 0 0-2-2h-2M3 16v2a2 2 0 0 0 2 2h2M21 16v2a2 2 0 0 1-2 2h-2"/>',
            ],
        ],
        'search' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="11" cy="11" r="6"/>',
                '<path d="m20 20-4.2-4.2"/>',
            ],
        ],
        'sparkles' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="m12 3 1.5 3.5L17 8l-3.5 1.5L12 13l-1.5-3.5L7 8l3.5-1.5L12 3Z"/>',
                '<path d="m18.5 14 1 2.5 2.5 1-2.5 1-1 2.5-1-2.5-2.5-1 2.5-1 1-2.5Z"/>',
                '<path d="m5.5 14 .8 1.8L8 16.5l-1.7.7-.8 1.8-.8-1.8L3 16.5l1.7-.7.8-1.8Z"/>',
            ],
        ],
        'sunrise' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M4 19h16"/>',
                '<path d="M7 16a5 5 0 0 1 10 0"/>',
                '<path d="M12 5v3M5.5 10.5 7.5 12M18.5 10.5 16.5 12"/>',
            ],
        ],
        'shield-check' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M12 3 5 6v5c0 5 3.4 8.5 7 10 3.6-1.5 7-5 7-10V6Z"/>',
                '<path d="m9.5 12 1.8 1.8 3.7-4"/>',
            ],
        ],
        'user' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="8" r="4"/>',
                '<path d="M5 20a7 7 0 0 1 14 0"/>',
            ],
        ],
        'users' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="9" cy="8.5" r="3.5"/>',
                '<circle cx="16.5" cy="9.5" r="2.5"/>',
                '<path d="M3.5 20a6 6 0 0 1 11 0"/>',
                '<path d="M14 19a4.5 4.5 0 0 1 6.5 0"/>',
            ],
        ],
        'x-circle' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<circle cx="12" cy="12" r="9"/>',
                '<path d="m9 9 6 6M15 9l-6 6"/>',
            ],
        ],
        'zap' => [
            'viewBox' => '0 0 24 24',
            'paths' => [
                '<path d="M13 2 5 13h5l-1 9 8-11h-5l1-9Z"/>',
            ],
        ],
    ];

    if (!isset($icons[$name])) {
        return '';
    }

    $attributes = array_merge(
        [
            'class' => trim('cmcs-icon ' . $class),
            'viewBox' => $icons[$name]['viewBox'],
            'fill' => 'none',
            'xmlns' => 'http://www.w3.org/2000/svg',
            'aria-hidden' => 'true',
            'focusable' => 'false',
        ],
        $attrs
    );

    $attribute_string = '';
    foreach ($attributes as $attribute => $value) {
        if ($value === null || $value === '') {
            continue;
        }

        $attribute_string .= ' ' . htmlspecialchars($attribute, ENT_QUOTES, 'UTF-8') .
            '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
    }

    return '<svg' . $attribute_string . '>' . implode('', $icons[$name]['paths']) . '</svg>';
}
