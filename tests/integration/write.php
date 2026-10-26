<?php
/**
 * Integration tests for writing with our own prompts through the chat endpoint: the messages built for each task and field, the cleaning of the
 * answer, and a run through the operation. Included by run.php.
 */

use DavixWP\Connection\ClientFactory;
use DavixWP\Media\TextWriter;
use DavixWP\Modules\Ai\Writer;
use DavixWP\Operations\Executor;

$wr = Writer::request( array( 'task' => 'fix', 'field' => 'title', 'text' => 'Welcom to our shop', 'context' => 'A shop page' ) );
dvx_ok( 'system' === $wr['messages'][0]['role'] && 'user' === $wr['messages'][1]['role'] && false !== strpos( $wr['messages'][1]['content'], 'Welcom to our shop' ), 'write: the messages hold a rule for the task and the text of the field' );
dvx_ok( false !== strpos( $wr['messages'][0]['content'], 'Fix the grammar' ) && false !== strpos( $wr['messages'][0]['content'], 'at most 70 characters' ), 'write: the rule of a title says how long it may be' );
dvx_ok( 0.2 === $wr['generation']['temperature'] && $wr['generation']['max_tokens'] >= 60 && $wr['generation']['max_tokens'] <= 4000, 'write: correcting is careful and a limit keeps a field from getting an essay' );

$new = Writer::request( array( 'task' => 'write', 'field' => 'seo_description', 'label' => 'Yoast description', 'text' => '', 'context' => 'Bread baked every morning', 'instructions' => 'friendly' ) );
dvx_ok( false !== strpos( $new['messages'][0]['content'], 'Yoast description' ) && false !== strpos( $new['messages'][1]['content'], 'Bread baked every morning' ) && false !== strpos( $new['messages'][0]['content'], 'friendly' ), 'write: a new text is written from the page and the person\'s words, for the field they chose' );

$tr = Writer::request( array( 'task' => 'translate', 'field' => 'el:text', 'label' => 'Button text', 'text' => "One\n\nTwo", 'language' => 'French' ) );
dvx_ok( false !== strpos( $tr['messages'][0]['content'], 'into French' ) && false !== strpos( $tr['messages'][0]['content'], 'same number of paragraphs' ), 'write: a translation names the language and keeps the paragraphs' );

dvx_ok( 'Hello there' === TextWriter::clean_written( "\"Hello there\"" ) && 'Hello there' === TextWriter::clean_written( "```\nHello there\n```" ) && 'Hello there' === TextWriter::clean_written( 'Here is the text: Hello there' ), 'write: quotes, code fences and a leading label are taken off the answer' );
dvx_ok( 'It is "fine" here' === TextWriter::clean_written( 'It is "fine" here' ), 'write: quotes inside the answer stay' );

// a run through the operation
$wc = new Dvx_Fake_Client();
ClientFactory::set_override( $wc );
$wc->answers['ai.chat'] = array( 200, array( 'result' => array( 'message' => array( 'role' => 'assistant', 'content' => '"Welcome to our shop"' ) ) ) );
$out = Executor::run( array( 'operation' => 'ai.write', 'params' => array( 'task' => 'fix', 'field' => 'title', 'text' => 'Welcom to our shop' ), 'source' => 'editor', 'preview' => true ) );
$sent = $wc->calls ? $wc->calls[0] : array( '', array() );
dvx_ok( 'ai.chat' === $sent[0] && ! empty( $sent[1]['messages'] ) && 'system' === $sent[1]['messages'][0]['role'], 'write: the chat endpoint is called with the messages the plugin built' );
dvx_ok( ! empty( $out['ok'] ) && 'Welcome to our shop' === $out['text']['written_text'], 'write: the answer comes back as a text ready to be put in the field, without its quotes' );
