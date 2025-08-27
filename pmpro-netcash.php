<?php
/*
Plugin Name: Paid Memberships Pro - Netcash Gateway
Plugin URI: https://www.pihost.co.za/
Description: Adds Netcash as a gateway option for Paid Memberships Pro.
Version: 1.0.0
Author: PiHost
Author URI: https://www.pihost.co.za/
Text Domain: pmpro-netcash
Domain Path: /languages
*/

define( 'PMPRO_NETCASH_DIR', plugin_dir_path( __FILE__ ) );

// load payment gateway class after all plugins are loaded to make sure PMPro stuff is available
function pmpro_netcash_plugins_loaded() {

	load_plugin_textdomain( 'pmpro-netcash', false, basename( __DIR__ ) . '/languages' );

	// make sure PMPro is loaded
	if ( ! defined( 'PMPRO_DIR' ) ) {
		return;
	}

	require_once( PMPRO_NETCASH_DIR . '/classes/class.pmprogateway_netcash.php' );
}
add_action( 'plugins_loaded', 'pmpro_netcash_plugins_loaded' );

// Register activation hook.
register_activation_hook( __FILE__, 'pmpro_netcash_admin_notice_activation_hook' );
/**
 * Runs only when the plugin is activated.
 *
 * @since 0.1.0
 */
function pmpro_netcash_admin_notice_activation_hook() {
	// Create transient data.
	set_transient( 'pmpro-netcash-admin-notice', true, 5 );
}

/**
 * Admin Notice on Activation.
 *
 * @since 0.1
 */
function pmpro_netcash_admin_notice() {
	// Check transient, if available display notice.
	if ( get_transient( 'pmpro-netcash-admin-notice' ) ) { ?>
		<div class="updated notice is-dismissible">
			<p><?php printf( __( 'Thank you for activating. <a href="%s">Visit the payment settings page</a> to configure the Netcash Gateway.', 'pmpro-netcash' ), esc_url( get_admin_url( null, 'admin.php?page=pmpro-paymentsettings' ) ) ); ?></p>
		</div>
		<?php
		// Delete transient, only display this notice once.
		delete_transient( 'pmpro-netcash-admin-notice' );
	}
}
add_action( 'admin_notices', 'pmpro_netcash_admin_notice' );

/** 
 * Show an admin warning notice if there is a level setup that is incorrect.
 * @since 0.9
 */
 function pmpro_netcash_check_level_compat(){

	// Only show the notice on either the levels page or payment settings page.
	if ( ! isset( $_REQUEST['page'] ) || $_REQUEST['page'] != 'pmpro-membershiplevels' ) {
		return;
	}

	$level = isset( $_REQUEST['edit'] ) ? intval( $_REQUEST['edit'] ) : '';

	// Don't check if level is not set.
	if ( empty( $level ) ) {
		return;
	}

	$compatible = pmpro_netcash_check_billing_compat( $level );
	
	if ( ! $compatible ){
		?>
		<div class="notice notice-error fade">		
			<p>
				<?php esc_html_e( "Netcash currently doesn't support custom trials. Please can you update your membership levels that may have these set.", 'pmpro-netcash' );?>
			</p>
		</div>
		<?php
	}
}
add_action( 'admin_notices', 'pmpro_netcash_check_level_compat' );

/**
 * Fix PMPro Payfast showing SSL error in admin menus
 * when set up correctly.
 *
 * @since 0.9
 */
function pmpro_netcash_pmpro_is_ready( $pmpro_is_ready ) {
	global $pmpro_gateway_ready, $pmpro_pages_ready;

	if ( empty($pmpro_gateway_ready) && 'netcash' === get_option( 'pmpro_gateway' ) ) {
		if( get_option( 'pmpro_netcash_service_key' ) && get_option( 'pmpro_netcash_merchant_key' ) ) {
			$pmpro_gateway_ready = true;
		}
	}

	return ( $pmpro_gateway_ready && $pmpro_pages_ready );
}
add_filter( 'pmpro_is_ready', 'pmpro_netcash_pmpro_is_ready' );

