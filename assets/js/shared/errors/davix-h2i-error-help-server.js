/* Error explanations: problems on the service's side. Format: see davix-h2i-error-help.js */
(function (global) {
  'use strict';
  var map = {
    internal_error: ['Something went wrong on our side', 'The service hit an unexpected problem. It is not something you did.',
      ['Wait a minute, then try again.', 'If it keeps happening, contact support and send them the technical details below.'], 'retry,support'],
    server_busy: ['The service is busy right now', 'Many tasks are running at the same time, so yours could not start.',
      ['Wait a short while, then try again.'], 'retry,support'],
    timeout: ['This took too long and was stopped', 'The task needs more time than one request is allowed, often because the file or page is large or slow.',
      ['Try again with a smaller file or fewer pages.', 'For web pages, check that the page loads quickly.', 'If the tool offers background processing, use it for large work.'], 'retry,support'],
    request_aborted: ['The task was stopped', 'It was cancelled, or the connection closed before it finished.',
      ['Run the tool again if you still need the result.'], 'retry'],
    html_render_failed: ['The page could not be turned into a result', 'The renderer could not draw this page. The page may be broken, too heavy, or never finish loading.',
      ['Check that your HTML or web address opens correctly in a browser.', 'Try a simpler version to find the part that causes the problem.', 'If it keeps happening, contact support.'], 'retry,support,docs'],
    image_processing_failed: ['The picture could not be processed', 'Something in the picture or the chosen settings stopped the processing.',
      ['Try again with default settings.', 'Save the picture again in a common format such as JPG or PNG, then retry.', 'If it keeps happening, contact support.'], 'retry,support'],
    pdf_tool_failed: ['The PDF could not be processed', 'The PDF may be damaged, protected with a password, or built in an unusual way.',
      ['Check that the PDF opens on your computer.', 'If it has a password, remove it or give the password.', 'Save it again with “Print to PDF”, then retry.', 'If it keeps happening, contact support.'], 'retry,support'],
    data_conversion_failed: ['The file could not be converted', 'The content of the file could not be read as the data type expected.',
      ['Check the file for mistakes, such as a broken line or a missing quote.', 'Try saving it again, then upload the new copy.', 'If it keeps happening, contact support.'], 'retry,support'],
    dependency_unavailable: ['This feature is not available right now', 'A program the service needs for this file type is not working at the moment.',
      ['Try another file type, or try again later.', 'If you need it, contact support.'], 'retry,support'],
    email_not_configured: ['Email is not set up yet', 'The service cannot send email until its mail server is set up.',
      ['Contact support.'], 'support'],
  };
  if (global.DavixH2IErrorHelp) global.DavixH2IErrorHelp.add(map);
  if (typeof module !== 'undefined' && module.exports) module.exports = map;
})(typeof window !== 'undefined' ? window : globalThis);
