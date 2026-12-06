<?php

namespace DavixWP\Modules\Integrations\Posts;

use DavixWP\Admin\Ui;
use DavixWP\Core\Context;
use DavixWP\History\Repository;
use DavixWP\Media\Guard;
use DavixWP\Media\TextWriter;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Automatic rules that write a text of the post itself when it is published or updated: its title, excerpt, body text or search engine texts can be
 * written (when empty), corrected, rewritten, shortened, lengthened, summarized or translated. The text is made by our own prompts through the chat
 * endpoint (the hidden "ai.write" action) and put into the field when the job ends. A text is only changed when it is still what the rule saw, and a text
 * the rule already did is not done again.
 */
final class AutoText {

    const DONE = '_dvx_auto_text';

    /** The tasks, each its own action in the rule list. */
    private static function tasks() {
        return array(
            'write'     => array( __( 'Write a missing text', 'davix-h2i' ), __( 'Fills a text of the post that is empty (a title, an excerpt, search engine texts ...). A text that is there is never replaced.', 'davix-h2i' ) ),
            'fix'       => array( __( 'Fix grammar and spelling', 'davix-h2i' ), __( 'Corrects the text of a field and changes nothing else.', 'davix-h2i' ) ),
            'rewrite'   => array( __( 'Rewrite a text', 'davix-h2i' ), __( 'Says the text of a field again, the way you ask, keeping its meaning.', 'davix-h2i' ) ),
            'shorter'   => array( __( 'Make a text shorter', 'davix-h2i' ), __( 'Shortens the text of a field and keeps what matters.', 'davix-h2i' ) ),
            'longer'    => array( __( 'Make a text longer', 'davix-h2i' ), __( 'Makes the text of a field richer, using only what it and the page already say.', 'davix-h2i' ) ),
            'summarize' => array( __( 'Summarize the page into a field', 'davix-h2i' ), __( 'Writes a short summary of the page into a field that is empty (the excerpt, a search engine description ...).', 'davix-h2i' ) ),
            'translate' => array( __( 'Translate a text', 'davix-h2i' ), __( 'Translates the text of a field into the language you choose. The field is replaced.', 'davix-h2i' ) ),
        );
    }

    private static function fields() {
        $fields = array(
            'title'           => __( 'Title', 'davix-h2i' ),
            'excerpt'         => __( 'Excerpt', 'davix-h2i' ),
            'content'         => __( 'Body text', 'davix-h2i' ),
        );
        // the search engine texts exist only when a search engine plugin is active (it keeps them)
        if ( \DavixWP\Modules\Integrations\Seo\Seo::detect() ) {
            $fields['seo_title']       = __( 'Search engine title', 'davix-h2i' );
            $fields['seo_description'] = __( 'Search engine description', 'davix-h2i' );
            $fields['seo_keywords']    = __( 'Search engine keyword', 'davix-h2i' );
        }
        return $fields;
    }

    public static function register( Context $c ) {
        $order = 5;
        foreach ( self::tasks() as $task => $meta ) {
            $c->add_auto_action(
                array(
                    'id'          => 'posts.text.' . $task,
                    'operation'   => 'ai.write',
                    'label'       => $meta[0],
                    'description' => $meta[1],
                    'group'       => 'text',
                    'order'       => $order++,
                    'trigger'     => 'publish',
                    'types'       => array( __CLASS__, 'post_types' ),
                    'form'        => function ( $params ) use ( $task ) {
                        self::form( $task, $params );
                    },
                    'sanitize'    => function ( $v ) use ( $task ) {
                        return self::clean( $task, $v );
                    },
                    'plan'        => function ( $params, $post_id ) use ( $task ) {
                        return self::plan( $task, $params, (int) $post_id );
                    },
                )
            );
        }
        add_action( 'davix_h2i_operation_finished', array( __CLASS__, 'apply' ), 10, 2 );
    }

