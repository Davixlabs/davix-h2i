<?php

namespace DavixWP\Modules\Library;

use DavixWP\Admin\Components\FilterBar;
use DavixWP\Admin\Ui;
use DavixWP\Connection\ClientFactory;
use DavixWP\Connection\ErrorMapper;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\Core\Options;
use DavixWP\Rest\Api;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Presets and templates saved in the customer's Davix H2I account. The same ones the Dashboard and Studio show: whatever is
 * saved here appears there and the other way round. Presets are edited with the same option fields as the action itself.
 */
final class LibraryModule extends Module {

    /** @var Context */
    private $context;

    public function register( Context $c ) {
        $this->context = $c;
        $c->add_tab( array(
            'id' => 'library', 'label' => __( 'Library', 'davix-h2i' ), 'icon' => 'dashicons-portfolio', 'group' => 'work', 'order' => 6,
            'desc' => __( 'Presets and templates saved in your account', 'davix-h2i' ),
        ) );
        $c->add_subtab( 'library', array( 'id' => 'presets', 'label' => __( 'Presets', 'davix-h2i' ), 'order' => 10, 'render' => array( $this, 'presets' ) ) );
        $c->add_subtab( 'library', array( 'id' => 'templates', 'label' => __( 'Templates', 'davix-h2i' ), 'order' => 20, 'render' => array( $this, 'templates' ) ) );
        $c->add_rest( array( $this, 'routes' ) );
        $c->add_assets( 'davix-h2i-library', array( 'css' => array(), 'js' => array( 'modules/library/library' ), 'screens' => array( 'tab:library' ) ) );
    }

    private function call( $id, array $params = array() ) {
        try {
            return array( 'ok' => true, 'data' => ClientFactory::make()->call( $id, $params )->data );
        } catch ( \Throwable $e ) {
            $m = ErrorMapper::map( $e );
            return array( 'ok' => false, 'message' => $m['message'], 'code' => $m['code'] );
        }
    }

    private static function object_param( \WP_REST_Request $r, $key ) {
        $value = $r->get_param( $key );
        if ( is_string( $value ) ) {
            $value = json_decode( $value, true );
        }
        return is_array( $value ) ? $value : null;
    }

    /** The note a variable carries when this plugin fills it in by itself. */
    const FILLED = 'Filled in by the WordPress plugin. Anywhere else it is asked for.';

    /** A variable the plugin fills in by itself (a site or post detail, the address of an image of a product ...). */
    private static function is_plugin_variable( $name ) {
        return (bool) apply_filters( 'davix_h2i_is_plugin_variable', false, (string) $name );
    }

    /**
     * A template saved from here: the plugin's own {variables} become {{variables}} of the template, declared with a note, so Studio and the API ask for them
     * (nothing there can fill them in). Nothing changes for the ones the person wrote as {{variables}}.
     *
     * @return array html, css, variables
     */
    private static function for_account( $html, $css, array $vars ) {
        $declared = wp_list_pluck( $vars, 'name' );
        $turn     = function ( $text ) use ( &$vars, &$declared ) {
            return preg_replace_callback( '/(?<!\{)\{([a-z][a-z0-9_]*)\}(?!\})/', function ( $m ) use ( &$vars, &$declared ) {
                if ( ! self::is_plugin_variable( $m[1] ) ) {
                    return $m[0];
                }
                if ( ! in_array( $m[1], $declared, true ) ) {
                    $declared[] = $m[1];
                    $vars[]     = array( 'name' => $m[1], 'required' => false, 'description' => self::FILLED );
                }
                return '{{' . $m[1] . '}}';
            }, (string) $text );
        };
        return array( 'html' => $turn( $html ), 'css' => $turn( $css ), 'variables' => $vars );
    }