/**
 * Check if there are billing compatibility issues for levels and Netcash.
 * @since 0.9
 */
 function pmpro_netcash_check_billing_compat( $level = NULL ){

 	if( !function_exists( 'pmpro_init' ) ){
 		return;
 	}
 	
	$gateway = get_option("pmpro_gateway");

	if( $gateway == "netcash" ){

		global $wpdb;

		//check ALL the levels
		if( empty( $level ) ){
			$sqlQuery = "SELECT * FROM $wpdb->pmpro_membership_levels ORDER BY id ASC";
			$levels = $wpdb->get_results($sqlQuery, OBJECT);
			
			if( !empty( $levels ) ){
				foreach( $levels as $level ){
					if( !pmpro_netcash_check_billing_compat( $level->id ) ){
						return false;
					}

				}
			}

		} else {

			if( is_numeric( $level ) && $level > 0 ){

				$level = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM $wpdb->pmpro_membership_levels WHERE id = %d LIMIT 1" , $level ) );
				
				if( pmpro_isLevelTrial( $level ) ){
					return false;
				}

			}
						
		}
	}

	return true;

}

/**
 * Show a warning if custom trial is selected during level setup.
 * @since 0.9
 */
function pmpro_netcash_custom_trial_js_check() {
	$gateway = get_option( 'pmpro_gateway' );

	if ( $gateway !== 'netcash' ) {
		return;
	}

	$custom_trial_warning = __( sprintf( 'Netcash does not support custom trials. Please use the %s instead.', "<a href='https://www.paidmembershipspro.com/add-ons/subscription-delays' target='_blank'>Subscription Delay Add On</a>" ), 'pmpro-netcash' ); ?>
		<script>
			jQuery(document).ready(function(){
				var message = "<?php echo $custom_trial_warning; ?>";
				jQuery( '<tr id="payfast-trial-warning" style="display:none"><th></th><td><em><strong>' + message + '</strong></em></td></tr>' ).insertAfter( '.trial_info' );

				// Show for existing levels.
				if ( jQuery('#custom-trial').is(':checked') ) {
					jQuery( '#payfast-trial-warning' ).show();

				}

				// Toggle if checked or not
				pmpro_payfast_trial_checked();

				function pmpro_payfast_trial_checked() {

					jQuery('#custom_trial').change(function(){
						if ( jQuery(this).prop('checked') ) {
							jQuery( '#payfast-trial-warning' ).show();
						} else {
							jQuery( '#payfast-trial-warning' ).hide();
						}
					});
				}
			});
		</script>
	<?php
}
add_action( 'pmpro_membership_level_after_other_settings', 'pmpro_netcash_custom_trial_js_check' );

/**
 * Function to add links to the plugin action links
 *
 * @param array $links Array of links to be shown in plugin action links.
 */
function pmpro_netcash_plugin_action_links( $links ) {
	$new_links = array();

	if ( current_user_can( 'manage_options' ) ) {
		$new_links[] = '<a href="' . get_admin_url( null, 'admin.php?page=pmpro-paymentsettings' ) . '">' . __( 'Configure Netcash', 'pmpro-netcash' ) . '</a>';
	}

	return array_merge( $new_links, $links );
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'pmpro_netcash_plugin_action_links' );

/**
 * Function to add links to the plugin row meta
 *
 * @param array  $links Array of links to be shown in plugin meta.
 * @param string $file Filename of the plugin meta is being shown for.
 */
// function pmpro_payfast_plugin_row_meta( $links, $file ) {
// 	if ( strpos( $file, 'pmpro-netcash.php' ) !== false ) {
// 		$new_links = array(
// 			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/add-ons/payfast-payment-gateway/' ) . '" title="' . esc_attr( __( 'View Documentation', 'pmpro-netcash' ) ) . '">' . __( 'Docs', 'pmpro-netcash' ) . '</a>',
// 			'<a href="' . esc_url( 'https://www.paidmembershipspro.com/support/' ) . '" title="' . esc_attr( __( 'Visit Customer Support Forum', 'pmpro-netcash' ) ) . '">' . __( 'Support', 'pmpro-netcash' ) . '</a>',
// 		);
// 		$links = array_merge( $links, $new_links );
// 	}
// 	return $links;
// }
// add_filter( 'plugin_row_meta', 'pmpro_payfast_plugin_row_meta', 10, 2 );

