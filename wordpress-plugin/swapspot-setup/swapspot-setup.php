<?php
/**
 * Plugin Name: SwapSpot Setup
 * Description: Legt die gestalteten Seiten (Start, Kontakt, Abgabe, Impressum, Datenschutz), Navigation und Kategorien für SwapSpot Campus an. Einmalig ausführen, mehrfach möglich.
 * Version: 2.0
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'admin_menu', function () {
    add_menu_page( 'SwapSpot Setup', 'SwapSpot Setup', 'manage_options', 'swapspot-setup', 'swapspot_admin_page', 'dashicons-megaphone', 3 );
} );

function swapspot_admin_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;
    echo '<div class="wrap"><h1>SwapSpot Campus – Setup</h1>';

    if ( isset( $_POST['swapspot_run'] ) && check_admin_referer( 'swapspot_run_action' ) ) {
        try {
            $log = swapspot_run_setup();
            echo '<div class="notice notice-success"><p><strong>Setup durchgeführt:</strong></p><ul style="list-style:disc;margin-left:20px">';
            foreach ( $log as $l ) echo '<li>' . esc_html( $l ) . '</li>';
            echo '</ul></div>';
        } catch ( Throwable $e ) {
            echo '<div class="notice notice-error"><p><strong>Fehler:</strong> ' . esc_html( $e->getMessage() ) . ' (Zeile ' . intval( $e->getLine() ) . ')</p></div>';
        }
    }

    echo '<p>Voraussetzung: <strong>AWP Classifieds</strong> und <strong>Simple History</strong> sind aktiv. Bestehende Seiten (Start, Kontakt, Abgabe, Impressum, Datenschutz) werden <strong>überschrieben</strong>; eigene Änderungen daran gehen verloren.</p>';
    echo '<form method="post">'; wp_nonce_field( 'swapspot_run_action' );
    echo '<p><button class="button button-primary button-hero" name="swapspot_run" value="1">Setup jetzt ausführen</button></p></form>';

    echo '<h2>Testanzeigen (über das Frontend-Formular anlegen, zugleich Test USE-01)</h2><ol>
    <li><strong>City Bike · € 120</strong> – Fahrrad – Guter Zustand, 28 Zoll, 7 Gänge, Abholung Campus.</li>
    <li><strong>Analysis 1 (Forster), 10. Auflage · € 15</strong> – Bücher – Wenige Anmerkungen mit Bleistift.</li>
    <li><strong>Monitor 24 Zoll Full-HD · € 60</strong> – Technik – Inkl. HDMI-Kabel, keine Pixelfehler.</li>
    <li><strong>Schreibtischlampe LED · € 8</strong> – Möbel – Dimmbar, Kalt-/Warmweiß.</li>
    <li><strong>Mikrowelle 800 W · € 25</strong> – Sonstiges – Funktioniert einwandfrei, Abholung Mensa.</li>
    <li><strong>USB-C Dockingstation · € 35</strong> – Technik – 4 Ports, HDMI, kaum benutzt.</li></ol>
    <p><em>Jede Anzeige mit echtem Foto anlegen.</em></p></div>';
}

function swapspot_find_page_by_title( $title ) {
    $p = get_posts( array( 'post_type' => 'page', 'title' => $title, 'post_status' => 'publish', 'numberposts' => 1 ) );
    return $p ? $p[0]->ID : 0;
}

function swapspot_upsert_page( $title, $slug, $content ) {
    $existing = get_page_by_path( $slug );
    $args = array( 'post_title' => $title, 'post_name' => $slug, 'post_content' => $content, 'post_status' => 'publish', 'post_type' => 'page' );
    if ( $existing ) { $args['ID'] = $existing->ID; $id = wp_update_post( $args, true ); }
    else { $id = wp_insert_post( $args, true ); }
    if ( is_wp_error( $id ) ) throw new Exception( $id->get_error_message() );
    return $id;
}

function swapspot_run_setup() {
    $log = array();
    $dir = plugin_dir_path( __FILE__ ) . 'pages/';

    // Kategorien
    $tax = false;
    foreach ( array( 'awpcp_listing_category', 'awpcp_category' ) as $t ) if ( taxonomy_exists( $t ) ) { $tax = $t; break; }
    if ( $tax ) {
        foreach ( array( 'Fahrrad', 'Bücher', 'Technik', 'Möbel', 'Sonstiges' ) as $c ) if ( ! term_exists( $c, $tax ) ) wp_insert_term( $c, $tax );
        $log[] = 'Kategorien angelegt (' . $tax . ').';
    } else {
        $log[] = 'HINWEIS: Kategorien bitte manuell anlegen (Classifieds → Manage Categories): Fahrrad, Bücher, Technik, Möbel, Sonstiges.';
    }

    // Seiten (erst leer anlegen, um IDs zu bekommen)
    $defs = array( 'start' => 'Start', 'kontakt' => 'Kontakt', 'abgabe' => 'Abgabe', 'impressum' => 'Impressum', 'datenschutz' => 'Datenschutz' );
    $ids = array();
    foreach ( $defs as $slug => $title ) $ids[ $slug ] = swapspot_upsert_page( $title, $slug, '' );

    $browse = swapspot_find_page_by_title( 'Browse Ads' );
    $place  = swapspot_find_page_by_title( 'Place Ad' );
    if ( ! $browse || ! $place ) $log[] = 'HINWEIS: AWPCP-Seiten „Browse Ads“/„Place Ad“ nicht gefunden – Buttons und Menü sind unvollständig.';

    // Navigationsleiste oben auf jeder Seite
    $nav_items = array(
        'Start' => $ids['start'], 'Anzeigen' => $browse, 'Anzeige erstellen' => $place,
        'Kontakt' => $ids['kontakt'], 'Abgabe' => $ids['abgabe'], 'Impressum' => $ids['impressum'], 'Datenschutz' => $ids['datenschutz'],
    );
    $nav = '';

    // Inhalte aus den HTML-Dateien
    $from = 'https://www.pope-pm.net/stuja/?page_id=';
    foreach ( $defs as $slug => $title ) {
        $html = file_get_contents( $dir . $slug . '.html' );
        if ( false === $html ) throw new Exception( 'Datei fehlt: pages/' . $slug . '.html' );
        // Links auf die tatsächlichen Seiten der eigenen Installation umbiegen
        $html = str_replace( $from . '12', $browse ? get_permalink( $browse ) : home_url( '/' ), $html );
        $html = str_replace( $from . '10', $place ? get_permalink( $place ) : home_url( '/' ), $html );
        $html = str_replace( $from . '7',  $browse ? get_permalink( $browse ) : home_url( '/' ), $html );
        $html = str_replace( $from . '17', get_permalink( $ids['impressum'] ), $html );
        $content = "<!-- wp:html -->\n" . $nav . "\n" . $html . "\n<!-- /wp:html -->";
        swapspot_upsert_page( $title, $slug, $content );
    }
    $log[] = 'Seiten angelegt/aktualisiert: Start, Kontakt, Abgabe, Impressum, Datenschutz .';


    // Website-Titel
    update_option( 'blogname', 'SwapSpot Campus' );
    update_option( 'blogdescription', 'Kleinanzeigen für Studierende' );
    $log[] = 'Website-Titel geändert: „SwapSpot Campus“.';

    // Footer (Block-Theme): eigener Footer nur mit Impressum und Datenschutz
    if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
        $theme = get_stylesheet();
        $logo_svg = @file_get_contents( plugin_dir_path( __FILE__ ) . 'logo.svg' );
        $logo_html = $logo_svg ? str_replace( '<svg ', '<svg width="72" height="72" ', $logo_svg ) : '';
        $foot = '<!-- wp:group {"layout":{"type":"constrained"}} --><div class="wp-block-group"><!-- wp:html --><div style="text-align:center">' . $logo_html . '</div><!-- /wp:html --><!-- wp:paragraph {"align":"center"} --><p class="has-text-align-center"><a href="' . esc_url( get_permalink( $ids['impressum'] ) ) . '">Impressum</a> · <a href="' . esc_url( get_permalink( $ids['datenschutz'] ) ) . '">Datenschutz</a> · © ' . gmdate( 'Y' ) . ' SwapSpot Campus</p><!-- /wp:paragraph --></div><!-- /wp:group -->';
        $old = get_posts( array( 'post_type' => 'wp_template_part', 'name' => 'footer', 'post_status' => array( 'publish', 'auto-draft', 'draft' ), 'numberposts' => 1,
            'tax_query' => array( array( 'taxonomy' => 'wp_theme', 'field' => 'name', 'terms' => $theme ) ) ) );
        $fa = array( 'post_type' => 'wp_template_part', 'post_name' => 'footer', 'post_title' => 'Footer', 'post_status' => 'publish', 'post_content' => $foot );
        if ( $old ) { $fa['ID'] = $old[0]->ID; $fid = wp_update_post( $fa, true ); } else { $fid = wp_insert_post( $fa, true ); }
        if ( ! is_wp_error( $fid ) ) {
            wp_set_object_terms( $fid, $theme, 'wp_theme' );
            wp_set_object_terms( $fid, 'footer', 'wp_template_part_area' );
            $log[] = 'Footer mit Logo ersetzt: nur Impressum, Datenschutz und Copyright (Blog/About/FAQ entfernt).';
        } else {
            $log[] = 'HINWEIS: Footer konnte nicht ersetzt werden – bitte unter Design → Editor → Muster/Vorlagenteile → Footer manuell kürzen.';
        }
    } else {
        $log[] = 'HINWEIS: Kein Block-Theme – Footer-Links unter Design → Menüs bzw. Widgets entfernen.';
    }

    update_option( 'show_on_front', 'page' );
    update_option( 'page_on_front', $ids['start'] );
    $log[] = 'Startseite festgelegt.';

    // Klassisches Menü
    $menu_name = 'SwapSpot Hauptmenü';
    $menu = wp_get_nav_menu_object( $menu_name );
    if ( $menu ) { $menu_id = $menu->term_id; } else { $menu_id = wp_create_nav_menu( $menu_name ); }
    if ( is_wp_error( $menu_id ) ) {
        $log[] = 'HINWEIS: Menü konnte nicht erstellt werden (' . $menu_id->get_error_message() . ').';
    } else {
        foreach ( (array) wp_get_nav_menu_items( $menu_id ) as $item ) wp_delete_post( $item->ID, true );
        foreach ( $nav_items as $label => $id ) {
            if ( ! $id ) continue;
            wp_update_nav_menu_item( $menu_id, 0, array(
                'menu-item-title' => $label, 'menu-item-object' => 'page', 'menu-item-object-id' => $id,
                'menu-item-type' => 'post_type', 'menu-item-status' => 'publish',
            ) );
        }
        $registered = get_registered_nav_menus();
        if ( $registered ) {
            $loc = get_theme_mod( 'nav_menu_locations' );
            if ( ! is_array( $loc ) ) $loc = array();
            foreach ( array_keys( $registered ) as $k ) { $loc[ $k ] = $menu_id; break; }
            set_theme_mod( 'nav_menu_locations', $loc );
        }
        $log[] = 'Menü „' . $menu_name . '“ erstellt (Design → Menüs).';
    }

    // Block-Theme: Navigation-Eintrag
    $blocks = '';
    foreach ( $nav_items as $label => $id ) {
        if ( ! $id ) continue;
        $blocks .= '<!-- wp:navigation-link ' . wp_json_encode( array( 'label' => $label, 'type' => 'page', 'id' => $id, 'url' => get_permalink( $id ), 'kind' => 'post-type' ) ) . ' /-->' . "\n";
    }
    $nav_post = get_posts( array( 'post_type' => 'wp_navigation', 'title' => 'SwapSpot Navigation', 'post_status' => 'any', 'numberposts' => 1 ) );
    $args = array( 'post_type' => 'wp_navigation', 'post_title' => 'SwapSpot Navigation', 'post_status' => 'publish', 'post_content' => $blocks );
    if ( $nav_post ) $args['ID'] = $nav_post[0]->ID;
    $r = $nav_post ? wp_update_post( $args, true ) : wp_insert_post( $args, true );
    if ( ! is_wp_error( $r ) ) $log[] = 'Block-Navigation „SwapSpot Navigation“ erstellt (Design → Editor → Navigation).';

    return $log;
}


// Schaltflächen mit Rahmen auch auf AWPCP-Seiten
add_action( 'wp_head', function () {
    echo '<style>
    .awpcp-form input[type=submit],.awpcp-form button,input.button,button.button,.awpcp-button,.awpcp-listings input[type=submit],.awpcp-form-spacer input[type=submit],.page .wp-block-button__link{border:3px solid #16202c!important;border-radius:12px!important;box-shadow:4px 4px 0 #16202c;background:#ffb703!important;color:#16202c!important;font-weight:800;padding:.6rem 1.2rem;cursor:pointer;transition:transform .15s,box-shadow .15s}
    .awpcp-form input[type=submit]:hover,.awpcp-form button:hover,input.button:hover,button.button:hover,.awpcp-button:hover{transform:translate(-2px,-2px);box-shadow:6px 6px 0 #16202c}
    .awpcp-form input[type=text],.awpcp-form input[type=email],.awpcp-form select,.awpcp-form textarea{border:2px solid #16202c;border-radius:10px;padding:.5rem}
    .awpcp-form input:focus-visible,.awpcp-form select:focus-visible,.awpcp-form textarea:focus-visible,.awpcp-form button:focus-visible{outline:3px solid #ffb703;outline-offset:2px}
    </style>';
} );


// Header: farbiger Rahmen um die Hauptnavigation; Footer-Navigation ausblenden
add_action( 'wp_head', function () {
    echo '<style>
    header.wp-block-template-part,.site-header,#masthead{border-bottom:5px solid #1491a8}
    header .wp-block-navigation,header nav,#masthead nav{border:3px solid #1491a8;border-radius:14px;padding:.35rem .6rem;background:#f2f8fa;box-shadow:4px 4px 0 #ffb703}
    header .wp-block-navigation a,header nav a,#masthead nav a{border:2px solid #1491a8;border-radius:10px;padding:.3rem .8rem!important;font-weight:700;text-decoration:none;color:#0e6f82;background:#fff;transition:transform .15s,background .15s}
    header .wp-block-navigation a:hover,header nav a:hover,#masthead nav a:hover{background:#ffb703;color:#16202c;transform:translateY(-2px)}
    header .wp-block-navigation a:focus-visible,header nav a:focus-visible{outline:3px solid #ffb703;outline-offset:2px}
    header .wp-block-site-title a{border:0!important;background:none!important;padding:0!important;font-weight:800;color:#0e6f82}
    footer .wp-block-navigation{display:none!important}
    </style>';
} );


// Logo im Header (vor dem Website-Titel) und als Favicon
add_action( 'wp_head', function () {
    $svg = @file_get_contents( plugin_dir_path( __FILE__ ) . 'logo.svg' );
    if ( ! $svg ) return;
    $uri = 'data:image/svg+xml;base64,' . base64_encode( $svg );
    echo '<link rel="icon" href="' . $uri . '" type="image/svg+xml">';
    echo '<style>
    .wp-block-site-title a::before,.site-title a::before,.site-branding .site-title::before{content:"";display:inline-block;width:46px;height:46px;margin-right:.6rem;vertical-align:middle;background:url(' . $uri . ') center/contain no-repeat}
    .wp-block-site-title,.site-title{display:flex;align-items:center}
    </style>';
}, 20 );
