<?php
/**
 * Davix H2I datasets for the Davix Storage platform. Loaded only when Davix AI Engine's storage kit is active.
 *
 * @package DavixH2I
 */

defined( 'ABSPATH' ) || exit;

if ( ! class_exists( 'Davix_H2I_Storage_Manager' ) ) :

class Davix_H2I_Storage_Manager extends Davix_Storage_Manager_Base {

    /** @var Davix_H2I_Storage_Manager|null */
    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        parent::__construct( 'h2i', __( 'Davix H2I', 'davix-h2i' ) );

        $uploads = wp_get_upload_dir();
        $ubase   = rtrim( (string) ( $uploads['basedir'] ?? '' ), '/\\' );
        $url     = admin_url( 'admin.php?page=davix-h2i' );
        $own     = __( 'Cleaned by Davix H2I itself on its daily schedule. Change the retention in Davix H2I > Settings.', 'davix-h2i' );

        $this->register_dataset( 'history', [
            'label'                   => __( 'Image history', 'davix-h2i' ),
            'provider'                => new Davix_Storage_Provider_Wpdb( 'created_at', 'datetime' ),
            'target'                  => 'davix_h2i_history',
            'protection_level'        => self::PROTECTION_LOG,
            'retention_locked_reason' => $own,
            'management_url'          => $url,
        ] );
        $this->register_dataset( 'jobs', [
            'label'                   => __( 'Job queue', 'davix-h2i' ),
            'provider'                => new Davix_Storage_Provider_Wpdb( 'created_at', 'datetime' ),
            'target'                  => 'davix_h2i_jobs',
            'protection_level'        => self::PROTECTION_TEMPORARY,
            'retention_locked_reason' => $own,
            'management_url'          => $url,
        ] );
        $this->register_dataset( 'backups', [
            'label'                   => __( 'Original image backups', 'davix-h2i' ),
            'provider'                => new Davix_Storage_Provider_Files( true ),
            'target'                  => $ubase . '/davix-h2i/backups',
            'protection_level'        => self::PROTECTION_BUSINESS,
            'retention_locked_reason' => __( 'The originals that make "Restore" possible. Removed only by you, from the Media Library or the H2I Restore tab.', 'davix-h2i' ),
            'management_url'          => $url,
        ] );
        $this->register_dataset( 'pdf', [
            'label'            => __( 'Generated PDF files', 'davix-h2i' ),
            'provider'         => new Davix_Storage_Provider_Files( true ),
            'target'           => $ubase . '/davix-h2i/pdf',
            'protection_level' => self::PROTECTION_GENERATED,
            'management_url'   => $url,
        ] );
        $this->register_dataset( 'previews', [
            'label'                   => __( 'Preview files', 'davix-h2i' ),
            'provider'                => new Davix_Storage_Provider_Files( true ),
            'target'                  => $ubase . '/davix-h2i-files/preview',
            'protection_level'        => self::PROTECTION_TEMPORARY,
            'retention_locked_reason' => __( 'Removed by Davix H2I a day after nobody came back for them.', 'davix-h2i' ),
        ] );
        $this->register_dataset( 'cache', [
            'label'                  => __( 'Cached data (temporary)', 'davix-h2i' ),
            'provider'               => new Davix_Storage_Provider_Transients(),
            'target'                 => 'davix_h2i_',
            'protection_level'       => self::PROTECTION_TEMPORARY,
            'retention_default_days' => 1,
            'max_bytes'              => 2 * 1048576,
            'note_only'              => true,
            'keeps_note'             => __( 'expired entries are removed', 'davix-h2i' ),
        ] );

        $this->register_with_central_registry();
    }
}

endif;
