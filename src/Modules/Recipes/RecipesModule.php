<?php

namespace DavixWP\Modules\Recipes;

use DavixWP\Admin\Ui;
use DavixWP\Core\Context;
use DavixWP\Core\Module;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Recipes: the list is in Library, Recipes (rename, delete, run on files); a recipe is also run from the Media Library sidebar on the files you picked. They
 * are made in the rule editor of the Automatic tab ("Save these settings as a recipe"), where the settings of every action are.
 */
final class RecipesModule extends Module {

    public function register( Context $c ) {
        $c->add_subtab( 'library', array( 'id' => 'recipes', 'label' => __( 'Recipes', 'davix-h2i' ), 'order' => 5, 'render' => array( $this, 'page' ) ) );
        $c->add_drawer_tab(
            array(
                'id'     => 'recipes',
                'label'  => __( 'Recipes', 'davix-h2i' ),
                'order'  => 35,
                'mimes'  => array(),
                'norun'  => true,
                'render' => array( $this, 'drawer' ),
            )
        );
        $c->add_assets(
            'davix-h2i-recipes',
            array(
                'css'     => array( 'modules/recipes/recipes' ),
                'js'      => array( 'modules/recipes/recipes' ),
                'screens' => array( 'tab:library', 'drawer' ),
            )
        );
    }

    /** Library > Recipes. */
    public function page() {
        Ui::panel_open( __( 'Recipes', 'davix-h2i' ), array( 'lead' => __( 'A recipe is a named piece of work: an action with its settings. Run it on files you choose, or use it in an automatic rule so that changing it changes every rule that uses it.', 'davix-h2i' ) ) );
        echo '<div data-dvx-recipes-page><div class="dvs-empty-state"><p>' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div></div>';
        echo '<p class="description dvx-recipes-how">' . esc_html__( 'To make a recipe: open Automatic, press "New rule", set the work, and choose "Save these settings as a recipe". A recipe that was made for pictures works on pictures, one for PDFs on PDFs.', 'davix-h2i' ) . '</p>';
        Ui::panel_close();
    }

    /** The Recipes tab of the Media Library sidebar. */
    public function drawer() {
        echo '<div class="dvx-recipes-drawer" data-dvx-recipes-drawer>';
        echo '<p class="description">' . esc_html__( 'Tick the recipes to run on the files you chose, then press Run. They run one after the other, in the background. A recipe that does not fit a file (a picture recipe on a PDF) is skipped for that file.', 'davix-h2i' ) . '</p>';
        echo '<div data-dvx-recipes-list><p class="dvx-muted">' . esc_html__( 'Loading…', 'davix-h2i' ) . '</p></div>';
        echo '<div class="dvx-toolbar"><button type="button" class="dvs-save-button" data-dvx-recipes-run hidden>' . esc_html__( 'Run', 'davix-h2i' ) . '</button></div>';
        echo '</div>';
    }
}
