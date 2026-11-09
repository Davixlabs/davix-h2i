<?php
/**
 * Hands Davix H2I's stored data to the Davix Storage platform (Davix AI Engine) so it shows up in Storage > Data with its size.
 *
 * Nothing changes how H2I cleans up: the history, the job queue and the previews are pruned by H2I's own daily job with the retention
 * set in H2I > Settings. Without Davix AI Engine this does nothing.
 *
 * @package DavixH2I
 */

namespace DavixWP\Support;

defined( 'ABSPATH' ) || exit;

final class StorageDatasets {

    /** Called on init (priority 1) by the plugin. */
    public static function register() {
        if ( ! class_exists( 'Davix_Storage_Manager_Base' ) || ! class_exists( 'Davix_Storage_Provider_Files' ) || ! class_exists( 'Davix_Storage_Provider_Transients' ) ) {
            return;
        }
        require_once __DIR__ . '/storage-manager.php';
        \Davix_H2I_Storage_Manager::instance();
    }
}
