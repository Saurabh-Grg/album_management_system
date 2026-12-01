<?php
/**
 * Inline SVG icon helpers (no external icon library needed).
 *
 * ui_icon('albums')        -> <svg> markup, inherits the current text colour
 * ui_initial('Pink Floyd') -> "P"  (first letter for avatar chips)
 */

if (!function_exists('ui_icon')) {
    function ui_icon(string $name, int $size = 20): string
    {
        static $paths = [
            'dashboard'  => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
            'albums'     => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="3"/>',
            'artists'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4.4 3.6-8 8-8s8 3.6 8 8"/>',
            'tracks'     => '<path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/>',
            'genres'     => '<path d="M20.6 13.4l-7.2 7.2a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8z"/><circle cx="7.5" cy="7.5" r="1.2"/>',
            'media'      => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M8 4v16M16 4v16"/>',
            'playlists'  => '<path d="M4 6h11M4 12h11M4 18h7"/><path d="M19 15V6"/><circle cx="17" cy="17" r="2.5"/>',
            'customers'  => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-3.9 3.1-7 7-7s7 3.1 7 7"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 13.6c2.4.8 4 3.1 4 6.4"/>',
            'employees'  => '<rect x="3" y="7" width="18" height="13" rx="2"/><path d="M9 7V5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2M3 13h18"/>',
            'reports'    => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
            'users'      => '<path d="M12 3l8 3v6c0 4.5-3.2 8.2-8 9-4.8-.8-8-4.5-8-9V6l8-3z"/>',
            'activity'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
            'settings'   => '<path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/>',
            'search'     => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>',
            'help'       => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9.2a2.6 2.6 0 1 1 3.6 2.4c-.7.4-1.1 1-1.1 1.8M12 17h.01"/>',
            'plus'       => '<path d="M12 5v14M5 12h14"/>',
            'arrow'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'logout'     => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
            'menu'       => '<path d="M4 6h16M4 12h16M4 18h16"/>',
            'home'       => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>',
            'chart'      => '<path d="M3 3v18h18"/><path d="M7 15l4-5 3 3 5-7"/>',
            'trophy'     => '<path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4z"/><path d="M17 5h3v2a3 3 0 0 1-3 3M7 5H4v2a3 3 0 0 0 3 3"/>',
            'note'       => '<path d="M9 18V5l11-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="17" cy="16" r="3"/>',
            'edit'       => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
            'trash'      => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/><path d="M10 11v5M14 11v5"/>',
            'eye'        => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
            'dot'        => '<circle cx="12" cy="12" r="3"/>',
        ];

        $inner = $paths[$name] ?? $paths['dot'];

        return '<svg class="icon" width="' . $size . '" height="' . $size
            . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' . $inner . '</svg>';
    }
}

if (!function_exists('ui_initial')) {
    function ui_initial(?string $text): string
    {
        $text = trim((string) $text);

        if ($text === '') {
            return '?';
        }

        return function_exists('mb_substr')
            ? mb_strtoupper(mb_substr($text, 0, 1, 'UTF-8'), 'UTF-8')
            : strtoupper($text[0]);
    }
}