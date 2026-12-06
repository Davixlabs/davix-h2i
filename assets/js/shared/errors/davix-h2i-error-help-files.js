/* Error explanations: the files and content a person sends. Format: see davix-h2i-error-help.js */
(function (global) {
  'use strict';
  var map = {
    file_too_large: ['A file is too big', 'One of your files is larger than your plan or this tool accepts.',
      ['Use a smaller file. For example, make a picture smaller or split a large PDF first.', 'Or upgrade your plan for bigger files.'], 'usage,upgrade'],
    total_upload_exceeded: ['Your files are too big together', 'Each file may be fine on its own, but all of them added up are more than one request may carry.',
      ['Send fewer files at a time.', 'Or make the files smaller, or upgrade your plan.'], 'usage,upgrade'],
    payload_too_large: ['What you sent is too big', 'The text or data in this request is larger than the service accepts at once.',
      ['Send less at a time. Upload large content as a file instead of typing or pasting it.'], 'docs'],
    too_many_files: ['Too many files at once', 'This tool or your plan accepts only a set number of files in one go.',
      ['Remove some files and run the rest afterwards.', 'Or upgrade your plan to send more at once.'], 'usage,upgrade'],
    invalid_upload: ['A file could not be read', 'The file may be damaged, incomplete, protected, or not really the type its name says.',
      ['Open the file on your computer to check that it works.', 'Save or export it again, then upload the new copy.', 'If it opens fine but is still refused, contact support.'], 'support'],
    invalid_upload__unexpected_file_field: ['The file was sent in the wrong place', 'This tool takes its files in a particular upload box, and the file was sent in a different one. The file itself is not the problem.',
      ['In the Media Library sidebar, choose the file again.', 'If you call the API yourself, send the file in the field named in the technical details below.', 'If you use a library, check its documentation for the field name of this tool.'], 'docs,support'],
    unsupported_media_type: ['This tool cannot use that type of file', 'Each tool works with certain file types only.',
      ['Check which file types this tool accepts, shown next to the upload box.', 'Convert your file to one of those types, then upload it again.'], ''],
    dimension_exceeded: ['The picture is too large in width or height', 'Pictures above a certain number of pixels cannot be processed on your plan.',
      ['Make the picture smaller first, for example with the Resize image tool.', 'Or upgrade your plan.'], 'usage,upgrade'],
    pdf_page_limit_exceeded: ['The PDF has too many pages', 'Only a set number of pages can be processed in one go.',
      ['Split the PDF into smaller parts, for example with the Split PDF tool, and run them one at a time.', 'Or upgrade your plan.'], 'usage,upgrade'],
    html_too_large: ['The HTML is too long', 'The page code you sent is larger than the service accepts.',
      ['Remove parts you do not need.', 'Link large pictures by their web address instead of putting them inside the HTML.'], 'usage,upgrade'],
    render_size_exceeded: ['The result would be too large', 'The width, height or scale you chose would make a picture bigger than allowed.',
      ['Lower the width, height or scale.', 'You can also capture only a part of the page.'], 'upgrade'],
    font_unavailable: ['That font is not available', 'The font you named is not installed on the service.',
      ['Choose a font from the list.', 'Or use a general name such as sans-serif, serif or monospace.'], ''],
    url_blocked: ['That web address cannot be opened', 'For safety, only normal public web addresses can be opened. Private, local or password-carrying addresses are refused.',
      ['Use a public address that starts with https:// and that anyone can open.', 'Or download the file yourself and upload it.'], ''],
    url_fetch_failed: ['We could not download from that web address', 'The website did not answer, answered with an error, was too slow, or sent something the service cannot use.',
      ['Open the address in your browser to check that it works without signing in.', 'Or download the file yourself and upload it.'], 'retry'],
    no_speech: ['No speech was heard', 'The recording was silent, too quiet, or contained only noise.',
      ['Check your microphone, speak clearly, and record again.'], 'retry'],
    transcription_failed: ['Your recording could not be turned into text', 'The speech service could not process this recording.',
      ['Try recording again, or type your message instead.', 'If it keeps happening, contact support.'], 'retry,support'],
  };
  if (global.DavixH2IErrorHelp) global.DavixH2IErrorHelp.add(map);
  if (typeof module !== 'undefined' && module.exports) module.exports = map;
})(typeof window !== 'undefined' ? window : globalThis);
