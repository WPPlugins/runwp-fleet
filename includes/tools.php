<?php
// What Run WP may ask this site: reading only. Same names and answers as AI Engine's tools, so the
// platform treats both the same. This plugin never changes the site: no updates, installs or settings.

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function runwp_tool_list() {
  $empty = array( 'type' => 'object', 'properties' => new stdClass() );
  return array(
    array(
      'name'        => 'wp_get_diagnostics',
      'description' => 'WordPress, PHP and database versions, theme, debug, HTTPS and search engine visibility.',
      'inputSchema' => array( 'type' => 'object', 'properties' => array( 'only' => array( 'type' => 'string' ) ) ),
    ),
    array(
      'name'        => 'wp_list_plugins',
      'description' => 'Installed plugins (name, slug, version, active, newer version available), with the WordPress, PHP and theme versions.',
      'inputSchema' => $empty,
    ),
    array(
      'name'        => 'wp_list_updates',
      'description' => 'Everything with an update waiting: WordPress, plugins and themes, from WordPress\'s own update data.',
      'inputSchema' => $empty,
    ),
  );
}

/** Runs a tool. Returns text (JSON), or throws an Exception with a plain message. */
function runwp_run_tool( $name ) {
  switch ( $name ) {
    case 'wp_get_diagnostics':
      return wp_json_encode( array( 'environment' => runwp_environment() ) );
    case 'wp_list_plugins':
      return wp_json_encode( runwp_plugins_list() );
    case 'wp_list_updates':
      return wp_json_encode( runwp_pending_updates() );
  }
  throw new Exception( esc_html( 'Unknown tool: ' . $name ) );
}

function runwp_environment() {
  global $wpdb, $wp_version;
  return array(
    'wordpress'      => $wp_version,
    'php'            => PHP_VERSION,
    'database'       => $wpdb->db_server_info(),
    'memory_limit'   => WP_MEMORY_LIMIT,
    'debug'          => (bool) WP_DEBUG,
    'theme'          => get_stylesheet(),
    'active_plugins' => count( (array) get_option( 'active_plugins', array() ) ),
    'https'          => wp_is_using_https(),
    'search_engines' => get_option( 'blog_public' ) ? 'allowed' : 'discouraged',
  );
}

/** get_plugins() and is_plugin_active() live in the admin's plugin.php, not loaded in REST requests. */
function runwp_load_plugin_functions() {
  require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

/** A plugin's slug: its folder, or its file name for a single-file plugin. */
function runwp_plugin_slug( $file ) {
  return false !== strpos( $file, '/' ) ? dirname( $file ) : basename( $file, '.php' );
}

function runwp_plugins_list() {
  global $wp_version;
  runwp_load_plugin_functions();
  $installed = get_plugins();
  $updates   = get_site_transient( 'update_plugins' );
  $plugins   = array();
  foreach ( $installed as $file => $p ) {
    $plugins[] = array(
      'Name'    => $p['Name'],
      'Slug'    => runwp_plugin_slug( $file ),
      'Version' => $p['Version'],
      'Active'  => is_plugin_active( $file ),
      'Update'  => isset( $updates->response[ $file ]->new_version ) ? $updates->response[ $file ]->new_version : null,
    );
  }
  $theme = wp_get_theme();
  return array(
    'wordpress' => $wp_version,
    'php'       => PHP_VERSION,
    'theme'     => array( 'Name' => $theme->get( 'Name' ), 'Slug' => $theme->get_stylesheet(), 'Version' => $theme->get( 'Version' ) ),
    'plugins'   => $plugins,
  );
}

/** What WordPress already knows is waiting, from its update transients (refreshed by WordPress's own cron). */
function runwp_pending_updates() {
  global $wp_version;
  runwp_load_plugin_functions();
  $all     = get_plugins();
  $plugins = array();
  foreach ( (array) ( get_site_transient( 'update_plugins' )->response ?? array() ) as $file => $info ) {
    if ( ! isset( $all[ $file ] ) ) {
      continue;
    }
    $plugins[] = array(
      'slug'    => runwp_plugin_slug( $file ),
      'file'    => $file,
      'name'    => $all[ $file ]['Name'],
      'version' => $all[ $file ]['Version'],
      'update'  => $info->new_version,
      'active'  => is_plugin_active( $file ),
    );
  }
  $themes = array();
  foreach ( (array) ( get_site_transient( 'update_themes' )->response ?? array() ) as $slug => $info ) {
    $theme    = wp_get_theme( $slug );
    $themes[] = array( 'slug' => $slug, 'name' => $theme->get( 'Name' ), 'version' => $theme->get( 'Version' ), 'update' => $info['new_version'] ?? null );
  }
  $core   = get_site_transient( 'update_core' );
  $offer  = null;
  foreach ( (array) ( $core->updates ?? array() ) as $u ) {
    if ( isset( $u->response ) && 'upgrade' === $u->response ) {
      $offer = $u->current ?? $u->version ?? null;
      break;
    }
  }
  return array(
    'core'    => array( 'version' => $wp_version, 'update' => $offer ),
    'plugins' => $plugins,
    'themes'  => $themes,
  );
}
