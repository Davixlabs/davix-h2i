<?php
// Asks the service (validate only: nothing is processed or counted) whether each action reads each kind of file. Needs sample files in /tmp/fmt (s.jpg, s.png ...) and a connected key; run it with wp eval-file, then turn probe.json into src/Operations/formats.php (docs/developer.md). Calls go kind by kind because the free plan limits calls per minute.
wp_set_current_user(1);
use DavixWP\Connection\ClientFactory;
$ops = \DavixWP\Core\Services::get('context')->operations();
$dir = '/tmp/fmt';
$samples = array();
foreach (array('jpg', 'png', 'gif', 'webp', 'avif', 'tiff') as $x) { if (is_file("$dir/s.$x")) { $samples[$x] = "$dir/s.$x"; } }
$g = imagecreatetruecolor(64, 48); imagefill($g, 0, 0, imagecolorallocate($g, 200, 80, 40));
imagebmp($g, "$dir/s.bmp"); $samples['bmp'] = "$dir/s.bmp";
ob_start(); imagepng($g); $png = ob_get_clean();
file_put_contents("$dir/s.ico", pack('vvv', 0, 1, 1) . pack('CCCCvvVV', 64, 48, 0, 0, 1, 32, strlen($png), 22) . $png); $samples['ico'] = "$dir/s.ico";
file_put_contents("$dir/s.svg", '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="48"><rect width="64" height="48" fill="#c85028"/></svg>'); $samples['svg'] = "$dir/s.svg";
file_put_contents("$dir/s.csv", "a,b\n1,2\n"); $samples['csv'] = "$dir/s.csv";
file_put_contents("$dir/s.txt", 'hello world'); $samples['txt'] = "$dir/s.txt";
file_put_contents("$dir/s.rtf", '{\rtf1\ansi hello}'); $samples['rtf'] = "$dir/s.rtf";
$z = new ZipArchive(); $z->open("$dir/s.docx", ZipArchive::CREATE | ZipArchive::OVERWRITE);
$z->addFromString('[Content_Types].xml', '<?xml version="1.0"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>');
$z->addFromString('_rels/.rels', '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>');
$z->addFromString('word/document.xml', '<?xml version="1.0"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Hello</w:t></w:r></w:p></w:body></w:document>');
$z->close(); $samples['docx'] = "$dir/s.docx";
$pdf = get_posts(array('post_type' => 'attachment', 'post_mime_type' => 'application/pdf', 'posts_per_page' => 1, 'fields' => 'ids'));
if ($pdf) { $samples['pdf'] = get_attached_file($pdf[0]); }
echo 'samples: ' . implode(',', array_keys($samples)) . "\n";
$params = array(
    'images.filters' => array('filter' => 'sepia'),
    'images.blur-regions' => array('regions' => json_encode(array(array('x' => 1, 'y' => 1, 'width' => 10, 'height' => 10)))),
    'images.replace-color' => array('from' => '#ffffff', 'to' => '#ff0000'),
    'images.invisible-watermark' => array('operation' => 'embed', 'message' => 'd', 'key' => 'k1234567'),
    'images.redact-text' => array('terms' => json_encode(array('a'))),
    'images.resize-physical' => array('width' => 5, 'height' => 5, 'unit' => 'cm'),
    'images.resize' => array('width' => 20),
    'images.watermark' => array('watermark' => json_encode(array('text' => 'x'))),
);
$out = array();
$skip = array('ai.', 'widget.', 'render.', 'images.qr', 'images.favicon');
$list = array();
foreach ($ops as $id => $d) {
    if (empty($d['endpoint']) || 'none' === ($d['input'] ?? '') || 'text' === ($d['input'] ?? '')) { continue; }
    foreach ($skip as $s) { if (0 === strpos($id, $s)) { continue 2; } }
    $list[$id] = $d; $out[$id] = array('ok' => array(), 'no' => array(), 'other' => array());
}
// kind by kind, so two calls in a row never go to the same endpoint (the free plan limits calls per endpoint per minute)
foreach ($samples as $x => $path) {
    foreach ($list as $id => $d) {
        $files = array($d['file_field'] => array(array('path' => $path, 'filename' => "s.$x")));
        if (in_array($id, array('pdfs.merge', 'images.compare', 'images.collage'), true)) { $files[$d['file_field']][] = array('path' => $path, 'filename' => "t.$x"); }
        $p = $files + (isset($params[$id]) ? $params[$id] : array()) + array('validate_only' => true);
        for ($try = 0; $try < 4; $try++) {
            try {
                $r = ClientFactory::make()->call($d['endpoint'], $p);
                $dd = is_array($r->data) ? $r->data : array();
                if (!isset($dd['valid']) || $dd['valid']) { $out[$id]['ok'][] = $x; } else { $out[$id]['no'][] = $x; $out[$id]['why'][$x] = substr(json_encode(isset($dd['errors']) ? $dd['errors'] : ''), 0, 140); }
                break;
            } catch (\Davix\H2I\Exceptions\UploadException $e) {
                $out[$id]['no'][] = $x; break;
            } catch (\Throwable $e) {
                if (false !== stripos($e->getMessage(), 'too many')) { sleep(20); continue; }
                $out[$id]['other'][$x] = get_class($e) . ':' . substr($e->getMessage(), 0, 80); break;
            }
        }
    }
    echo "kind $x done\n";
    file_put_contents("$dir/probe.json", json_encode($out, JSON_PRETTY_PRINT));
}
echo 'done ' . count($out) . " ops\n";
