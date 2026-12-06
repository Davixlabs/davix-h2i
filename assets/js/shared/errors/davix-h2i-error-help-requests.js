/* Error explanations: settings and requests that need correcting. Format: see davix-h2i-error-help.js */
(function (global) {
  'use strict';
  var map = {
    invalid_parameter: ['One of your settings needs to be changed', 'A value you entered or chose is not accepted by this tool.',
      ['Read the message above: it names the setting and what is expected.', 'Change that setting, then run the tool again.'], 'docs'],
    missing_field: ['Something required is missing', 'This tool needs a file or a value that was not given.',
      ['Add the file or fill in the box named in the message above.', 'Boxes marked with a star must be filled in.'], 'docs'],
    invalid_request_body: ['The request could not be read', 'The data was not sent in the expected form, for example JSON with a typing mistake.',
      ['If you call the API, check that the JSON is valid and the Content-Type header matches it.', 'Reload the page and try again.'], 'reload,docs'],
    not_found: ['We could not find that', 'The item or page does not exist any more, was never created, or belongs to another account.',
      ['Check the address or reload the list.', 'If it was a file, it may have been removed after its keeping time.'], 'reload'],
    conflict: ['This clashes with something that already exists', 'The item was changed, or another one with the same details exists.',
      ['Reload the page to see the current state, then try again.'], 'reload'],
    job_not_found: ['That job cannot be found', 'The job may be too old and removed, or it belongs to another account.',
      ['Check the Jobs page for your current jobs.'], 'jobs'],
    job_not_cancellable: ['This job can no longer be cancelled', 'The job has already started, finished or been cancelled.',
      ['Check its current state on the Jobs page.'], 'jobs'],
    job_failed: ['The background job did not finish', 'Something stopped the job while it was running. The message above says what.',
      ['Read the message above and correct the file or setting if it names one.', 'Run the tool again.', 'If it keeps happening, contact support.'], 'jobs,retry,support'],
    job_cancelled: ['The job was cancelled', 'The job was stopped before it finished.',
      ['Run the tool again if you still need the result.'], 'jobs'],
    duplicate_preset_name: ['That name is already used', 'You already have a saved item with this name, and each one needs its own name.',
      ['Choose a different name, or change the one you already have.'], ''],
    idempotency_key_conflict: ['This request key was already used for something else', 'The same Idempotency-Key was sent with different content.',
      ['Use a new Idempotency-Key for a new request.', 'Reuse a key only to repeat exactly the same request.'], 'docs'],
    invalid_idempotency_key: ['The request key is not written correctly', 'An Idempotency-Key must be 8 to 128 characters long, using only letters, numbers, dots, underscores, colons and hyphens.',
      ['Send a key in that form, or leave the header out.'], 'docs'],
    network_offline: ['You are offline', 'Your device has no internet connection right now.',
      ['Check your Wi-Fi or mobile data.', 'Then try again.'], 'retry'],
    network_failed: ['We could not reach the service', 'The connection was interrupted before an answer arrived.',
      ['Check your internet connection and try again.', 'If other websites work, wait a minute: the service may be restarting.'], 'retry,support'],
    server_unreachable: ['The service did not answer', 'The service is restarting or temporarily unreachable.',
      ['Wait a minute, then try again.', 'If it keeps happening, contact support.'], 'retry,support'],
    unknown_error: ['Something did not work', 'The request could not be completed.',
      ['Reload the page and try again.', 'If it keeps happening, contact support and send them the technical details below.'], 'reload,support'],
  };
  if (global.DavixH2IErrorHelp) global.DavixH2IErrorHelp.add(map);
  if (typeof module !== 'undefined' && module.exports) module.exports = map;
})(typeof window !== 'undefined' ? window : globalThis);
