<?php
function icon($name)
{
    $icons = [
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'request' => '<path d="M7 3h7l4 4v14H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',
        'star' => '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2L12 17.3l-5.6 2.9 1.1-6.2L3 9.6l6.2-.9L12 3Z"/>',
        'folder' => '<path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/><path d="M3 10h18"/>',
        'tool' => '<path d="M14.7 6.3a5 5 0 0 0-6.4 6.4L3 18l3 3 5.3-5.3a5 5 0 0 0 6.4-6.4L14 13l-3-3 3.7-3.7Z"/>',
        'cube' => '<path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="M3 8v9l9 5 9-5V8M12 13v9"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM20 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/>',
        'chart' => '<path d="M3 3v18h18M8 15l4-4 4 3 5-7"/>',
        'snow' => '<path d="M12 2v20M4.93 6l14.14 12M4.93 18 19.07 6M8 4l4 2 4-2M8 20l4-2 4 2M3 10l4 2-4 2M21 10l-4 2 4 2"/>',
        'home-repair' => '<path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2h-4v-6H9v6H5a2 2 0 0 1-2-2v-9Z"/><path d="m13 8-3 5h3l-2 4 5-6h-3l1-3Z" fill="currentColor" stroke="none"/>',
        'arrow' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'message' => '<path d="M21 11.5a8.5 8.5 0 0 1-8.5 8.5H6l-3 2v-6a8.5 8.5 0 1 1 18-4.5Z"/><path d="M8 11h8M8 15h5"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'lightbulb' => '<path d="M9 18h6M10 22h4M8.2 14.5A7 7 0 1 1 15.8 14.5c-.9.7-1.3 1.5-1.5 2.5h-4.6c-.2-1-.6-1.8-1.5-2.5Z"/><path d="M12 6v3M6.9 9l2.1 1.2M17.1 9 15 10.2"/>',
        'washing-machine' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 8h16M7 5.5h.01M10 5.5h.01"/><circle cx="12" cy="14" r="4"/>',
        'air-conditioner' => '<rect x="3" y="4" width="18" height="9" rx="2"/><path d="M6 8h12M7 17c0 1.2-.5 2-1.5 3M12 16v4M17 17c0 1.2 .5 2 1.5 3"/>',
        'water-heater' => '<rect x="6" y="3" width="12" height="18" rx="3"/><path d="M9 7h6M9 17h6"/><circle cx="12" cy="12" r="2"/>',
        'refrigerator' => '<rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M5 11h14M9 6v2M9 14v3"/>',
        'appliance' => '<path d="M12 3 4 7.5v9L12 21l8-4.5v-9L12 3Z"/><path d="m4.5 7.8 7.5 4.3 7.5-4.3M12 12v8.5M8 5.2l8 4.5"/>',
    ];
    $content = $icons[$name] ?? '';

    return '<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">' . $content . '</svg>';
}
