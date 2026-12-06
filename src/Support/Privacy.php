<?php
/**
 * What a site owner should tell visitors: the suggested text for the site's privacy policy (Settings > Privacy in WordPress), and one place that says
 * whether files from visitors are processed at all.
 */

namespace DavixWP\Support;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

final class Privacy {

    public static function hooks() {
        add_action( 'admin_init', array( __CLASS__, 'policy_text' ) );
    }

    public static function policy_text() {
        if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
            return;
        }
        $text  = '<h2>' . esc_html__( 'Files and text sent to Davix H2I', 'davix-h2i' ) . '</h2>';
        $text .= '<p class="privacy-policy-tutorial">' . esc_html__( 'Suggested wording. Check it against how you use the plugin, then copy what applies into your policy.', 'davix-h2i' ) . '</p>';
        $text .= '<p>' . esc_html__( 'When pictures, PDFs or other files are uploaded to this site, they can be sent to Davix H2I (davixlabs.io), our image and document processing service, to make them smaller, convert them, add a watermark or describe them. The file is processed and the result is returned to this site. Davix H2I does not use the files for any other purpose.', 'davix-h2i' ) . '</p>';
        $text .= '<p>' . esc_html__( 'Files uploaded by visitors through forms are only sent when the site owner has turned this on.', 'davix-h2i' ) . '</p>';
        wp_add_privacy_policy_content( 'Davix H2I', wp_kses_post( wpautop( $text, false ) ) );
    }
}
