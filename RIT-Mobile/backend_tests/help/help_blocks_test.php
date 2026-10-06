<?PHP
/*
 * Unit tests of mobile_api/_help.php (HTML -> safe text blocks). Pure PHP, no database:
 *   php help_blocks_test.php          (inside the local test container, or any PHP with ext-dom)
 */
chdir(__DIR__);
$lib = file_exists('/var/www/html/mobile_api/_help.php') ? '/var/www/html/mobile_api/_help.php' : __DIR__ . '/../../../mobile_api/_help.php';
require $lib;
$pass = 0; $fail = 0;
function t($name, $cond, $detail = '') { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name -> " . (is_string($detail) ? $detail : json_encode($detail)) . "\n"; } }
function txt($blocks) { $o = array(); foreach ($blocks as $b) { $s = ''; foreach ($b['runs'] as $r) $s .= $r['t']; $o[] = $b['type'] . ':' . $s; } return $o; }

// the real content currently stored for the web page
$real = "<p><span style=\"color: #3366ff; font-size: small;\"><strong><em>Password Change</em></strong></span></p>\n<h5>The user can change the password from the option available in profile. It is advisable to change passwords at regular interval for better security.</h5>\n<p><span style=\"font-size: x-small;\"><strong><span style=\"color: #3366ff;\">Mobile Support</span></strong></span></p>\n<h5>This module is also supported in mobile devices like Mobile (Android 4+).</h5>";
$b = cis_help_blocks($real);
t('real content: 4 blocks, bold-only paragraphs become headings, h5 body text stays paragraph', txt($b) === array('heading:Password Change', 'paragraph:The user can change the password from the option available in profile. It is advisable to change passwords at regular interval for better security.', 'heading:Mobile Support', 'paragraph:This module is also supported in mobile devices like Mobile (Android 4+).'), txt($b));
t('real content: the title keeps bold + italic flags', ($b[0]['runs'][0]['b'] ?? false) === true && ($b[0]['runs'][0]['i'] ?? false) === true);
t('empty / whitespace / null -> no blocks', cis_help_blocks('') === array() && cis_help_blocks("  \n ") === array() && cis_help_blocks(null) === array());
t('plain text without tags is one paragraph', txt(cis_help_blocks('Just some text')) === array('paragraph:Just some text'));

// nothing active can get through
$evil = '<p>Hello</p><script>alert(1)</script><style>body{display:none}</style><iframe src="https://evil.example"></iframe><img src="x" onerror="alert(1)"><form action="/x"><input name="a"></form><object data="x"></object><p onclick="x()">Click <b>me</b></p>';
$e = cis_help_blocks($evil);
$all = json_encode($e);
t('script, style, iframe, img, form, object content never appears', !preg_match('/alert|display:none|evil\.example|onerror|onclick|<|action/i', $all), $all);
t('the remaining text is kept', txt($e) === array('paragraph:Hello', 'paragraph:Click me'), txt($e));

// links
$l = cis_help_blocks('<p>See <a href="https://rit.example/docs">the guide</a>, <a href="javascript:alert(1)">bad</a>, <a href="data:text/html,x">data</a>, <a href="//evil.example">proto-relative</a>, <a href="/relative">rel</a>, <a href="mailto:it@rit.example">mail</a> or <a href="tel:+914412345678">call</a>.</p>');
$hrefs = array(); foreach ($l[0]['runs'] as $r) if (isset($r['href'])) $hrefs[$r['t']] = $r['href'];
t('https, mailto and tel links are kept', ($hrefs['the guide'] ?? '') === 'https://rit.example/docs' && ($hrefs['mail'] ?? '') === 'mailto:it@rit.example' && ($hrefs['call'] ?? '') === 'tel:+914412345678', $hrefs);
t('javascript:, data:, protocol-relative and relative links are dropped (text stays)', !isset($hrefs['bad']) && !isset($hrefs['data']) && !isset($hrefs['proto-relative']) && !isset($hrefs['rel']), $hrefs);
t('link text still appears in the block', strpos(json_encode(txt($l)), 'bad') !== false);
t('very long href dropped', cis_help_safe_href('https://x.example/' . str_repeat('a', 600)) === null);
t('href with spaces / control chars dropped', cis_help_safe_href("https://x.example/a b") === null && cis_help_safe_href("https://x.example/\x01") === null);

// structure
$s = txt(cis_help_blocks('<h2>Topics</h2><ul><li>One</li><li>Two <strong>bold</strong></li></ul><ol><li>First</li><li>Second</li></ol><p>Line one<br>Line two</p>'));
t('headings, bullets, numbered items and line breaks', $s === array('heading:Topics', 'bullet:One', 'bullet:Two bold', 'number:First', 'number:Second', "paragraph:Line one\nLine two"), $s);
$o = cis_help_blocks('<ol><li>A</li><li>B</li><li>C</li></ol>');
t('numbered items carry their number', array_column($o, 'n') === array(1, 2, 3), $o);
t('nested divs / spans / tables produce text', txt(cis_help_blocks('<div><div><span>Deep</span></div><table><tr><td>Cell</td></tr></table></div>')) === array('paragraph:Deep', 'paragraph:Cell'), txt(cis_help_blocks('<div><div><span>Deep</span></div><table><tr><td>Cell</td></tr></table></div>')));
t('entities are decoded to text (non-breaking space becomes a normal space), not kept as markup', txt(cis_help_blocks('<p>A &amp; B &lt;tag&gt; &nbsp;C &#8377;100</p>')) === array('paragraph:A & B <tag> C ₹100'), txt(cis_help_blocks('<p>A &amp; B &lt;tag&gt; &nbsp;C &#8377;100</p>')));
t('broken / unclosed HTML does not throw', is_array(cis_help_blocks('<p><b>unclosed <i>tags <div>mess</p></b>')));
t('unicode (Tamil/Hindi) survives', strpos(json_encode(txt(cis_help_blocks('<p>வணக்கம் नमस्ते</p>')), JSON_UNESCAPED_UNICODE), 'வணக்கம் नमस्ते') !== false);
t('control characters are removed', strpos(json_encode(txt(cis_help_blocks("<p>a\x01b\x07c</p>"))), 'abc') !== false);

// limits
$many = ''; for ($i = 0; $i < 1000; $i++) $many .= "<p>Item $i</p>";
t('block count is capped', count(cis_help_blocks($many)) === CIS_HELP_MAX_BLOCKS);
$big = '<p>' . str_repeat('x', 200000) . '</p><p>after</p>';
t('character budget is enforced (huge paragraph does not blow up the response)', strlen(json_encode(cis_help_blocks($big))) < 200000);
t('input above the size limit is truncated, not an error', is_array(cis_help_blocks(str_repeat('<p>a</p>', 100000))));
t('XXE style doctype / entity is not loaded', strpos(json_encode(cis_help_blocks('<!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><p>&e;</p>')), 'root:') === false);

echo "\nRESULT: $pass passed, $fail failed\n";
exit($fail ? 1 : 0);