function pmpro_payfast_discount_code_result( $discount_code, $discount_code_id, $level_id, $code_level ){
		
		global $wpdb;

		//okay, send back new price info
		$sqlQuery = "SELECT l.id, cl.*, l.name, l.description, l.allow_signups FROM $wpdb->pmpro_discount_codes_levels cl LEFT JOIN $wpdb->pmpro_membership_levels l ON cl.level_id = l.id LEFT JOIN $wpdb->pmpro_discount_codes dc ON dc.id = cl.code_id WHERE dc.code = '" . $discount_code . "' AND cl.level_id = '" . $level_id . "' LIMIT 1";
		
		$code_level = $wpdb->get_row($sqlQuery);

		//if the discount code doesn't adjust the level, let's just get the straight level
		if(empty($code_level)){
			$code_level = $wpdb->get_row("SELECT * FROM $wpdb->pmpro_membership_levels WHERE id = '" . $level_id . "' LIMIT 1");
		}

		if( pmpro_isLevelFree( $code_level ) ){ //A valid discount code was returned
			?>
				jQuery('#pmpro_payfast_before_checkout').hide();
			<?php
		}

	}
add_action( 'pmpro_applydiscountcode_return_js', 'pmpro_payfast_discount_code_result', 10, 4 );

// Register API callbacks for Netcash
function netcash_status_accept(WP_REST_REQUEST $request) {
	// try {
	// 	// 1. Try JSON-body (rare for GET, but safe)
	// 	$data = $request->get_json_params();

	// 	// 2. Fallback to form/url-encoded body (POST from Netcash)
	// 	if ( empty( $data ) ) {
	// 		$data = $request->get_body_params();
	// 	}

	// 	// 3. Final fallback to query string (GET)
	// 	if ( empty( $data ) ) {
	// 		$data = $request->get_query_params();
	// 	}

	// 	// This is returning order id as string not the MemberOrder object
	// 	$order = new MemberOrder();
	// 	$result = $order->getMemberOrderByCode($data['Reference']);
	// 	if ($order == false) {
	// 		return new WP_REST_Response(['error' => 'Invalid order'], 500);
	// 	}

	// 	$order->status = 'success';
	// 	$order->paypal_token = $data['RequestTrace'];
	// 	$order->saveOrder();

	// 	$user = get_userdata( $order->user_id );

	// 	// Build and send checkout_paid email manually
	// 	$pmproemail = new PMProEmail();
	// 	$pmproemail->sendCheckoutEmail($user, $order);

	// 	return new WP_REST_Response([
	// 		'data' => $data,
	// 		'order' => print_r($order, true),
	// 		'result' => print_r($result, true),
	// 		'user' => $user
	// 	], 200);
	// } catch (Throwable $e) {
	// 	return new WP_REST_Response([
	// 		'error' => $e->getMessage()
	// 	], 500);
	// }





    $data = $request->get_body_params();
    $required_params = ['TransactionAccepted', 'CardHolderIpAddr', 'RequestTrace', 'Reference', 'Amount', 'Method'];
    foreach ($required_params as $param) {
        if (!isset($data[$param])) {
            return new WP_REST_Response(['error' => "Missing parameter"], 400);
        }
    }

    if ($data['TransactionAccepted'] == true) {
        $res = wp_remote_retrieve_body(wp_remote_get('https://ws.netcash.co.za/PayNow/TransactionStatus/Check?RequestTrace=' . $data['RequestTrace']));
        $json = json_decode($res, true);

        if ($json && isset($json['TransactionAccepted']) && $json['TransactionAccepted'] == true) {
            // We confirmed that the payment was successful
            // Retrieve the order using the reference (order ID)
            $order = new MemberOrder();
			$result = $order->getMemberOrderByCode($data['Reference']);
			if ($order == false) {
				return new WP_REST_Response(['error' => 'Invalid order'], 500);
			}


            $user_id = $order->user_id;
            $membership_level_id = $order->membership_id;

            // Mark the order as completed
            $order->status = 'success';
			$order->paypal_token = $json['RequestTrace'];
			$order->saveOrder();

			// Update membership level of the user
            pmpro_changeMembershipLevel($order->membership_id, $order->user_id);

			$user = get_userdata( $order->user_id );

			// Build and send checkout_paid email manually
			$pmproemail = new PMProEmail();
			$pmproemail->sendCheckoutEmail($user, $order);

            // Redirect to the confirmation page after successful payment
            wp_redirect(pmpro_url("confirmation"));
            exit;
        } else {
            // Could not confirm the payment from Netcash's transaction logs
            wp_redirect(pmpro_url("levels"));
            exit;
        }
    }

    return new WP_REST_Response(['message' => 'Status updated'], 200);
}