    /**
     * A template shown here: the variables the plugin fills in come back as plain {variables} and are not listed, so they are never asked for.
     * The same template in Studio or through the API still asks for them.
     */
    private static function for_plugin( array $t ) {
        $own = array();
        foreach ( isset( $t['variables'] ) && is_array( $t['variables'] ) ? $t['variables'] : array() as $v ) {
            if ( is_array( $v ) && isset( $v['name'] ) && self::is_plugin_variable( $v['name'] ) ) {
                $own[] = $v['name'];
            }
        }
        if ( ! $own ) {
            return $t;
        }
        foreach ( array( 'html', 'css' ) as $key ) {
            if ( isset( $t[ $key ] ) && is_string( $t[ $key ] ) ) {
                foreach ( $own as $name ) {
                    $t[ $key ] = str_replace( '{{' . $name . '}}', '{' . $name . '}', $t[ $key ] );
                }
            }
        }
        $t['variables'] = array_values( array_filter( $t['variables'], function ( $v ) use ( $own ) {
            return ! ( is_array( $v ) && isset( $v['name'] ) && in_array( $v['name'], $own, true ) );
        } ) );
        return $t;
    }

    /** Variables as the service wants them: name, default, required, description. */
    private static function clean_variables( $list ) {
        $out = array();
        foreach ( (array) $list as $v ) {
            if ( ! is_array( $v ) || empty( $v['name'] ) ) {
                continue;
            }
            $row = array( 'name' => sanitize_text_field( $v['name'] ), 'required' => ! empty( $v['required'] ), 'description' => isset( $v['description'] ) ? sanitize_text_field( $v['description'] ) : '' );
            if ( isset( $v['default'] ) && '' !== (string) $v['default'] ) {
                $row['default'] = (string) $v['default'];
            }
            $out[] = $row;
        }
        return $out;
    }

    public function routes() {
        // ---- presets
        Api::route( '/library/presets', 'GET', function () {
            return $this->call( 'presets' );
        } );
        Api::route( '/library/presets', 'POST', function ( \WP_REST_Request $r ) {
            $params = self::object_param( $r, 'parameters' );
            if ( null === $params ) {
                return Api::error( __( 'The settings are not valid.', 'davix-h2i' ) );
            }
            return $this->call( 'presets.post', array( 'name' => sanitize_text_field( $r->get_param( 'name' ) ), 'endpoint' => sanitize_text_field( $r->get_param( 'endpoint' ) ), 'parameters' => (object) $params ) );
        }, 'manage' );
        Api::route( '/library/presets/(?P<id>[A-Za-z0-9_\-]+)', 'PUT', function ( \WP_REST_Request $r ) {
            $params = self::object_param( $r, 'parameters' );
            if ( null === $params ) {
                return Api::error( __( 'The settings are not valid.', 'davix-h2i' ) );
            }
            return $this->call( 'presets.{id}.put', array( 'id' => (string) $r['id'], 'name' => sanitize_text_field( $r->get_param( 'name' ) ), 'parameters' => (object) $params ) );
        }, 'manage' );
        Api::route( '/library/presets/(?P<id>[A-Za-z0-9_\-]+)', 'DELETE', function ( \WP_REST_Request $r ) {
            return $this->call( 'presets.{id}.delete', array( 'id' => (string) $r['id'] ) );
        }, 'manage' );

        // ---- templates
        Api::route( '/library/templates', 'GET', function () {
            $res = $this->call( 'templates', array( 'kind' => 'html' ) );
            if ( $res['ok'] && isset( $res['data']['results'] ) ) {
                $res['data']['results'] = array_map( array( __CLASS__, 'for_plugin' ), (array) $res['data']['results'] );
            }
            return $res;
        } );
        Api::route( '/library/templates/(?P<id>[A-Za-z0-9_\-]+)', 'GET', function ( \WP_REST_Request $r ) {
            $res = $this->call( 'templates.{id}', array( 'id' => (string) $r['id'] ) );
            if ( $res['ok'] && is_array( $res['data'] ) ) {
                $res['data'] = self::for_plugin( $res['data'] );
            }
            return $res;
        } );
        Api::route( '/library/templates', 'POST', function ( \WP_REST_Request $r ) {
            $made = self::for_account( (string) $r->get_param( 'html' ), (string) $r->get_param( 'css' ), self::clean_variables( $r->get_param( 'variables' ) ) );
            $body = array(
                'name' => sanitize_text_field( $r->get_param( 'name' ) ),
                'kind' => 'html',
                'html' => $made['html'],
                'css'  => $made['css'],
            );
            if ( '' !== (string) $r->get_param( 'description' ) ) {
                $body['description'] = sanitize_text_field( $r->get_param( 'description' ) );
            }
            if ( $made['variables'] ) {
                $body['variables'] = $made['variables'];
            }
            return $this->call( 'templates.post', $body );
        }, 'manage' );
        Api::route( '/library/templates/(?P<id>[A-Za-z0-9_\-]+)', 'PUT', function ( \WP_REST_Request $r ) {
            $made = self::for_account( (string) $r->get_param( 'html' ), (string) $r->get_param( 'css' ), self::clean_variables( $r->get_param( 'variables' ) ) );
            return $this->call(
                'templates.{id}.put',
                array(
                    'id'          => (string) $r['id'],
                    'name'        => sanitize_text_field( $r->get_param( 'name' ) ),
                    'description' => sanitize_text_field( (string) $r->get_param( 'description' ) ),
                    'html'        => $made['html'],
                    'css'         => $made['css'],
                    'variables'   => $made['variables'],
                )
            );
        }, 'manage' );
        Api::route( '/library/templates/(?P<id>[A-Za-z0-9_\-]+)', 'DELETE', function ( \WP_REST_Request $r ) {
            return $this->call( 'templates.{id}.delete', array( 'id' => (string) $r['id'] ) );
        }, 'manage' );
        Api::route( '/library/templates/(?P<id>[A-Za-z0-9_\-]+)/use', 'POST', function ( \WP_REST_Request $r ) {
            $res = $this->call( 'templates.{id}', array( 'id' => (string) $r['id'] ) );
            if ( ! $res['ok'] ) {
                return $res;
            }
            $t = self::for_plugin( (array) $res['data'] );
            Options::update( 'render', array( 'html' => isset( $t['html'] ) ? (string) $t['html'] : '', 'css' => isset( $t['css'] ) ? (string) $t['css'] : '' ) );
            return array( 'ok' => true );
        }, 'manage' );
    }

