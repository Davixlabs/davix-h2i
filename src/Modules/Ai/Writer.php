<?php

namespace DavixWP\Modules\Ai;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Writing with our own prompts: for any field (a title, a button label, a description, a search engine text ...) the plugin builds the messages for the
 * service's chat endpoint itself, so every field can be written, rewritten, shortened, lengthened, corrected, summarized or translated, also where the
 * service has no action made for that field. The chat endpoint only reads text, so what a picture shows is left to the picture actions.
 */
final class Writer {

    const TASKS = array( 'write', 'rewrite', 'shorter', 'longer', 'fix', 'summarize', 'translate' );

    /** What each kind of field is, and the shape its text must have. The key is the field's target name; anything else is described by its label. */
    const FIELDS = array(
        'title'             => array( 'a page title', 'One line, at most 70 characters, no quotes, no full stop at the end.', 40 ),
        'name'              => array( 'a product name', 'A short product name, at most 70 characters, no quotes.', 40 ),
        'excerpt'           => array( 'a short summary shown in lists', 'One or two sentences, at most 160 characters.', 120 ),
        'short_description' => array( 'a short product description', 'Two or three short sentences.', 200 ),
        'description'       => array( 'a long description', 'A few short paragraphs of plain text.', 900 ),
        'content'           => array( 'the body text of a page', 'Plain paragraphs separated by a blank line.', 3500 ),
        'seo_title'         => array( 'a search engine title', 'At most 60 characters, no quotes.', 40 ),
        'seo_description'   => array( 'a search engine description', 'At most 155 characters, one or two sentences.', 100 ),
        'seo_keywords'      => array( 'a focus keyword for search engines', 'One short phrase of two to four words.', 30 ),
        'slug'              => array( 'the web address of a page', 'Two to five lower case words separated by dashes.', 30 ),
        'alt'               => array( 'the alternative text of a picture', 'One sentence, at most 125 characters, no "image of".', 80 ),
        'button'            => array( 'the label of a button', 'One to four words, an action, no full stop.', 20 ),
        'heading'           => array( 'a heading', 'A short line, no full stop at the end.', 40 ),
        'element'           => array( 'a text on a page', 'Plain text.', 900 ),
    );

    /**
     * The service request for one writing task, made from what the sidebar sends.
     *
     * @param array<string,mixed> $params task, field, label, text, context, instructions, language
     * @return array<string,mixed> messages and generation (the fields of the chat endpoint)
     */
    public static function request( $params, $req = array() ) {
        $task  = isset( $params['task'] ) && in_array( $params['task'], self::TASKS, true ) ? $params['task'] : 'write';
        $field = isset( $params['field'] ) ? (string) $params['field'] : 'element';
        $field = 0 === strpos( $field, 'el:' ) ? 'element' : $field;
        $def   = isset( self::FIELDS[ $field ] ) ? self::FIELDS[ $field ] : self::FIELDS['element'];
        $label = isset( $params['label'] ) && '' !== trim( (string) $params['label'] ) ? trim( (string) $params['label'] ) : $def[0];
        $text  = isset( $params['text'] ) ? trim( (string) $params['text'] ) : '';
        $about = isset( $params['context'] ) ? trim( (string) $params['context'] ) : '';
        $note  = isset( $params['instructions'] ) ? trim( (string) $params['instructions'] ) : '';
        $lang  = isset( $params['language'] ) ? trim( (string) $params['language'] ) : '';
        $about = self::cut( $about, 3000 );
        $text  = self::cut( $text, 12000 );

        $what = 'The field is "' . $label . '": ' . $def[0] . '. ' . $def[1];
        switch ( $task ) {
            case 'rewrite':
                $job = 'Rewrite the text below' . ( '' !== $note ? ' like this: ' . $note : ' so it reads better' ) . '. Keep its meaning and its facts; add nothing new.';
                break;
            case 'shorter':
                $job = 'Make the text below shorter. Keep the key facts and the tone.';
                break;
            case 'longer':
                $job = 'Make the text below longer and richer. Use only what the text and the page already say; do not invent facts, prices or claims.';
                break;
            case 'fix':
                $job = 'Fix the grammar, spelling and punctuation of the text below. Change nothing else: same words where they are right, same meaning, same tone.';
                break;
            case 'summarize':
                $job = 'Summarize the text below in a few words that keep what matters.';
                break;
            case 'translate':
                $job = 'Translate the text below into ' . ( '' !== $lang ? $lang : 'English' ) . '. Keep names, numbers and the structure.';
                break;
            default:
                $job = 'Write ' . $def[0] . ' for this page' . ( '' !== $note ? '. ' . $note : '' ) . '. Use only what the page says about itself; do not invent facts, prices or claims.';
        }
        $system = 'You are the writing tool inside a website editor. ' . $job . ' ' . $what . ' '
            . 'Answer with the text only: no quotes around it, no label, no explanation, no markdown. '
            . ( in_array( $task, array( 'rewrite', 'fix', 'translate', 'shorter', 'longer' ), true ) && false !== strpos( $text, "\n\n" ) ? 'Keep exactly the same number of paragraphs, separated by a blank line. ' : '' )
            . ( false !== strpos( $text, '[[' ) ? 'Marks like [[1]], [[/1]] and [[br]] stand for links and formatting: keep every one of them exactly, around the same words (move them with the words if the words move). ' : '' )
            . ( '' !== $lang && 'translate' !== $task ? 'Write in ' . $lang . '. ' : '' );
        $user = '';
        if ( '' !== $text ) {
            $user .= "Text:\n" . $text . "\n\n";
        }
        if ( '' !== $about && ( 'write' === $task || '' === $text ) ) {
            $user .= "About the page:\n" . $about . "\n\n";
        }
        if ( '' === trim( $user ) ) {
            $user = 'There is no text yet. Write it from the field name.';
        }
        // a limit for what comes back, so a field never gets an essay
        $tokens = (int) min( 4000, max( 60, $def[2] * ( in_array( $task, array( 'longer', 'translate', 'fix', 'rewrite' ), true ) ? 2 : 1 ) + (int) ceil( strlen( $text ) / 3 ) ) );
        return array(
            // the chat endpoint of the service accepts only messages and generation (not the name of the app that the other endpoints take)
            'app'        => '',
            'messages'   => array(
                array( 'role' => 'system', 'content' => $system ),
                array( 'role' => 'user', 'content' => trim( $user ) ),
            ),
            'generation' => array( 'temperature' => in_array( $task, array( 'fix', 'translate' ), true ) ? 0.2 : 0.7, 'max_tokens' => $tokens ),
        );
    }

    private static function cut( $text, $max ) {
        return function_exists( 'mb_substr' ) ? mb_substr( $text, 0, $max ) : substr( $text, 0, $max );
    }
}
