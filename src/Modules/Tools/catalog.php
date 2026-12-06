<?php
/**
 * The tools of the Davix H2I service that WordPress sites need beyond the main tabs, one line each: contract id => settings.
 * label, description (plain words), kind (image|pdf|doc|ai), store (replace: change the file, with a backup; copy: a copy; new: a new file; none: only shows
 * an answer), auto (true: can also run on every new upload), accepts (file types, default by kind), and optional file_field / multiple / result.
 * Everything else (the settings of a tool and the "More options") comes from the SDK's contract, so a newer SDK changes the forms without a change here.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

return array(
    // ---- pictures
    'images.svg-optimize'        => array( 'kind' => 'image', 'store' => 'replace', 'auto' => true, 'accepts' => array( 'image/svg+xml' ), 'label' => 'Optimize an SVG', 'description' => 'Make an SVG logo or icon smaller and remove what is not needed.' ),
    'images.vectorize'           => array( 'kind' => 'image', 'store' => 'new', 'label' => 'Turn a picture into SVG', 'description' => 'Trace a logo or drawing so it stays sharp at any size.' ),
    'images.invisible-watermark' => array( 'kind' => 'image', 'store' => 'copy', 'auto' => true, 'label' => 'Invisible watermark', 'description' => 'Hide a mark in the picture that you can read back later to prove it is yours.' ),
    'images.blur-regions'        => array( 'kind' => 'image', 'store' => 'copy', 'multiple' => false, 'label' => 'Blur parts of a picture', 'description' => 'Hide faces, number plates or names by blurring the areas you give.' ),
    'images.blur-background'     => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Blur the background', 'description' => 'Keep the subject sharp and soften what is behind it.' ),
    'images.redact-text'         => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Hide text in a picture', 'description' => 'Find words in a picture (a name, a number) and cover them.' ),
    'images.replace-color'       => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Change a colour', 'description' => 'Swap one colour of a picture for another.' ),
    'images.filters'             => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Artistic filters', 'description' => 'Sepia, vintage, duotone, pencil sketch and more.' ),
    'images.beautify'            => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Make it look better', 'description' => 'Improve light, colour and sharpness in one step.' ),
    'images.scan-cleanup'        => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Clean up a scan', 'description' => 'Straighten and whiten a photographed document.' ),
    'images.crop-photos'         => array( 'kind' => 'image', 'store' => 'new', 'label' => 'Cut out photos', 'description' => 'Find the photos in a scanned sheet and save each one as its own file.' ),
    'images.social-pack'         => array( 'kind' => 'image', 'store' => 'new', 'label' => 'Social media sizes', 'description' => 'One picture in the sizes that Instagram, Facebook, X, LinkedIn and YouTube ask for.' ),
    'images.resize-physical'     => array( 'kind' => 'image', 'store' => 'copy', 'label' => 'Size for printing', 'description' => 'Set a size in centimetres or inches and the right resolution for print.' ),
    'images.sticker'             => array( 'kind' => 'image', 'store' => 'new', 'label' => 'Make a sticker', 'description' => 'Cut the subject out and add an outline.' ),
    'images.profile-picture'     => array( 'kind' => 'image', 'store' => 'new', 'label' => 'Profile picture', 'description' => 'A round or square picture for a profile or a team page.' ),
    'images.palette'             => array( 'kind' => 'image', 'store' => 'none', 'result' => 'json', 'label' => 'Main colours', 'description' => 'The colours a picture is made of, with their codes.' ),
    // ---- PDFs
    'pdfs.sanitize'              => array( 'kind' => 'pdf', 'store' => 'replace', 'auto' => true, 'label' => 'Clean a PDF', 'description' => 'Remove scripts, hidden data and attachments so the PDF is safe to share.' ),
    'pdfs.remove-blank'          => array( 'kind' => 'pdf', 'store' => 'replace', 'auto' => true, 'label' => 'Remove blank pages', 'description' => 'Take out the empty pages of a scanned PDF.' ),
    'pdfs.auto-rotate'           => array( 'kind' => 'pdf', 'store' => 'replace', 'auto' => true, 'label' => 'Straighten pages', 'description' => 'Turn pages that were scanned sideways or upside down.' ),
    'pdfs.dedupe-pages'          => array( 'kind' => 'pdf', 'store' => 'replace', 'label' => 'Remove repeated pages', 'description' => 'Delete pages that appear more than once.' ),
    'pdfs.headers-footers'       => array( 'kind' => 'pdf', 'store' => 'copy', 'auto' => true, 'label' => 'Page numbers and headers', 'description' => 'Add page numbers, a date or a line of text at the top or bottom of every page.' ),
    'pdfs.cover'                 => array( 'kind' => 'pdf', 'store' => 'copy', 'label' => 'Add a cover page', 'description' => 'Put a title page in front of the PDF.' ),
    'pdfs.delete-by-content'     => array( 'kind' => 'pdf', 'store' => 'copy', 'label' => 'Delete pages by their text', 'description' => 'Remove every page that contains the words you give.' ),
    'pdfs.to-long-image'         => array( 'kind' => 'pdf', 'store' => 'new', 'label' => 'PDF as one long picture', 'description' => 'All pages one under the other in a single image.' ),
    'pdfs.validate'              => array( 'kind' => 'pdf', 'store' => 'none', 'result' => 'json', 'label' => 'Check a PDF', 'description' => 'See whether the PDF is valid and whether it meets PDF/A.' ),
    // ---- documents
    'documents.preview'          => array( 'kind' => 'doc', 'store' => 'new', 'auto' => true, 'label' => 'Preview picture of a document', 'description' => 'A picture of the first page of a Word, Excel or PowerPoint file.' ),
    'documents.compress'         => array( 'kind' => 'doc', 'store' => 'replace', 'label' => 'Make a document smaller', 'description' => 'Compress the pictures inside Word, Excel and PowerPoint files.' ),
    'documents.protect'          => array( 'kind' => 'doc', 'store' => 'copy', 'label' => 'Protect a document', 'description' => 'Add a password to an Office document.' ),
    'documents.accessibility'    => array( 'kind' => 'doc', 'store' => 'none', 'result' => 'json', 'label' => 'Accessibility check', 'description' => 'Find what makes the document hard to use with a screen reader.' ),
    'documents.text'             => array( 'kind' => 'doc', 'store' => 'none', 'result' => 'json', 'label' => 'Get the text', 'description' => 'The text inside the document, for searching or copying.' ),
    // ---- AI
    'ai.generation.erase'        => array( 'kind' => 'ai', 'store' => 'copy', 'label' => 'Erase an object (AI)', 'description' => 'Remove a person or an object from a picture and fill the gap.' ),
    'ai.generation.style'        => array( 'kind' => 'ai', 'store' => 'new', 'label' => 'Change the style (AI)', 'description' => 'Make a picture look like a painting, a sketch or another style.' ),
    'ai.documents.detect-pii'    => array( 'kind' => 'ai', 'store' => 'none', 'result' => 'json', 'accepts' => array( 'application/pdf', 'text/', 'image/' ), 'label' => 'Find personal data (AI)', 'description' => 'Find names, e-mail addresses, numbers and other personal data in a file before you publish it.' ),
);
