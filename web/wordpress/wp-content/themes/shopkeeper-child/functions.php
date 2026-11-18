<?php 

  /* ~~~~~~~~~~~~~~~~~~~
  *  Single patch page
  * ~~~~~~~~~~~~~~~~~~~ */
  
  // Register a new var
  function add_patch_query_var($vars) {
    $vars[] = 'patch'; // name of the var as seen in the URL
    return $vars;
  }
  
  // Hook our function into query_vars
  add_filter('query_vars', 'add_patch_query_var');
  
  add_action('init', 'add_patch_rewrite_rules');
  
  function add_patch_rewrite_rules() {
    // Edit patch page
    add_rewrite_rule('edit-patch/(.+)/?$', 'index.php?pagename=edit-patch&patch=$matches[1]', 'top');
    flush_rewrite_rules();
  }

  function add_owl_spa_rewrite_rules() {
    // all subpaths off patch-library/ redirect to patch-library/ so bundle.js is always served by WP and then js can control routing client side.
    add_rewrite_rule('patch-library/(.+)/?$', 'index.php?pagename=patch-library', 'top');
    flush_rewrite_rules();
  }

  function registerSpaScripts() {
    // spa js bundle
    wp_register_script('spa_bundle',
    get_template_directory_uri() . '-child/page-patch-library/js/bundle.js',
    array('jquery'),
    '1.0' );

    wp_register_style( 'spa_css', get_template_directory_uri().'-child/page-patch-library/css/owlspa.css', '', '2.0.1', 'screen' );
    wp_register_style( 'legacy-app-style', get_template_directory_uri().'-child/page-patch-library/css/app-style.css', '', '2.0.1', 'screen' );
  }

  // CUTOVER: the standalone site (patches.rebeltech.org) now owns the SPA, so WordPress
  // stops serving the owlspa bundle and its rewrite rule. Gated behind
  // OWL_PATCH_LIBRARY_CUTOVER (unset today), so the integration is unchanged until the
  // operator enables it (OwlPatchLibrary docs/cutover.md). When enabled, /patch-library
  // URLs are handled by the 301 above instead of the SPA page template.
  if ( ! defined( 'OWL_PATCH_LIBRARY_CUTOVER' ) || ! OWL_PATCH_LIBRARY_CUTOVER ) {
    add_action('init', 'add_owl_spa_rewrite_rules');
    add_action('wp_enqueue_scripts', 'registerSpaScripts');
  }

  function wpse_login_styles() {
    wp_enqueue_style( 'wpse-custom-login', get_stylesheet_directory_uri() . '/style-login.css' );
  }
  add_action( 'login_enqueue_scripts', 'wpse_login_styles' );

  function login_logo_url() {
    return home_url();
  }
  add_filter( 'login_headerurl', 'login_logo_url' );

  function login_logo_url_title() {
    return 'Rebel Technology';
  }
  add_filter( 'login_headertitle', 'login_logo_url_title' );

  function add_my_patches_link_to_woocommerce_my_account_page_menu( $menu_links ){
    $new = array( '/patch-library/patches/my-patches' => 'My Patches' );
    return array_slice( $menu_links, 0, 1, true ) + $new + array_slice( $menu_links, 1, NULL, true );
  }

  add_filter ( 'woocommerce_account_menu_items', 'add_my_patches_link_to_woocommerce_my_account_page_menu' );
  add_filter( 'woocommerce_get_endpoint_url', 'my_patches_redirect_endpoint', 10, 4 );
  
  function my_patches_redirect_endpoint ($url, $endpoint, $value, $permalink){
    if( $endpoint == '/patch-library/patches/my-patches'){
      // CUTOVER: once the standalone library is live, point "My Patches" straight at
      // the new site's my-patches list instead of this WordPress path, so the link
      // does not rely on the 301 (and does not briefly hit WordPress). Gated behind
      // OWL_PATCH_LIBRARY_CUTOVER; unset today, so the link is unchanged until the
      // operator enables it (OwlPatchLibrary docs/cutover.md).
      if ( defined( 'OWL_PATCH_LIBRARY_CUTOVER' ) && OWL_PATCH_LIBRARY_CUTOVER ) {
        $new_site = defined( 'OWL_PATCH_LIBRARY_NEW_SITE' )
          ? OWL_PATCH_LIBRARY_NEW_SITE
          : 'https://patches.rebeltech.org';
        return rtrim( $new_site, '/' ) . '/patches/my-patches';
      }
      $url = site_url() . $endpoint;
    }
    return $url;
  }

  /* ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~
  *  Patch-library cutover: 301 redirect to the standalone site.
  *
  *  CUTOVER ONLY. Enable this (set OWL_PATCH_LIBRARY_CUTOVER) only when the new
  *  site at patches.rebeltech.org is live; see OwlPatchLibrary docs/cutover.md.
  *  While the constant is unset this function returns immediately and nothing
  *  about the live site changes.
  *
  *  The old library lived under /patch-library/... (served as the SPA via the
  *  rewrite rule and page template above). The new SPA serves the same views
  *  from the site root, so the path after /patch-library maps straight across:
  *    /patch-library                     -> https://patches.rebeltech.org/
  *    /patch-library/patches/latest      -> https://patches.rebeltech.org/patches/latest
  *    /patch-library/patch/<seoName>     -> https://patches.rebeltech.org/patch/<seoName>
  *    /patch-library/patches/my-patches  -> https://patches.rebeltech.org/patches/my-patches
  *  The query string is preserved.
  * ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ */

  function owl_patch_library_cutover_redirect() {
    if ( ! defined( 'OWL_PATCH_LIBRARY_CUTOVER' ) || ! OWL_PATCH_LIBRARY_CUTOVER ) {
      return; // Not cut over yet: WordPress keeps serving the SPA.
    }

    $new_site = defined( 'OWL_PATCH_LIBRARY_NEW_SITE' )
      ? OWL_PATCH_LIBRARY_NEW_SITE
      : 'https://patches.rebeltech.org';

    // Path only, without the query string, URL-decoded for matching.
    $request = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
    $path    = parse_url( $request, PHP_URL_PATH );
    if ( ! is_string( $path ) ) {
      return;
    }

    // Match /patch-library and anything beneath it (with or without a trailing slash).
    if ( ! preg_match( '#^/patch-library(/.*)?$#', $path, $m ) ) {
      return;
    }

    $suffix = isset( $m[1] ) ? $m[1] : '/';           // the part after /patch-library
    $query  = parse_url( $request, PHP_URL_QUERY );    // the original query string, if any

    $target = rtrim( $new_site, '/' ) . $suffix;
    if ( is_string( $query ) && $query !== '' ) {
      $target .= '?' . $query;
    }

    wp_redirect( $target, 301 );
    exit;
  }

  // 'template_redirect' runs after the request is parsed but before output, which is
  // early enough to replace the SPA page with a redirect and late enough that WordPress
  // has loaded (so the constants above are available).
  add_action( 'template_redirect', 'owl_patch_library_cutover_redirect', 0 );
  