<?php

namespace DavixWP\Modules\Ai;

use DavixWP\Admin\Ui;
use DavixWP\Capabilities\CapabilityGate;
use DavixWP\Capabilities\LimitsService;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Core\Options;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class AiModule extends Module {

    const TONES = array( '' => '', 'neutral' => 'Neutral', 'friendly' => 'Friendly', 'professional' => 'Professional', 'playful' => 'Playful', 'persuasive' => 'Persuasive' );

    /** The languages the AI can be told to write in: code => name. */
    const LANGUAGES = array(
        'ar' => 'Arabic', 'bg' => 'Bulgarian', 'cs' => 'Czech', 'da' => 'Danish', 'de' => 'German', 'el' => 'Greek', 'en' => 'English', 'es' => 'Spanish',
        'fa' => 'Persian', 'fi' => 'Finnish', 'fr' => 'French', 'he' => 'Hebrew', 'hi' => 'Hindi', 'hu' => 'Hungarian', 'id' => 'Indonesian', 'it' => 'Italian',
        'ja' => 'Japanese', 'ko' => 'Korean', 'nl' => 'Dutch', 'no' => 'Norwegian', 'pl' => 'Polish', 'pt' => 'Portuguese', 'ro' => 'Romanian', 'ru' => 'Russian',
        'sk' => 'Slovak', 'sv' => 'Swedish', 'th' => 'Thai', 'tr' => 'Turkish', 'uk' => 'Ukrainian', 'vi' => 'Vietnamese', 'zh' => 'Chinese',
    );

    public function register( Context $c ) {
        Options::register(
            'ai',
            array(
                'language' => '',
                'tone'     => '',
            ),
            array( __CLASS__, 'sanitize' )
        );
        Operations::register( $c );
        add_filter( 'davix_h2i_operation_params', array( $this, 'default_params' ), 10, 2 );
        // what other screens (the setup wizard) offer as the language and the tone of the AI's writing
        add_filter( 'davix_h2i_ai_languages', function () {
            return self::LANGUAGES;
        } );
        add_filter( 'davix_h2i_ai_tones', function () {
            return array_filter( self::TONES, 'strlen' );
        } );
        add_filter( 'davix_h2i_js_config', function ( $config ) {
            $config['languages'] = self::LANGUAGES; // what the translate action of a field offers
            return $config;
        } );

        $c->add_tab( array(
            'id' => 'ai', 'label' => __( 'AI', 'davix-h2i' ), 'icon' => 'dashicons-superhero', 'group' => 'work', 'order' => 35,
            'desc' => __( 'How the AI writes, and what is ready', 'davix-h2i' ),
        ) );
        // "Generate" only lists what needs nothing to start from: an image made from a description, a social image, a thumbnail.
        $make  = array( 'ai.generation.generate', 'ai.generation.social', 'ai.generation.thumbnail' );

        // On this tab: the settings and the status. The rules for new uploads are on the Automatic tab; the work itself is in the Media Library sidebar (and "Generate" for something new).
        $c->add_subtab( 'ai', array( 'id' => 'settings', 'label' => __( 'Settings', 'davix-h2i' ), 'order' => 10, 'render' => array( $this, 'settings' ) ) );
        $c->add_subtab( 'ai', array( 'id' => 'status', 'label' => __( 'Status', 'davix-h2i' ), 'order' => 20, 'render' => array( $this, 'status' ) ) );

        $images = array( 'image/jpeg' => 'JPEG', 'image/png' => 'PNG', 'image/webp' => 'WebP', 'image/gif' => 'GIF', 'image/avif' => 'AVIF' );
        $c->add_auto_action( array( 'id' => 'ai.content.alt-text', 'group' => 'ai', 'order' => 30, 'accepts' => array( 'image/' ), 'types' => $images,
            'skip' => function ( $id ) {
                return '' !== (string) get_post_meta( $id, '_wp_attachment_image_alt', true );
            } ) );
        $c->add_auto_action( array( 'id' => 'ai.content.caption', 'group' => 'ai', 'order' => 31, 'accepts' => array( 'image/' ), 'types' => $images ) );
        $c->add_auto_action( array( 'id' => 'ai.content.tags', 'group' => 'ai', 'order' => 32, 'accepts' => array( 'image/' ), 'types' => $images ) );
        $c->add_auto_action( array( 'id' => 'ai.content.title', 'label' => __( 'Image title', 'davix-h2i' ), 'description' => __( 'Give new images a clear title.', 'davix-h2i' ), 'group' => 'ai', 'order' => 34, 'accepts' => array( 'image/' ), 'types' => $images ) );
        $c->add_auto_action( array( 'id' => 'ai.content.seo', 'description' => __( 'Write a search title, description and keywords for new images and PDFs.', 'davix-h2i' ), 'group' => 'ai', 'order' => 35, 'accepts' => array( 'image/', 'application/pdf' ), 'types' => $images + array( 'application/pdf' => 'PDF' ) ) );
        $c->add_auto_action( array( 'id' => 'ai.documents.summarize', 'label' => __( 'Summary of a document', 'davix-h2i' ), 'description' => __( 'Write a short summary of every new PDF or text file.', 'davix-h2i' ), 'group' => 'ai', 'order' => 36, 'accepts' => array( 'application/pdf', 'text/' ), 'types' => array( 'application/pdf' => 'PDF', 'text/plain' => 'Text' ) ) );
        $c->add_auto_action( array( 'id' => 'ai.images.moderate', 'description' => __( 'Check new images for unsafe content.', 'davix-h2i' ), 'group' => 'ai', 'order' => 33, 'accepts' => array( 'image/' ), 'types' => $images ) );

        // The AI actions that make a new picture from the uploaded one.
        $c->auto_operations( array( 'ai.generation.product', 'ai.generation.background', 'ai.enhancement.upscale' ), array( 'group' => 'ai', 'order' => 40 ) );

        // The Media Library sidebar: the AI actions that change a picture are in its Image tab and Analyze tab; what is written about a file is in the Write tab.
        $c->add_drawer_tab( array( 'id' => 'write', 'label' => __( 'Write', 'davix-h2i' ), 'order' => 15, 'mimes' => array(), 'norun' => true, 'render' => function () {
            echo '<div data-dvx-file-fields></div>';
        } ) );
        // "Generate" (next to "Add Media File") opens the sidebar with nothing chosen: this tab makes a new AI image.
        $c->add_drawer_tab( array( 'id' => 'ai', 'label' => __( 'AI', 'davix-h2i' ), 'order' => 30, 'kind' => 'ops', 'mimes' => array(), 'operations' => array(), 'create' => $make ) );

        $c->add_cli( 'alt-text', Cli\AltTextCommand::class );
    }

    /** Language and tone from the settings, when the call does not set them. */
    public function default_params( $params, $operation ) {
        if ( 0 !== strpos( (string) $operation, 'ai.' ) ) {
            return $params;
        }
        $o = Options::section( 'ai' );
        foreach ( array( 'language', 'tone' ) as $key ) {
            if ( ! isset( $params[ $key ] ) && '' !== $o[ $key ] && \DavixWP\Operations\Contract::has_field( $operation, $key ) ) {
                $params[ $key ] = $o[ $key ];
            }
        }
        return $params;
    }

    public function settings() {
        Ui::form_open( 'ai' );
        Ui::panel_open( __( 'AI settings', 'davix-h2i' ), array( 'save' => true, 'lead' => __( 'How the AI writes: the language and the style.', 'davix-h2i' ) ) );
        Ui::card_open( __( 'Writing', 'davix-h2i' ) );
        Ui::rows( array(
            array( 'name' => 'ai.language', 'type' => 'select', 'label' => __( 'Language', 'davix-h2i' ), 'options' => self::language_options(), 'help' => __( 'The main language of your website: the AI writes in it. When it is not set, the AI decides and normally follows the language of the content.', 'davix-h2i' ) ),
            array( 'name' => 'ai.tone', 'type' => 'select', 'label' => __( 'Tone', 'davix-h2i' ), 'options' => array_merge( array( '' => __( 'Default', 'davix-h2i' ) ), array_slice( self::TONES, 1 ) ), 'help' => __( 'The style of the text. Default leaves it to the AI.', 'davix-h2i' ) ),
        ) );
        Ui::card_close();
        Ui::panel_close();
        Ui::form_close();
    }

    public function status() {
        Ui::panel_open( __( 'AI status', 'davix-h2i' ), array( 'lead' => __( 'Which AI features are ready right now. This comes straight from your Davix H2I service.', 'davix-h2i' ) ) );
        $snap = LimitsService::snapshot();
        if ( empty( $snap['ai']['features_by_family'] ) ) {
            Ui::empty_state( __( 'AI status is not available yet.', 'davix-h2i' ) );
            Ui::panel_close();
            return;
        }
        $mine = $this->manifest['operations'];
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Feature', 'davix-h2i' ) . '</th><th>' . esc_html__( 'In your plan', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Readiness', 'davix-h2i' ) . '</th></tr></thead><tbody>';
        $context = \DavixWP\Core\Services::get( 'context' );
        foreach ( $mine as $id ) {
            $def   = $context->operation( $id );
            $state = CapabilityGate::state( $id );
            $ready = CapabilityGate::readiness( $id );
            echo '<tr><td>' . esc_html( $def ? $def['label'] : $id ) . '</td><td>' . ( CapabilityGate::LOCKED === $state ? Ui::badge( __( 'Not included', 'davix-h2i' ), 'warning' ) : Ui::badge( __( 'Included', 'davix-h2i' ), 'success' ) ) . '</td><td>'; // phpcs:ignore WordPress.Security.EscapeOutput
            if ( 'production-ready' === $ready ) {
                echo Ui::badge( __( 'Ready', 'davix-h2i' ), 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput
            } elseif ( 'feature-unavailable' === $ready ) {
                echo Ui::badge( __( 'Unavailable', 'davix-h2i' ), 'danger' ); // phpcs:ignore WordPress.Security.EscapeOutput
            } elseif ( $ready ) {
                echo Ui::badge( __( 'Beta', 'davix-h2i' ), 'info' ); // phpcs:ignore WordPress.Security.EscapeOutput
            } else {
                echo '-';
            }
            echo '</td></tr>';
        }
        echo '</tbody></table></div>';
        Ui::panel_close();
    }

    /** The Language list: not set first, then the site's own language (when the AI supports it), then every language by name. */
    private static function language_options() {
        $options = array( '' => __( 'Not set (the AI decides)', 'davix-h2i' ) );
        $site    = self::language_code( get_locale() );
        if ( isset( self::LANGUAGES[ $site ] ) ) {
            /* translators: %s: language name */
            $options[ $site ] = sprintf( __( 'My website: %s', 'davix-h2i' ), self::LANGUAGES[ $site ] );
        }
        foreach ( self::LANGUAGES as $code => $name ) {
            if ( ! isset( $options[ $code ] ) ) {
                $options[ $code ] = $name;
            }
        }
        return $options;
    }

    /** "fr_CA" or "fr-CA" -> "fr"; '' when it is not a language the list knows. */
    private static function language_code( $value ) {
        $code = strtolower( (string) strtok( str_replace( '_', '-', (string) $value ), '-' ) );
        return isset( self::LANGUAGES[ $code ] ) ? $code : '';
    }

    public static function sanitize( array $v, array $d ) {
        return array(
            'language' => isset( $v['language'] ) ? self::language_code( $v['language'] ) : '',
            'tone'     => isset( $v['tone'] ) && isset( self::TONES[ $v['tone'] ] ) ? $v['tone'] : '',
        );
    }
}
