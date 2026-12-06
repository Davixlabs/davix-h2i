/* Error explanations: AI tools and the Assistant. Format: see davix-h2i-error-help.js */
(function (global) {
  'use strict';
  var busy = ['Wait a minute, then try again.', 'If it keeps happening, contact support.'];
  var notReady = ['Try another tool for now.', 'Contact support so they can set up this AI feature.'];
  var model = ['If you chose an AI model yourself, set it back to automatic.', 'Try again, or use a different input.', 'If it keeps happening, contact support.'];
  var map = {
    ai_not_configured: ['AI features are not set up yet', 'The service has no AI provider connected, so AI tools cannot run.', notReady, 'support'],
    ai_timeout: ['The AI took too long to answer', 'The task was large, or the AI provider was slow.',
      ['Try again.', 'Use shorter text or a smaller file.'], 'retry,support'],
    ai_generation_failed: ['The AI could not make a result', 'The AI provider returned an error while working on your task.', busy, 'retry,support'],
    ai_output_invalid: ['The AI gave an answer that could not be used', 'The answer did not have the expected form, so it was not returned to you.',
      ['Run the task again; AI answers differ each time.', 'Give clearer or more complete input.', 'If it keeps happening, contact support.'], 'retry,support'],
    ai_input_invalid: ['The AI cannot work with this input', 'The text or file you sent is missing something the AI needs, or cannot be read.',
      ['Read the message above and correct your input.', 'Make sure the file opens and has readable content.'], 'docs'],
    ai_input_too_large: ['The input is too long for the AI', 'The AI can only read a certain amount at once.',
      ['Use shorter text, fewer pages or a smaller file.', 'Split large documents and run them one at a time.'], ''],
    ai_security_rejected: ['The AI task was stopped for safety', 'The content looked unsafe, or tried to give the AI instructions that are not allowed.',
      ['Remove the unusual instructions or content and try again.', 'If you think this is a mistake, contact support.'], 'support'],
    ai_model_incompatible: ['That AI model cannot do this task', 'The chosen model does not support this kind of input or result.', model, 'docs,support'],
    assistant_unavailable: ['The Assistant is switched off for now', 'The service has paused the AI Assistant.',
      ['Use the tools in the Media Library sidebar instead.', 'Try the Assistant again later.'], 'support'],
    assistant_failed: ['The Assistant could not finish your request', 'Something went wrong while it was working.',
      ['Send your message again.', 'If it keeps happening, start a new chat or contact support.'], 'retry,support'],
  };
  ['no_audio_input', 'no_file_input', 'no_image_input', 'no_image_output', 'no_structured_output', 'no_text_input', 'no_text_output', 'no_video_input', 'router_no_image_output'].forEach(function (code) { map[code] = map.ai_model_incompatible; });
  if (global.DavixH2IErrorHelp) global.DavixH2IErrorHelp.add(map);
  if (typeof module !== 'undefined' && module.exports) module.exports = map;
})(typeof window !== 'undefined' ? window : globalThis);
