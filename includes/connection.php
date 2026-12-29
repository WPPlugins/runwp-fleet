<?php
// Pairing with runwp.ai, the same steps as AI Engine's "Connect to Run WP":
// 1. The admin's browser goes to RUNWP_PLATFORM/pair with the site, a state and a PKCE challenge.
// 2. The owner confirms there; the browser comes back with a one-time code.
// 3. The site sends the code, its verifier and a fresh access token to RUNWP_PLATFORM/api/pair.
// The token is kept only as a hash. Run WP calls this site with it (see endpoint.php).

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

/** The connection, or null when the site is not in a fleet. */
function runwp_connection() {
  $c = get_option( 'runwp_connection' );
  return is_array( $c ) && ! empty( $c['token_hash'] ) ? $c : null;
}

function runwp_base64url( $bytes ) {
  return rtrim( strtr( base64_encode( $bytes ), '+/', '-_' ), '=' );
}

function runwp_settings_url( $args = array() ) {
  return add_query_arg( $args, runwp_public_url( admin_url( 'options-general.php?page=runwp' ) ) );
}

/**
 * The address the world sees. A site behind a proxy or a tunnel may think it is on http:// while
 * visitors reach it on https://: the runwp_public_url filter lets it say so.
 */
function runwp_public_url( $url ) {
  return (string) apply_filters( 'runwp_public_url', $url );
}

/** Step 1: send the admin to the platform. */
function runwp_start_pairing() {
  if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'You are not allowed to do this.', 'runwp-fleet' ), 403 );
  }
  check_admin_referer( 'runwp_connect' );
  $state    = bin2hex( random_bytes( 16 ) );
  $verifier = runwp_base64url( random_bytes( 32 ) );
  set_transient( 'runwp_pairing_' . get_current_user_id(), array( 'state' => $state, 'verifier' => $verifier ), 10 * MINUTE_IN_SECONDS );
  $url = add_query_arg(
    array(
      'v'         => '1',
      'site'      => rawurlencode( runwp_public_url( home_url() ) ),
      'rest'      => rawurlencode( runwp_public_url( rest_url() ) ),
      'return'    => rawurlencode( runwp_settings_url() ),
      'state'     => $state,
      'challenge' => runwp_base64url( hash( 'sha256', $verifier, true ) ),
      'name'      => rawurlencode( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
    ),
    RUNWP_PLATFORM . '/pair'
  );
  wp_redirect( $url ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the platform is a fixed, known address.
  exit;
}

/**
 * Step 3, when the browser comes back with runwp_code. Returns an error message, or '' on success.
 */
function runwp_finish_pairing( $code, $state ) {
  $pending = get_transient( 'runwp_pairing_' . get_current_user_id() );
  delete_transient( 'runwp_pairing_' . get_current_user_id() );
  if ( ! is_array( $pending ) || ! hash_equals( $pending['state'], $state ) ) {
    return __( 'This connection request expired or was not started here. Click "Connect" again.', 'runwp-fleet' );
  }
  $token    = bin2hex( random_bytes( 32 ) );
  $response = wp_remote_post(
    RUNWP_PLATFORM . '/api/pair',
    array(
      'timeout' => 20,
      'headers' => array( 'Content-Type' => 'application/json' ),
      'body'    => wp_json_encode(
        array(
          'code'      => $code,
          'verifier'  => $pending['verifier'],
          'site'      => runwp_public_url( home_url() ),
          'connector' => 'runwp',
          'access'    => array( 'token' => $token ),
        )
      ),
    )
  );
  if ( is_wp_error( $response ) ) {
    return sprintf( /* translators: %s: error */ __( 'Run WP could not be reached: %s', 'runwp-fleet' ), $response->get_error_message() );
  }
  $body = json_decode( wp_remote_retrieve_body( $response ), true );
  if ( 200 !== wp_remote_retrieve_response_code( $response ) || empty( $body['platform'] ) ) {
    return isset( $body['error'] ) ? (string) $body['error'] : __( 'Run WP refused the connection.', 'runwp-fleet' );
  }
  update_option(
    'runwp_connection',
    array(
      'token_hash' => hash( 'sha256', $token ),
      'user_id'    => get_current_user_id(),
      'platform'   => sanitize_text_field( $body['platform'] ),
      'site_id'    => isset( $body['site_id'] ) ? sanitize_text_field( $body['site_id'] ) : '',
      'fleet'      => isset( $body['fleet'] ) ? sanitize_text_field( $body['fleet'] ) : '',
      'since'      => time(),
    ),
    false
  );
  return '';
}

/** Leaving the fleet: the token stops working at once. */
function runwp_leave() {
  if ( ! current_user_can( 'manage_options' ) ) {
    wp_die( esc_html__( 'You are not allowed to do this.', 'runwp-fleet' ), 403 );
  }
  check_admin_referer( 'runwp_leave' );
  delete_option( 'runwp_connection' );
  wp_safe_redirect( runwp_settings_url( array( 'runwp_done' => 'left' ) ) );
  exit;
}