    /** The kinds of post a text can be written for: the ones with an editor. */
    public static function post_types() {
        $types = array();
        foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $pt ) {
            if ( ! in_array( $pt->name, array( 'attachment', 'revision' ), true ) ) {
                $types[ $pt->name ] = $pt->labels->name;
            }
        }
        return $types;
    }

    // ------------------------------------------------------------------ the settings of a rule
    private static function default_field( $task ) {
        return 'summarize' === $task ? 'excerpt' : ( 'translate' === $task || 'fix' === $task ? 'content' : 'title' );
    }

    public static function form( $task, $params ) {
        $p = array_merge( array( 'field' => self::default_field( $task ), 'instructions' => '', 'language' => '' ), is_array( $params ) ? $params : array() );
        echo '<div data-auto-plain>';
        Ui::table_open();
        Ui::row( array( 'name' => 'field', 'type' => 'select', 'label' => __( 'Which text', 'davix-h2i' ), 'help' => __( 'The part of the post the rule works on: its title, excerpt, body or the texts for search engines.', 'davix-h2i' ), 'options' => self::fields(), 'value' => $p['field'], 'attrs' => 'data-vp="field"' ) );
        if ( 'translate' === $task ) {
            Ui::row( array( 'name' => 'language', 'type' => 'text', 'label' => __( 'Translate into', 'davix-h2i' ), 'help' => __( 'The language to translate into, written as a name or a code: French, German, es, ar.', 'davix-h2i' ), 'value' => $p['language'], 'attrs' => 'data-vp="language" placeholder="French"' ) );
        }
        if ( in_array( $task, array( 'write', 'rewrite', 'shorter', 'longer', 'summarize' ), true ) ) {
            Ui::row( array( 'name' => 'instructions', 'type' => 'text', 'label' => __( 'What it should be like (optional)', 'davix-h2i' ), 'placeholder' => __( 'Friendly, no more than two sentences', 'davix-h2i' ), 'help' => __( 'Tell the AI in plain words how the text should sound or what to include, as you would tell a person. Leave it empty for the usual style.', 'davix-h2i' ), 'value' => $p['instructions'], 'attrs' => 'data-vp="instructions" maxlength="300"' ) );
        }
        Ui::table_close();
        echo '<p class="description">' . esc_html( in_array( $task, array( 'write', 'summarize' ), true ) ? __( 'Only a text that is empty is filled. Nothing a person wrote is replaced.', 'davix-h2i' ) : __( 'The text is changed in place. The old text is kept in History, and you can put it back from there. A text that was already done is not done again.', 'davix-h2i' ) ) . '</p></div>';
    }

    public static function clean( $task, array $v ) {
        $fields = self::fields();
        return array(
            'field'        => isset( $v['field'] ) && isset( $fields[ $v['field'] ] ) ? (string) $v['field'] : self::default_field( $task ),
            'instructions' => isset( $v['instructions'] ) ? mb_substr( sanitize_text_field( (string) $v['instructions'] ), 0, 300 ) : '',
            'language'     => isset( $v['language'] ) ? mb_substr( sanitize_text_field( (string) $v['language'] ), 0, 60 ) : '',
        );
    }

    // ------------------------------------------------------------------ the call for one post
    private static function done( $post_id ) {
        $d = get_post_meta( $post_id, self::DONE, true );
        return is_array( $d ) ? $d : array();
    }

    /** @return array|null the call that does this for the post, or null when there is nothing to do */
    public static function plan( $task, array $params, $post_id ) {
        $p       = self::clean( $task, $params );
        $field   = $p['field'];
        $current = Fields::read( $post_id );
        if ( ! array_key_exists( $field, $current ) ) {
            return null;
        }
        $now   = trim( (string) $current[ $field ] );
        $about = trim( (string) Builder::text( $post_id, 3000 ) );
        $about = '' !== $about ? $about : trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ) ) );
        $text  = '';
        if ( in_array( $task, array( 'write', 'summarize' ), true ) ) {
            if ( '' !== $now ) {
                return null; // a text that is there is never replaced
            }
            $text = 'summarize' === $task ? $about : '';
            if ( '' === $about && 'summarize' === $task ) {
                return null;
            }
        } else {
            if ( '' === $now ) {
                return null; // nothing to work on
            }
            $done = self::done( $post_id );
            if ( isset( $done[ $task . ':' . $field ] ) && md5( $now ) === $done[ $task . ':' . $field ] ) {
                return null; // this text is what the rule made: it is not done again
            }
            $text = $now;
        }
        $title = (string) get_the_title( $post_id );
        return array(
            'operation' => 'ai.write',
            'object_id' => 0,
            'params'    => array(
                'task'         => 'summarize' === $task ? 'summarize' : $task,
                'field'        => $field,
                'label'        => Fields::label( $field, (string) get_post_type( $post_id ) ),
                'text'         => $text,
                'context'      => trim( $title . "\n\n" . $about ),
                'instructions' => $p['instructions'],
                'language'     => $p['language'],
                '_apply'       => array( 'post_id' => $post_id, 'field' => $field, 'task' => $task, 'was' => $now ),
            ),
        );
    }

    // ------------------------------------------------------------------ the answer goes into the field
    /** A job of a rule ended: the text it wrote goes into the field, when the field is still as the rule saw it. */
    public static function apply( $outcome, $req ) {
        $apply = isset( $req['apply'] ) && is_array( $req['apply'] ) && $req['apply'] ? $req['apply'] : null;
        if ( ! $apply || empty( $outcome['ok'] ) || empty( $apply['post_id'] ) || empty( $apply['field'] ) ) {
            return;
        }
        $post_id = (int) $apply['post_id'];
        $field   = (string) $apply['field'];
        $text    = isset( $outcome['text']['written_text'] ) ? TextWriter::clean_written( (string) $outcome['text']['written_text'] ) : '';
        if ( '' === $text || ! get_post( $post_id ) ) {
            return;
        }
        $before = Fields::read( $post_id );
        if ( ! array_key_exists( $field, $before ) || trim( (string) $before[ $field ] ) !== trim( (string) $apply['was'] ) ) {
            return; // someone changed it meanwhile: a person's text wins
        }
        Guard::enter();
        $changes = Fields::write( $post_id, array( $field => $text ) );
        Guard::leave();
        if ( is_wp_error( $changes ) || ! $changes || empty( $changes[0]['ok'] ) ) {
            return;
        }
        $after = Fields::read( $post_id );
        $done  = self::done( $post_id );
        $done[ $apply['task'] . ':' . $field ] = md5( trim( (string) $after[ $field ] ) );
        update_post_meta( $post_id, self::DONE, $done );
        Repository::insert(
            array(
                'user_id'      => (int) get_post_field( 'post_author', $post_id ),
                'operation'    => 'ai.write',
                'source'       => 'publish',
                'object_id'    => $post_id,
                'object_title' => get_the_title( $post_id ),
                'status'       => 'success',
                'result'       => array(
                    'changes' => $changes,
                    'message' => __( 'Saved.', 'davix-h2i' ),
                    'recover' => array( 'kind' => 'post', 'fields' => array_intersect_key( $before, array( $field => true ) ) ),
                ),
            )
        );
    }
}