    // ------------------------------------------------------------------ screens
    /** The button that makes a new one, and the search and filter button of the list. */
    private function toolbar( $button_label, $kind, array $ops = array() ) {
        $new = current_user_can( 'manage_options' ) ? '<button type="button" class="dvs-save-button" data-lb-new>' . esc_html( $button_label ) . '</button>' : '';
        $fields = array();
        if ( 'presets' === $kind ) {
            $kinds = array( '' => __( 'All kinds', 'davix-h2i' ), 'images' => __( 'Images', 'davix-h2i' ), 'ai' => __( 'AI', 'davix-h2i' ), 'pdf' => __( 'PDF', 'davix-h2i' ), 'render' => __( 'Render', 'davix-h2i' ), 'documents' => __( 'Documents', 'davix-h2i' ) );
            $actions = array( '' => __( 'Any action', 'davix-h2i' ) );
            foreach ( $ops as $op ) {
                $actions[ $op['id'] ] = $op['label'];
            }
            $fields[] = array( 'label' => __( 'Kind of work', 'davix-h2i' ), 'attr' => 'data-lb-filter="group"', 'options' => $kinds );
            $fields[] = array( 'label' => __( 'Action', 'davix-h2i' ), 'attr' => 'data-lb-filter="endpoint"', 'options' => $actions );
        } else {
            $fields[] = array( 'label' => __( 'Variables', 'davix-h2i' ), 'attr' => 'data-lb-filter="vars"', 'options' => array( '' => __( 'Any', 'davix-h2i' ), 'with' => __( 'With variables', 'davix-h2i' ), 'without' => __( 'Without variables', 'davix-h2i' ) ) );
        }
        $fields[] = array( 'label' => __( 'Updated from', 'davix-h2i' ), 'type' => 'date', 'attr' => 'data-lb-filter="from"' );
        $fields[] = array( 'label' => __( 'Updated to', 'davix-h2i' ), 'type' => 'date', 'attr' => 'data-lb-filter="to"' );
        echo '<div class="dvx-toolbar" style="margin-bottom:16px;align-items:flex-start">' . $new . '<span class="dvx-muted" data-lb-limit></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
        FilterBar::render(
            array(
                'id'     => 'library-' . $kind,
                'search' => array( 'attr' => 'data-lb-filter="search"', 'placeholder' => 'presets' === $kind ? __( 'Search a preset', 'davix-h2i' ) : __( 'Search a template', 'davix-h2i' ) ),
                'fields' => $fields,
            )
        );
    }

