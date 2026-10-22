<?php

namespace DavixWP\Modules\Bulk;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Which attachments a bulk run touches, found with one indexed query that walks the library in id order (so a library of any size can be done in small
 * steps without loading it all at once).
 */
final class Scope {

    /**
     * @param array $item  a Catalog entry
     * @param string $scope todo | all | recent | products
     * @return array{sql:string,args:array} the part after FROM/JOIN: conditions on p (posts)
     */
    private static function parts( array $item, $scope ) {
        global $wpdb;
        $join  = '';
        $where = array( "p.post_type = 'attachment'", "p.post_status = 'inherit'" );
        $args  = array();

        $likes = array();
        foreach ( $item['mimes'] as $mime ) {
            $likes[] = 'p.post_mime_type = %s';
            $args[]  = $mime;
        }
        $where[] = '(' . implode( ' OR ', $likes ) . ')';

        if ( 'todo' === $scope ) {
            if ( 'alt' === $item['done'] ) {
                $join   .= " LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_wp_attachment_image_alt'";
                $where[] = "(m.meta_id IS NULL OR m.meta_value = '')";
            } else {
                $join   .= " LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s";
                $args    = array_merge( array( $item['done'] ), $args ); // the join comes first in the statement
                $where[] = 'm.meta_id IS NULL';
            }
        } elseif ( 'recent' === $scope ) {
            $where[] = 'p.post_date_gmt >= %s';
            $args[]  = gmdate( 'Y-m-d H:i:s', time() - 30 * DAY_IN_SECONDS );
        } elseif ( 'products' === $scope ) {
            $where[] = "p.post_parent IN (SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('product','product_variation'))";
        }
        return array( 'join' => $join, 'where' => implode( ' AND ', $where ), 'args' => $args );
    }

    public static function count( array $item, $scope ) {
        global $wpdb;
        $q   = self::parts( $item, $scope );
        $sql = "SELECT COUNT(*) FROM {$wpdb->posts} p{$q['join']} WHERE {$q['where']}";
        return (int) $wpdb->get_var( $wpdb->prepare( $sql, $q['args'] ) ); // phpcs:ignore WordPress.DB
    }

    /** Up to $limit ids bigger than $after, in id order. */
    public static function next( array $item, $scope, $after, $limit ) {
        global $wpdb;
        $q    = self::parts( $item, $scope );
        $sql  = "SELECT p.ID FROM {$wpdb->posts} p{$q['join']} WHERE {$q['where']} AND p.ID > %d ORDER BY p.ID ASC LIMIT %d";
        $args = array_merge( $q['args'], array( (int) $after, (int) $limit ) );
        return array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare( $sql, $args ) ) ); // phpcs:ignore WordPress.DB
    }
}