function netcash_status_decline(WP_REST_REQUEST $request) {
    $data = $request->get_body_params();
    $required_params = ['TransactionAccepted', 'CardHolderIpAddr', 'RequestTrace', 'Reference', 'Amount', 'Reason'];
    foreach ($required_params as $param) {
        if (!isset($data[$param])) {
            return new WP_REST_Response(['error' => "Missing parameter: $param"], 400);
        }
    }

    if ($data['TransactionAccepted'] == 'false') {
        $res = wp_remote_retrieve_body(wp_remote_get('https://ws.netcash.co.za/PayNow/TransactionStatus/Check?RequestTrace=' . $data['RequestTrace']));
        $json = json_decode($res, true);

        if ($json && isset($json['TransactionAccepted']) && $json['TransactionAccepted'] == false) {
            // We confirmed that the payment was declined
            // Retrieve the order using the reference (order ID)
            $order = new MemberOrder($data['Reference']);
            if (!$order || empty($order->user_id)) {
                return new WP_REST_Response(['error' => 'Invalid order reference'], 400);
            }

            // Mark the order as cancelled
            $order->status = 'cancelled';
			$order->saveOrder();

			pmpro_cancelMembershipLevel( $order->membership_id, $order->user_id );

			// send an email to the member
			$user = get_userdata( $order->user_id );
			$myemail = new PMProEmail();
			$myemail->sendCancelEmail( $user );

			// send an email to the admin
			$myemail = new PMProEmail();
			$myemail->sendCancelAdminEmail( $user, $order->membership_id );

            // Redirect to the confirmation page after successful payment
            wp_redirect(pmpro_url("levels"));
            exit;
        }
    }

    return new WP_REST_Response(['message' => 'OK'], 200);
}

function netcash_status_redirect(WP_REST_Request $request) {
    wp_redirect(pmpro_url( 'levels' ));
	exit;

    return new WP_REST_Response(['message' => 'OK'], 200);
}

function netcash_status_notify(WP_REST_Request $request) {
 	$request->get_body_params();
    $required_params = ['TransactionAccepted', 'CardHolderIpAddr', 'RequestTrace', 'Reference', 'Amount', 'Method'];
    foreach ($required_params as $param) {
        if (!isset($data[$param])) {
            return new WP_REST_Response(['error' => "Missing parameter: $param"], 400);
        }
    }

	$res = wp_remote_retrieve_body(wp_remote_get('https://ws.netcash.co.za/PayNow/TransactionStatus/Check?RequestTrace=' . $data['RequestTrace']));
    $json = json_decode($res, true);

	if ($json) {
		// Check if they are using a fake/old transaction trace for a new order number
		if ($json['Reference'] != $data['Reference']) {
			exit;
		}

		if ($json['TransactionAccepted'] == true) {
			// We confirmed that the payment was successful
			// Retrieve the order using the reference (order ID)
			$order = new MemberOrder($data['Reference']);
			if (!$order || empty($order->user_id)) {
				return new WP_REST_Response(['error' => 'Invalid order reference'], 400);
			}

			// Update membership level of the user
			pmpro_changeMembershipLevel($order->membership_id, $order->user_id);

			// Mark the order as completed
			$order->status = 'success';
			$order->saveOrder();
			exit;
		} else {
			// Payment failed, cancel membership
			$order = new MemberOrder($data['Reference']);
			if (!$order || empty($order->user_id)) {
				return new WP_REST_Response(['error' => 'Invalid order reference'], 400);
			}

			$order->status = 'cancelled';
			$order->saveOrder();

			pmpro_cancelMembershipLevel( $order->membership_id, $order->user_id );
			exit;
		}
	} else {
		$err = 'Malformed API response from Netcash';
		$order->status = 'error';
		$order->errorcode  = $err;
		$order->error      = $err;
		$order->shorterror = $err;
		exit;
	}

    return new WP_REST_Response(['message' => 'Status updated'], 200);
}

add_action('rest_api_init', function () {
    register_rest_route('pmpro-netcash', '/accept', array(
        'methods' => 'GET, POST',
        'callback' => 'netcash_status_accept',
        'permission_callback' => '__return_true',
    ));

	register_rest_route('pmpro-netcash', '/decline', array(
		'methods' => 'GET, POST',
		'callback' => 'netcash_status_decline',
		'permission_callback' => '__return_true',
	));

	register_rest_route('pmpro-netcash', '/redirect', array(
		'methods' => 'GET, POST',
		'callback' => 'netcash_status_redirect',
		'permission_callback' => '__return_true'
	));

	register_rest_route('pmpro-netcash', '/notify', array(
		'methods' => 'GET, POST',
		'callback' => 'netcash_status_notify',
		'permission_callback' => '__return_true'
	));
});