    private function editor_open( $title ) {
        echo '<div class="dvs-drawer-backdrop" data-lb-backdrop hidden></div>';
        echo '<aside class="dvs-drawer dvx-side-drawer dvx-side-drawer--wide davix-admin davix-h2i-theme" data-lb-editor data-davix-doc="davix-h2i/drawer/preset" hidden role="dialog" aria-modal="true" aria-label="' . esc_attr( $title ) . '">';
        echo '<div class="dvs-drawer-header"><div class="dvs-drawer-brand"><h2 class="dvs-drawer-title" data-lb-editor-title>' . esc_html( $title ) . '</h2></div>';
        echo '<button type="button" class="dvs-drawer-close" data-lb-close aria-label="' . esc_attr__( 'Close', 'davix-h2i' ) . '"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></div>';
        echo '<div class="dvs-drawer-body dvx-side-drawer__body" data-lb-editor-body>';
    }

    private function editor_close( $extra_foot = '' ) {
        echo '</div><div class="dvs-drawer-footer dvx-side-drawer__foot">';
        echo '<button type="button" class="dvs-save-button" data-lb-save>' . esc_html__( 'Save', 'davix-h2i' ) . '</button>';
        echo $extra_foot; // phpcs:ignore WordPress.Security.EscapeOutput -- built here
        echo '<button type="button" class="dvs-btn dvs-btn--danger" data-lb-delete hidden>' . esc_html__( 'Delete', 'davix-h2i' ) . '</button>';
        echo '</div></aside>';
    }

    public function presets() {
        $ops = array();
        foreach ( $this->context->operations() as $id => $def ) {
            if ( ! empty( $def['fields'] ) ) {
                $ops[] = array( 'id' => $id, 'label' => $def['label'], 'group' => isset( $def['group'] ) ? $def['group'] : '' );
            }
        }
        Ui::panel_open( __( 'Presets', 'davix-h2i' ), array( 'lead' => __( 'Saved sets of options for an action. They live in your Davix H2I account, so the Dashboard and Studio show the same presets.', 'davix-h2i' ) ) );
        echo '<div data-lb-root="presets" data-ops="' . esc_attr( wp_json_encode( $ops ) ) . '">';
        $this->toolbar( __( 'New preset', 'davix-h2i' ), 'presets', $ops );
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Name', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Action', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Updated', 'davix-h2i' ) . '</th></tr></thead><tbody data-lb-body><tr><td colspan="3"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></td></tr></tbody></table></div>';
        $this->editor_open( __( 'Preset', 'davix-h2i' ) );
        echo '<div class="davix-h2i-field-group">' . Ui::label_html( 'lb-name', __( 'Name', 'davix-h2i' ), __( 'A name to find the preset by, for example "Product photos". Presets live in your Davix H2I account, so the Dashboard and Studio show the same ones.', 'davix-h2i' ) ) . '<input type="text" id="lb-name" class="davix-h2i-input" maxlength="100" data-lb-field="name" placeholder="' . esc_attr__( 'Product photos', 'davix-h2i' ) . '" /></div>';
        echo '<div class="davix-h2i-field-group">' . Ui::label_html( 'lb-endpoint', __( 'Action', 'davix-h2i' ), __( 'The action the preset is for. A preset belongs to one action and cannot be moved to another. Choose it first: its settings appear below.', 'davix-h2i' ) ) . '<select id="lb-endpoint" class="davix-h2i-select" data-lb-field="endpoint"></select></div>';
        echo '<div data-lb-params></div>';
        $this->editor_close();
        echo '</div>';
        Ui::panel_close();
    }

