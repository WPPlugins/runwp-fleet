<?php
// The one address Run WP calls on this site: /wp-json/runwp/v1/mcp, JSON-RPC (MCP), with the
// token given at pairing. It only reads. Nobody is logged in: every call checks the token and that
// the admin who connected the site is still an administrator.

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function runwp_register_endpoint() {
  register_rest_route(
    'runwp/v1',
    '/mcp',
    array(
      'methods'             => 'POST',
      'callback'            => 'runwp_handle_mcp',
      'permission_callback' => 'runwp_check_token',
      'show_in_index'       => false,
    )
  );
}

/** The bearer token must match the hash kept at pairing, and the admin who connected must still be one. */
function runwp_check_token( WP_REST_Request $request ) {
  $c = runwp_connection();
  if ( ! $c ) {
    return new WP_Error( 'runwp_not_connected', 'This site is not part of a Run WP fleet.', array( 'status' => 401 ) );
  }
  $header = (string) $request->get_header( 'authorization' );
  $token  = 0 === stripos( $header, 'Bearer ' ) ? trim( substr( $header, 7 ) ) : '';
  if ( '' === $token || ! hash_equals( $c['token_hash'], hash( 'sha256', $token ) ) ) {
    return new WP_Error( 'runwp_bad_token', 'Run WP\'s access to this site is not valid.', array( 'status' => 401 ) );
  }
  if ( ! runwp_connected_admin() ) {
    return new WP_Error( 'runwp_no_admin', 'The administrator who connected this site is no longer one. Connect it again.', array( 'status' => 403 ) );
  }
  return true;
}

/** The administrator who connected the site, if they still are one. Never logged in. */
function runwp_connected_admin() {
  $c    = runwp_connection();
  $user = $c ? get_userdata( (int) $c['user_id'] ) : false;
  return ( $user && user_can( $user, 'manage_options' ) ) ? $user : null;
}

function runwp_handle_mcp( WP_REST_Request $request ) {
  $msg    = json_decode( $request->get_body(), true );
  $id     = is_array( $msg ) && array_key_exists( 'id', $msg ) ? $msg['id'] : null;
  $method = is_array( $msg ) ? (string) ( $msg['method'] ?? '' ) : '';
  $params = is_array( $msg ) && isset( $msg['params'] ) && is_array( $msg['params'] ) ? $msg['params'] : array();
  $result = null;
  switch ( $method ) {
    case 'initialize':
      $result = array(
        'protocolVersion' => (string) ( $params['protocolVersion'] ?? '2025-06-18' ),
        'capabilities'    => array( 'tools' => new stdClass() ),
        'serverInfo'      => array( 'name' => 'Run WP', 'version' => RUNWP_VERSION ),
      );
      break;
    case 'ping':
      $result = new stdClass();
      break;
    case 'tools/list':
      $result = array( 'tools' => runwp_tool_list() );
      break;
    case 'tools/call':
      $name = (string) ( $params['name'] ?? '' );
      try {
        $text   = runwp_run_tool( $name );
        $result = array( 'content' => array( array( 'type' => 'text', 'text' => $text ) ) );
      } catch ( Exception $e ) {
        $result = array( 'content' => array( array( 'type' => 'text', 'text' => $e->getMessage() ) ), 'isError' => true );
      }
      break;
    default:
      return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'error' => array( 'code' => -32601, 'message' => 'Unknown method' ) ), 200 );
  }
  return new WP_REST_Response( array( 'jsonrpc' => '2.0', 'id' => $id, 'result' => $result ), 200 );
}
