<?PHP
/*
 * Staff Help (web page: staff/help.php). READ ONLY. Same source as the web page - the HTML saved by the administrator in pages_tb (id=1) -
 * and the same right (help.php), but returned as safe text blocks (see _help.php), never as HTML.
 */
require __DIR__ . '/_bootstrap.php';
require __DIR__ . '/_help.php';
api_staff_me();
api_require_staff_page('help.php');
$rows = api_rows('SELECT page_title, page_content, updated_dt FROM pages_tb WHERE id=1 LIMIT 1');
$row = $rows ? $rows[0] : array('page_title' => '', 'page_content' => '', 'updated_dt' => '');
$updated = ($row['updated_dt'] && strpos((string)$row['updated_dt'], '0000') !== 0) ? (string)$row['updated_dt'] : null;
api_out(array('ok' => true, 'title' => trim((string)$row['page_title']) !== '' ? trim((string)$row['page_title']) : 'Help',
    'blocks' => cis_help_blocks(stripslashes((string)$row['page_content'])), 'updated' => $updated));
