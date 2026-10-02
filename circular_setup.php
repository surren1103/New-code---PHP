<?PHP
// Compatibility entry point: the "Setup" menu item (basic_admin_menu_tb id
// 342) links to this exact filename, but the working implementation lives
// in circular_setup_v1.php. Delegating here rather than duplicating it -
// verified safe because circular_setup_v1.php never hardcodes its own
// filename (no self-referential redirects, no action= on its <form>, no
// basename()/SCRIPT_NAME checks), and PHP_SELF/REQUEST_URI (used by
// header.php's reload link, sidebar.php's $url_ref, and the form's default
// submit-to-current-URL behavior) all resolve to the actually-requested
// script - this file - whether or not the real logic is included from
// elsewhere. Confirmed empirically before adding this file.
require __DIR__ . '/circular_setup_v1.php';