    public function templates() {
        Ui::panel_open( __( 'Templates', 'davix-h2i' ), array( 'lead' => __( 'HTML documents with {{variables}} that you render later. They live in your account, so the Dashboard and Studio show the same templates.', 'davix-h2i' ) ) );
        echo '<div data-lb-root="templates">';
        $this->toolbar( __( 'New template', 'davix-h2i' ), 'templates' );
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'Name', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Variables', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Updated', 'davix-h2i' ) . '</th></tr></thead><tbody data-lb-body><tr><td colspan="3"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></td></tr></tbody></table></div>';
        $this->editor_open( __( 'Template', 'davix-h2i' ) );
        echo '<div class="davix-h2i-field-group">' . Ui::label_html( 'lb-name', __( 'Name', 'davix-h2i' ), __( 'A name to find the template by, for example "Social card". Templates live in your Davix H2I account, so the Dashboard and Studio show the same ones.', 'davix-h2i' ) ) . '<input type="text" id="lb-name" class="davix-h2i-input" maxlength="100" data-lb-field="name" placeholder="' . esc_attr__( 'Social card', 'davix-h2i' ) . '" /></div>';
        echo '<div class="davix-h2i-field-group">' . Ui::label_html( 'lb-description', __( 'Description', 'davix-h2i' ), __( 'One line that says what the template is for. It is only shown in lists, to help you choose.', 'davix-h2i' ) ) . '<input type="text" id="lb-description" class="davix-h2i-input" maxlength="300" data-lb-field="description" placeholder="' . esc_attr__( 'A 1200 by 630 card with the title of the post', 'davix-h2i' ) . '" /></div>';
        $tpl_hint = array(
            'html' => array( __( 'The page the template makes. Write ordinary HTML. A word in double braces, such as {{title}}, becomes a variable that you fill in each time you use the template.', 'davix-h2i' ), '<h1>{{title}}</h1>' ),
            'css'  => array( __( 'The look of the page: colours, fonts and sizes, written as CSS. {{variables}} work here too. Leave it empty if the HTML has its own styles.', 'davix-h2i' ), 'h1 { font-family: sans-serif; }' ),
        );
        foreach ( array( 'html' => 'HTML', 'css' => 'CSS' ) as $key => $label ) {
            echo '<div class="davix-h2i-field-group davix-h2i-field-row--stacked"><div class="davix-h2i-field-header">' . Ui::label_html( 'lb-' . $key, $label, $tpl_hint[ $key ][0] );
            echo '<button type="button" class="dvs-icon-btn dvs-icon-btn--ghost" data-dvx-expand="#lb-' . esc_attr( $key ) . '" data-expand-title="' . esc_attr( $label ) . '" aria-label="' . esc_attr__( 'Expand to full-screen editor', 'davix-h2i' ) . '" title="' . esc_attr__( 'Expand to full-screen editor', 'davix-h2i' ) . '"><span class="dashicons dashicons-fullscreen-alt" aria-hidden="true"></span></button></div>';
            echo '<textarea id="lb-' . esc_attr( $key ) . '" rows="10" class="davix-h2i-textarea dvs-code-editor-textarea dvs-scrollbar" spellcheck="false" data-lb-field="' . esc_attr( $key ) . '" placeholder="' . esc_attr( $tpl_hint[ $key ][1] ) . '"></textarea></div>';
        }
        echo '<div class="davix-h2i-field-group">' . Ui::label_html( '', __( 'Variables', 'davix-h2i' ), __( 'Found by themselves from the {{names}} in your HTML. Give each one a default value, and say if it must be filled in whenever the template is used.', 'davix-h2i' ) ) . '<div class="dvx-vars" data-lb-vars></div></div>';
        $this->editor_close( '<button type="button" class="dvs-btn" data-lb-use hidden>' . esc_html__( 'Use in H2I Render', 'davix-h2i' ) . '</button>' );
        echo '</div>';
        Ui::panel_close();
    }
}
