<?php
// Settings → Run WP: connect the site, or leave the fleet.

if ( ! defined( 'ABSPATH' ) ) {
  exit;
}

function runwp_admin_menu() {
  add_options_page( 'Run WP', 'Run WP', 'manage_options', 'runwp', 'runwp_settings_page' );
}

function runwp_action_links( $links ) {
  array_unshift( $links, '<a href="' . esc_url( runwp_settings_url() ) . '">' . esc_html__( 'Settings', 'runwp-fleet' ) . '</a>' );
  return $links;
}

function runwp_settings_page() {
  if ( ! current_user_can( 'manage_options' ) ) {
    return;
  }
  $error = '';
  // The browser coming back from runwp.ai with a one-time code.
  // phpcs:disable WordPress.Security.NonceVerification.Recommended -- protected by the pairing state, checked in runwp_finish_pairing().
  if ( isset( $_GET['runwp_code'], $_GET['state'] ) ) {
    $error = runwp_finish_pairing( sanitize_text_field( wp_unslash( $_GET['runwp_code'] ) ), sanitize_text_field( wp_unslash( $_GET['state'] ) ) );
  }
  $done = isset( $_GET['runwp_done'] ) ? sanitize_key( wp_unslash( $_GET['runwp_done'] ) ) : '';
  // phpcs:enable
  $c = runwp_connection();
  ?>
  <div class="wrap">
    <h1>Run WP</h1>
    <?php if ( $error ) : ?>
      <div class="notice notice-error"><p><?php echo esc_html( $error ); ?></p></div>
    <?php elseif ( isset( $_GET['runwp_code'] ) && $c ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
      <div class="notice notice-success"><p><?php esc_html_e( 'Connected. This site is now in your Run WP fleet.', 'runwp-fleet' ); ?></p></div>
    <?php elseif ( 'left' === $done ) : ?>
      <div class="notice notice-success"><p><?php esc_html_e( 'This site left the fleet. Run WP can no longer reach it.', 'runwp-fleet' ); ?></p></div>
    <?php elseif ( 'saved' === $done ) : ?>
      <div class="notice notice-success"><p><?php esc_html_e( 'Saved.', 'runwp-fleet' ); ?></p></div>
    <?php endif; ?>

    <?php if ( ! $c ) : ?>
      <p style="max-width:640px"><?php esc_html_e( 'Run WP shows all your WordPress sites in one place: health checked from outside, versions and known vulnerabilities. Your AI assistants (Claude, ChatGPT...) can look through it too, once you approve them.', 'runwp-fleet' ); ?></p>
      <p style="max-width:640px"><?php esc_html_e( 'Connecting sends this site\'s address, name and REST address to runwp.ai, and gives Run WP a key to read this site\'s versions. This plugin only reads: it never changes the site.', 'runwp-fleet' ); ?></p>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
        <input type="hidden" name="action" value="runwp_connect">
        <?php wp_nonce_field( 'runwp_connect' ); ?>
        <?php submit_button( __( 'Connect to Run WP', 'runwp-fleet' ), 'primary', 'submit', false ); ?>
      </form>
      <p class="description" style="margin-top:12px"><?php esc_html_e( 'You will confirm on runwp.ai.', 'runwp-fleet' ); ?> <a href="https://runwp.ai/terms"><?php esc_html_e( 'Terms', 'runwp-fleet' ); ?></a> · <a href="https://runwp.ai/privacy"><?php esc_html_e( 'Privacy', 'runwp-fleet' ); ?></a></p>
    <?php else : ?>
      <table class="form-table" role="presentation">
        <tr><th scope="row"><?php esc_html_e( 'Fleet', 'runwp-fleet' ); ?></th><td><strong><?php echo esc_html( $c['fleet'] ? $c['fleet'] : 'Run WP' ); ?></strong> · <a href="<?php echo esc_url( RUNWP_PLATFORM ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Open Run WP', 'runwp-fleet' ); ?> ↗</a></td></tr>
        <tr><th scope="row"><?php esc_html_e( 'Connected', 'runwp-fleet' ); ?></th><td><?php echo esc_html( wp_date( get_option( 'date_format' ), (int) $c['since'] ) ); ?>, <?php echo esc_html( ( $u = get_userdata( (int) $c['user_id'] ) ) ? $u->display_name : '?' ); ?></td></tr>
        <tr><th scope="row"><?php esc_html_e( 'Access', 'runwp-fleet' ); ?></th><td><?php esc_html_e( 'Read only: Run WP sees versions and health, and never changes this site through this plugin.', 'runwp-fleet' ); ?></td></tr>
      </table>
      <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Leave the fleet? Run WP will no longer reach this site.', 'runwp-fleet' ) ); ?>')">
        <input type="hidden" name="action" value="runwp_leave">
        <?php wp_nonce_field( 'runwp_leave' ); ?>
        <?php submit_button( __( 'Leave the fleet', 'runwp-fleet' ), 'delete', 'submit', false ); ?>
      </form>
    <?php endif; ?>
  </div>
  <?php
}
