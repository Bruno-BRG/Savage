@props(['name'])
@php
// Ícones 24×24 em traço. Para criar um novo, acrescente o caminho SVG aqui.
$paths = [
    'logo' => '<path d="M12 2l2.6 6.2 6.7.6-5.1 4.4 1.6 6.6L12 16.3 6.2 19.8l1.6-6.6L2.7 8.8l6.7-.6z"/>',
    'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
    'dice' => '<path d="M12 2.5l8.5 4.9v9.2L12 21.5l-8.5-4.9V7.4z"/><path d="M12 7.3l4.3 7.4H7.7z"/>',
    'eye' => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3.1"/>',
    'book' => '<path d="M3.8 5.6c0-.9.7-1.6 1.6-1.6H11v16H5.4c-.9 0-1.6-.7-1.6-1.6z"/><path d="M20.2 5.6c0-.9-.7-1.6-1.6-1.6H13v16h5.6c.9 0 1.6-.7 1.6-1.6z"/>',
    'pen' => '<path d="M4 20.5l1.1-4.2L17.2 4.2a2.2 2.2 0 013.1 3.1L8.2 19.4z"/><path d="M14.8 6.6l2.6 2.6"/>',
    'table' => '<rect x="3.5" y="4.5" width="17" height="15" rx="1.5"/><path d="M3.5 9.5h17M3.5 14.5h17M9.5 4.5v15"/>',
    'sword' => '<path d="M14.5 3.5h6v6L10 20l-3-3z"/><path d="M5 14l5 5M3.5 20.5l3-3"/>',
    'user' => '<circle cx="12" cy="8" r="3.6"/><path d="M4.8 20.5c0-4.1 3.1-6.8 7.2-6.8s7.2 2.7 7.2 6.8"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
    'chev' => '<path d="M6 9l6 6 6-6"/>',
    'download' => '<path d="M12 3.8v11.2"/><path d="M7.4 10.6L12 15.2l4.6-4.6"/><path d="M4.8 19.8h14.4"/>',
    'upload' => '<path d="M12 15.2V4"/><path d="M7.4 8.6L12 4l4.6 4.6"/><path d="M4.8 19.8h14.4"/>',
    'home' => '<path d="M3.5 11L12 4l8.5 7"/><path d="M5.5 9.5V20h13V9.5"/>',
    'cards' => '<rect x="3.5" y="5" width="11" height="15" rx="1.5"/><path d="M14.5 7.5l4.8 1.2a1.5 1.5 0 011.1 1.8l-2.6 10.2"/>',
    'bolt' => '<path d="M13.2 2.5L5 13.6h6l-1.1 7.9 8.2-11.1h-6z"/>',
    'trash' => '<path d="M4.5 7h15M9.5 7V4.5h5V7M6.5 7l1 13h9l1-13"/>',
    'print' => '<path d="M7 9V3.5h10V9"/><rect x="3.5" y="9" width="17" height="7.5" rx="1.5"/><path d="M7 14h10v6.5H7z"/>',
    'copy' => '<rect x="8" y="8" width="12" height="12" rx="1.5"/><path d="M16 8V5.5A1.5 1.5 0 0014.5 4h-9A1.5 1.5 0 004 5.5v9A1.5 1.5 0 005.5 16H8"/>',
    'skull' => '<path d="M12 3.2c-4.5 0-7.6 3-7.6 7.1 0 2.5 1.1 4.1 2.6 5.1v3.4h2.2v-2h1.5v2h2.6v-2H15v2h2.2v-3.4c1.5-1 2.6-2.6 2.6-5.1 0-4.1-3.1-7.1-7.8-7.1z"/><circle cx="9" cy="11" r="1.4"/><circle cx="15" cy="11" r="1.4"/>',
    'brush' => '<path d="M18.5 3.5l2 2L11 15l-2.6-.6L8 11.8z"/><path d="M8 14.4c-2.4.2-3.8 1.5-3.8 3.8 0 1 .8 1.8 1.8 1.8 2.6 0 3.8-2 3.8-3.8"/>',
];
@endphp
<svg {{ $attributes->merge(['class' => 'ico']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] ?? '' !!}</svg>
