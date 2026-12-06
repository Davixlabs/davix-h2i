/* StudioPlaceholders -- the example shown in an empty box of a form, for the boxes that have no example of their own in the contract (src/contract/placeholders.js)
 * or in field-examples.js. Two tables:
 *   BY_PATH   "<parameter>.<path>" -> example (the same dotted path field-examples.js uses; a list of single values ends in ".0"; "{key}" / "{value}" name the two boxes of a name -> value list)
 *   BY_NAME   the last name of the path -> example (x, width, opacity, page ... mean the same in every tool)
 * A box that has an example of its own never reaches these tables. tests/unit/studio-fields.test.js fails when a box of any form has no example at all.
 */
(function (global) {
  'use strict';
  const BY_NAME = {
    // positions and sizes (PDF points, picture pixels)
    x: '72', y: '72', x1: '72', y1: '72', x2: '300', y2: '72', width: '200', height: '100', top: '10', right: '10', bottom: '10', left: '10', all: '10',
    level: '2', thickness: '1', spacing: '16', angle: '90', page: '1', pages: '1-3', atPage: '1', openToPage: '1', imageIndex: '0', order: '2', points: '10,10 50,50 90,10',
    // looks
    opacity: '0.5', margin: '10', scale: '0.5', fontSize: '24', tileSpacing: '40', radius: '8', blur: '3', sharpen: '1', brightness: '1.2', saturation: '1.2', contrast: '1.1', hue: '30', gamma: '2.2',
    threshold: '128', median: '3', exposure: '0.5', trimThreshold: '10', amount: '20', intensity: '0.5', pixelSize: '8', levels: '4', cols: '3', rows: '3', maxSlope: '3', offset: '0', kernel: '0', matrix: '1',
    quality: '80', targetSizeKB: '200', effort: '4', digits: '2', count: '10',
    // choices written as text
    fit: 'cover', gravity: 'center', position: 'bottom-right', axis: 'horizontal', format: 'webp', colorSpace: 'srgb', chromaSubsampling: '4:2:0', channelExtract: 'red', interpolator: 'bicubic', value: 'Hello',
    // words
    text: 'Confidential', title: 'Chapter 1', url: 'https://example.com', link_url: 'https://example.com/page', alt: 'A team photo', author: 'Ada Lovelace', color: '#ff6600', text_color: '#ffffff', html: '<p>Hello</p>',
    contents: 'Please check this', template: '{first} {last}', separator: ' ', from: 'first_name', column: 'country', concat: 'first_name', add: 'price', multiply: 'quantity', columns: 'country',
    // the AI settings
    temperature: '0.7', top_p: '0.9', top_k: '40', max_tokens: '500', seed: '42', frequency_penalty: '0', presence_penalty: '0', stop: '###',
    // lists of single values
    bullets: 'Led a team of five engineers', items: 'Free shipping', awards: 'Employee of the year', interests: 'Chess', attendees: 'ada@example.com', categories: 'Meeting',
  };
  const BY_PATH = {
    'points.lat': '48.8584', 'points.lon': '2.2945',
    'resume.skills.items.0': 'Python', 'resume.projects.bullets.0': 'Built a tool used by 2,000 people', 'resume.custom.items.0': 'Volunteer at the local library',
    'blocks.links.name': 'LinkedIn', 'blocks.links.url': 'https://linkedin.com/in/ada',
    // name -> value lists
    'replace_colors{key}': '#ff0000', 'replace_colors{value}': '#0000ff', 'set_attributes{key}': 'circle', 'set_attributes{value}': '{"fill":"red"}',
    'variables{key}': 'title', 'variables{value}': 'Annual report', 'section_titles{key}': 'experience', 'section_titles{value}': 'Work history',
    'mapping{key}': 'summary', 'mapping{value}': 'Title', 'headers{key}': 'Authorization', 'headers{value}': 'Bearer abc123',
    'number_formats{key}': 'price', 'number_formats{value}': '#,##0.00', 'labels{key}': 'Invoice', 'labels{value}': 'Rechnung',
    'data{key}': 'name', 'data{value}': 'Ada Lovelace', 'set{key}': 'Title', 'set{value}': 'Annual report', 'exif{value}': 'Ada Lovelace',
    'fields{key}': 'title', 'fields{value}': 'h2.title', 'data.validate-fields.fields{key}': 'email', 'documents.scrape.fields{key}': 'title',
    'map{key}': 'old_name', 'map{value}': 'new_name',
  };
  const api = { BY_NAME, BY_PATH };
  global.StudioPlaceholders = api;
  if (typeof module !== 'undefined' && module.exports) module.exports = api;
})(typeof window !== 'undefined' ? window : globalThis);
