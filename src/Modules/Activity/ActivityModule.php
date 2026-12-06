<?php

namespace DavixWP\Modules\Activity;

use DavixWP\Admin\Components\FilterBar;
use DavixWP\Admin\Ui;
use DavixWP\Core\Context;
use DavixWP\Core\Module;
use DavixWP\History\Repository;
use DavixWP\Jobs\Queue;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class ActivityModule extends Module {

    public function register( Context $c ) {
        $c->add_tab( array(
            'id' => 'activity', 'label' => __( 'Activity', 'davix-h2i' ), 'icon' => 'dashicons-update', 'group' => 'manage', 'order' => 10,
            'desc' => __( 'Background work and suggestions waiting for you', 'davix-h2i' ),
        ) );
        $c->add_subtab( 'activity', array( 'id' => 'jobs', 'label' => __( 'Background jobs', 'davix-h2i' ), 'order' => 10, 'render' => array( $this, 'jobs' ) ) );
        $c->add_subtab( 'activity', array( 'id' => 'review', 'label' => __( 'Review', 'davix-h2i' ), 'order' => 20, 'render' => array( $this, 'review' ) ) );
        $c->add_assets( 'davix-h2i-activity', array(
            'css' => array( 'modules/activity/activity' ), 'js' => array( 'modules/activity/activity' ), 'screens' => array( 'tab:activity' ),
        ) );
    }

    public function jobs() {
        $counts = Queue::counts();
        $paused = Queue::paused();
        $actions = '<button type="button" class="dvs-btn" data-ac-run>' . esc_html__( 'Run now', 'davix-h2i' ) . '</button>'
            . '<button type="button" class="dvs-btn" data-ac-retry>' . esc_html__( 'Retry failed', 'davix-h2i' ) . '</button>'
            . '<button type="button" class="dvs-btn" data-ac-clear>' . esc_html__( 'Clear finished', 'davix-h2i' ) . '</button>';
        Ui::panel_open( __( 'Background jobs', 'davix-h2i' ), array( 'actions' => $actions, 'lead' => __( 'Uploads and bulk runs wait here and run in the background, so your site never slows down.', 'davix-h2i' ) ) );
        echo '<div data-ac-root>';
        echo '<div class="dvx-callout is-warning' . ( $paused ? '' : ' dvx-hidden' ) . '" data-ac-paused data-dvx-explain="' . esc_attr( ! $paused ? '' : ( 'quota' === $paused['reason'] ? 'monthly_quota_exceeded' : ( 'manual' === $paused['reason'] ? 'queue_paused' : 'invalid_api_key' ) ) ) . '"><p>' . esc_html( Queue::pause_text( $paused ? $paused['reason'] : '' ) ) . '</p><div class="dvx-callout__actions"><button type="button" class="dvs-btn" data-ac-resume>' . esc_html__( 'Resume', 'davix-h2i' ) . '</button></div></div>';
        echo '<div class="dvx-stats" data-ac-stats>';
        foreach ( array( 'queued' => __( 'Waiting', 'davix-h2i' ), 'running' => __( 'Running', 'davix-h2i' ), 'done' => __( 'Done', 'davix-h2i' ), 'failed' => __( 'Failed', 'davix-h2i' ) ) as $key => $label ) {
            Ui::stat( $label, number_format_i18n( $counts[ $key ] + ( 'running' === $key ? $counts['waiting_remote'] : 0 ) ) );
        }
        echo '</div>';
        echo '<div style="margin-top:16px">';
        FilterBar::render(
            array(
                'id'     => 'jobs',
                'search' => array( 'attr' => 'data-ac-filter="search"', 'placeholder' => __( 'Search a file or an action', 'davix-h2i' ) ),
                'fields' => array(
                    array( 'label' => __( 'Status', 'davix-h2i' ), 'attr' => 'data-ac-filter="status"', 'options' => array( '' => __( 'All', 'davix-h2i' ), 'queued' => __( 'Waiting', 'davix-h2i' ), 'running' => __( 'Running', 'davix-h2i' ), 'waiting_remote' => __( 'In the cloud', 'davix-h2i' ), 'done' => __( 'Done', 'davix-h2i' ), 'failed' => __( 'Failed', 'davix-h2i' ), 'cancelled' => __( 'Cancelled', 'davix-h2i' ) ) ),
                    array( 'label' => __( 'Kind of work', 'davix-h2i' ), 'attr' => 'data-ac-filter="group"', 'options' => array( '' => __( 'All kinds', 'davix-h2i' ), 'images' => __( 'Images', 'davix-h2i' ), 'ai' => __( 'AI', 'davix-h2i' ), 'pdfs' => __( 'PDF', 'davix-h2i' ), 'render' => __( 'Render', 'davix-h2i' ), 'documents' => __( 'Documents', 'davix-h2i' ), 'delivery' => __( 'Modern formats', 'davix-h2i' ) ) ),
                    array( 'label' => __( 'Started from', 'davix-h2i' ), 'attr' => 'data-ac-filter="source"', 'options' => array( '' => __( 'Any source', 'davix-h2i' ), 'upload' => __( 'Uploads', 'davix-h2i' ), 'publish' => __( 'Posts published or updated', 'davix-h2i' ), 'bulk' => __( 'Bulk runs', 'davix-h2i' ), 'library' => __( 'Media Library', 'davix-h2i' ), 'editor' => __( 'Editor', 'davix-h2i' ) ) ),
                    array( 'label' => __( 'From', 'davix-h2i' ), 'type' => 'date', 'attr' => 'data-ac-filter="from"' ),
                    array( 'label' => __( 'To', 'davix-h2i' ), 'type' => 'date', 'attr' => 'data-ac-filter="to"' ),
                ),
            )
        );
        echo '</div>';
        echo '<div class="dvx-table-wrap"><table class="dvx-table"><thead><tr><th>' . esc_html__( 'File', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Action', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Status', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Tries', 'davix-h2i' ) . '</th><th>' . esc_html__( 'Updated', 'davix-h2i' ) . '</th><th></th></tr></thead><tbody data-ac-body><tr><td colspan="6"><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></td></tr></tbody></table></div>';
        echo '</div>';
        Ui::panel_close();
    }

    public function review() {
        $res = Repository::query( array( 'status' => 'pending_review' ), 1, 50, 'ASC' );
        Ui::panel_open( __( 'Review', 'davix-h2i' ), array( 'lead' => __( 'Suggestions the AI made in the background (from a list or a bulk run) wait here for your approval. Each shows what is there now; untick what you do not want, then apply.', 'davix-h2i' ) ) );
        if ( ! $res['items'] ) {
            Ui::empty_state( __( 'Nothing to review.', 'davix-h2i' ), 'dashicons-yes-alt' );
            Ui::panel_close();
            return;
        }
        echo '<div class="dvx-results" data-ac-review>';
        $context = \DavixWP\Core\Services::get( 'context' );
        foreach ( $res['items'] as $row ) {
            $def  = $context->operation( $row['operation'] );
            $text = isset( $row['result']['pending']['text'] ) ? (array) $row['result']['pending']['text'] : array();
            $now  = $row['object_id'] ? \DavixWP\Media\TextWriter::current( $row['operation'], $row['object_id'] ) : array();
            $thumb = $row['object_id'] ? wp_get_attachment_image_url( $row['object_id'], 'thumbnail' ) : '';
            echo '<div class="dvx-result" data-hid="' . esc_attr( $row['id'] ) . '">';
            if ( $thumb ) {
                echo '<img src="' . esc_url( $thumb ) . '" alt="" />';
            }
            echo '<div class="dvx-result__body"><strong>' . esc_html( $def ? $def['label'] : $row['operation'] ) . '</strong> <span class="dvx-muted">' . esc_html( $row['object_title'] ) . '</span>';
            foreach ( $text as $key => $value ) {
                if ( is_array( $value ) || '' === $value ) {
                    continue;
                }
                $was = isset( $now[ $key ] ) ? trim( (string) $now[ $key ] ) : null;
                echo '<div class="davix-h2i-field-group">' . Ui::label_html( '', str_replace( '_', ' ', $key ), __( 'This is the text the AI suggests. Read it, change it if you like, and press Apply to save it. Untick "Use this" to keep what is there now.', 'davix-h2i' ) );
                if ( null !== $was ) {
                    echo '<div class="dvx-rv-was"><span>' . esc_html__( 'Now', 'davix-h2i' ) . '</span>' . ( '' !== $was ? esc_html( $was ) : '<em>' . esc_html__( 'empty', 'davix-h2i' ) . '</em>' ) . '</div>';
                }
                echo '<label class="dvx-rv-use"><input type="checkbox" class="dvx-check" data-ac-use="' . esc_attr( $key ) . '" checked /> ' . esc_html__( 'Use this', 'davix-h2i' ) . '</label><textarea class="davix-h2i-textarea" rows="2" data-ac-field="' . esc_attr( $key ) . '">' . esc_textarea( (string) $value ) . '</textarea></div>';
            }
            echo '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-ac-approve>' . esc_html__( 'Apply', 'davix-h2i' ) . '</button><button type="button" class="dvs-btn" data-ac-reject>' . esc_html__( 'Reject', 'davix-h2i' ) . '</button></div></div></div>';
        }
        echo '</div>';
        Ui::panel_close();
    }
}
