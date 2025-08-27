<?php
/**
 * Based on the scripts by Ron Darby shared at
 * https://payfast.io/integration/shopping-carts/paid-memberships-pro/
 *
 * @author     Ron Darby - PayFast
 * @copyright  2009-2014 PayFast (Pty) Ltd
 * @license    http://www.opensource.org/licenses/lgpl-license.php LGPL
 */

// Require the default PMPro Gateway Class.
require_once PMPRO_DIR . '/classes/gateways/class.pmprogateway.php';

// load classes init method
add_action( 'init', array( 'PMProGateway_Netcash', 'init' ) );
class PMProGateway_Netcash extends PMProGateway {

	function __construct( $gateway = NULL ) {
		$this->gateway = $gateway;

		return $this->gateway;
	}

	/**
	 * Run on WP init
	 *
	 * @since 1.8
	 */
	static function init() {
		// make sure Netcash is a gateway option
		add_filter( 'pmpro_gateways', array( 'PMProGateway_Netcash', 'pmpro_gateways' ) );

		// add fields to payment settings
		add_filter( 'pmpro_payment_options', array( 'PMProGateway_Netcash', 'pmpro_payment_options' ) );

		add_filter( 'pmpro_payment_option_fields', array( 'PMProGateway_Netcash', 'pmpro_payment_option_fields' ), 10, 2 );

		if ( get_option( 'pmpro_gateway' ) == 'netcash' ) {
			add_filter( 'pmpro_include_billing_address_fields', '__return_false' );
			add_filter( 'pmpro_include_payment_information_fields', '__return_false' );
			add_filter( 'pmpro_billing_show_payment_method', '__return_false' );
			add_action( 'pmpro_billing_before_submit_button', array( 'PMProGateway_Netcash', 'pmpro_billing_before_submit_button' ) );
		}

		add_filter( 'pmpro_required_billing_fields', array( 'PMProGateway_Netcash', 'pmpro_required_billing_fields' ) );
		add_filter( 'pmpro_checkout_before_submit_button', array( 'PMProGateway_Netcash', 'pmpro_checkout_before_submit_button' ) );
	}

	/**
	 * Make sure this gateway is in the gateways list
	 *
	 * @since 1.8
	 */
	static function pmpro_gateways( $gateways ) {
		if ( empty( $gateways['netcash'] ) ) {
			$gateways['netcash'] = __( 'Netcash', 'pmpro-netcash' );
		}

		return $gateways;
	}

	/* What features does Payfast support
	 * 
	 * @since TBD
	 * 
	 * @return array
	 */
	public static function supports( $feature ) {
		$supports = array(
			'subscription_sync' => true,
		);

		if ( empty( $supports[$feature] ) ) {
			return false;
		}

		return $supports[$feature];
	}

	/**
	 * Get a list of payment options that the this gateway needs/supports.
	 *
	 * @since 1.8
	 */
	static function getGatewayOptions() {
		$options = array(
			// 'payfast_debug',
			'netcash_service_key',
			'netcash_merchant_key',
			// 'payfast_passphrase',
			// 'currency',
			// 'tax_state',
			// 'tax_rate',
		);

		return $options;
	}

	/**
	 * Set payment options for payment settings page.
	 *
	 * @since 1.8
	 */
	static function pmpro_payment_options( $options ) {
		// get stripe options
		$payfast_options = self::getGatewayOptions();

		// merge with others.
		$options = array_merge( $payfast_options, $options );

		return $options;
	}

	/**
	 * Display fields for this gateway's options.
	 *
	 * @since 1.8
	 */
	static function pmpro_payment_option_fields( $values, $gateway ) {      ?>
		<tr class="gateway gateway_netcash" 
			<?php
			if ( $gateway != 'netcash' ) {
				?>
			style="display: none;"<?php } ?>>
			 <th scope="row" valign="top">
				 <label for="netcash_service_key"><?php _e( 'Netcash Service Key', 'pmpro-netcash' ); ?>:</label>
			 </th>
			 <td>
				 <input id="netcash_service_key" name="netcash_service_key" value="<?php echo esc_attr( $values['netcash_service_key'] ); ?>" />
			 </td>
		 </tr>
		 <tr class="gateway gateway_netcash" 
			 <?php
				if ( $gateway != 'netcash' ) {
					?>
				style="display: none;"<?php } ?>>
			 <th scope="row" valign="top">
				 <label for="netcash_merchant_key"><?php _e( 'Netcash Payment Description Prefix', 'pmpro-netcash' ); ?>:</label>
			 </th>
			 <td>
				 <input id="netcash_merchant_key" name="netcash_merchant_key" value="<?php echo esc_attr( $values['netcash_merchant_key'] ); ?>" />
			 </td>
		 </tr>
		 <!-- <tr class="gateway gateway_netcash" 
			 <?php
				if ( $gateway != 'netcash' ) {
					?>
				style="display: none;"<?php } ?>>
			 <th scope="row" valign="top">
				 <label for="payfast_debug"><?php _e( 'Netcash Debug Mode', 'pmpro-netcash' ); ?>:</label>
			 </th>
			 <td>
				 <select name="payfast_debug">
					 <option value="1" 
				 <?php
					if ( isset( $values['payfast_debug'] ) && $values['payfast_debug'] ) {
						?>
							selected="selected"<?php } ?>><?php _e( 'On', 'pmpro-netcash' ); ?>
					</option>
					<option value="0" 
						<?php
						if ( isset( $values['payfast_debug'] ) && ! $values['payfast_debug'] ) {
							?>
							selected="selected"<?php } ?>><?php _e( 'Off', 'pmpro-netcash' ); ?>
					</option>
				 </select>
			 </td>
		 </tr>
		<tr class="gateway gateway_netcash" 
			<?php
			if ( $gateway != 'netcash' ) {
				?>
			style="display: none;"<?php } ?>>
			<th scope="row" valign="top">
				<label for="payfast_passphrase"><?php _e( 'Netcash PassPhrase', 'pmpro-netcash' ); ?>:</label>
			</th>
			<td>
				<input id="payfast_passphrase" name="payfast_passphrase" value="<?php echo esc_attr( $values['payfast_passphrase'] ); ?>" /> &nbsp;<small><?php _e( 'A passphrase is now required for all transactions.', 'pmpro-netcash' ); ?></small>
			</td>
		</tr> -->
		<script>
			//trigger the payment gateway dropdown to make sure fields show up correctly
			jQuery(document).ready(function() {
				pmpro_changeGateway(jQuery('#gateway').val());
			});
		</script>
			<?php
	}

	/**
	 * Remove required billing fields
	 *
	 * @since 1.8
	 */
	static function pmpro_required_billing_fields( $fields ) {

		unset( $fields['bfirstname'] );
		unset( $fields['blastname'] );
		unset( $fields['baddress1'] );
		unset( $fields['bcity'] );
		unset( $fields['bstate'] );
		unset( $fields['bzipcode'] );
		unset( $fields['bphone'] );
		unset( $fields['bemail'] );
		unset( $fields['bcountry'] );
		unset( $fields['CardType'] );
		unset( $fields['AccountNumber'] );
		unset( $fields['ExpirationMonth'] );
		unset( $fields['ExpirationYear'] );
		unset( $fields['CVV'] );

		return $fields;
	}

	/**
	 * Show a notice on the Update Billing screen.
	 * 
	 * @since 1.0.0
	 */
	static function pmpro_billing_before_submit_button() {

		if ( apply_filters( 'pmpro_payfast_hide_update_billing_button', true ) ) {
		?>
		<script>
			jQuery(document).ready(function(){
				jQuery('.pmpro_form_submit').hide();
			});
		</script>
		<?php
		}
		echo sprintf( __( "If you need to update your billing details, please contact the site administrators for assistance.", 'pmpro-netcash'));
	}

	/**
	 * Show information before PMPro's checkout button.
	 *
	 * @since 1.8
	 */
	static function pmpro_checkout_before_submit_button() {
		global $gateway, $pmpro_requirebilling;

		// Bail if gateway isn't PayFast.
		if ( $gateway != 'netcash' ) {
			return;
		}

		// see if Pay By Check Add On is active, if it's selected let's hide the PayFast information.
		if ( defined( 'PMPROPBC_VER' ) ) {
			?>
			<script type="text/javascript">
				jQuery(document).ready(function() { 
					jQuery('input:radio[name=gateway]').on( 'click', function() { 
						 var val = jQuery(this).val();

						 if ( val === 'check' ) {
							 jQuery( '#pmpro_payfast_before_checkout' ).hide();
						 } else {
							 jQuery( '#pmpro_payfast_before_checkout' ).show();
						 }
					});
				});	
			</script>
			<?php } ?>

		<div id="pmpro_payfast_before_checkout" style="text-align:center;">
			<span id="pmpro_payfast_checkout" 
			<?php
			if ( $gateway != 'netcash' || ! $pmpro_requirebilling ) {
				?>
				style="display: none;"<?php } ?>>
				<input type="hidden" name="submit-checkout" value="1" />
				<span class="screen-reader-text"><?php esc_html_e( 'Netcash Checkout description text. Please note that if changing a subscription it may take a minute or two to reflect. Please also login to your Netcash account to ensure the old subscription is cancelled.', 'pmpro-netcash' ); ?></span>
				<p><?php echo '<strong>' . esc_html__( 'NOTE:', 'pmpro-netcash' ) . '</strong> ' . esc_html__( 'if changing a subscription it may take a minute or two to reflect. Please also login to your Netcash account to ensure the old subscription is cancelled.', 'pmpro-netcash' ); ?> </p>
				<p><img src="<?php echo plugins_url( 'img/netcash_logo.png', __DIR__ ); ?>" alt="Payfast logo" width="100px" /></p>
			</span>
		</div>
			<?php
	}

	function process( &$order ) {
		if ( empty( $order->code ) ) {
			$order->code = $order->getRandomCode();
		}

		// clean up a couple values
		$order->payment_type = 'Netcash';
		$order->CardType     = '';
		$order->cardtype     = '';
		$order->status = 'token';
		$order->saveOrder();

		pmpro_save_checkout_data_to_order( $order );
		do_action( 'pmpro_before_send_to_payfast', $order->user_id, $order );

		$this->sendToNetcash( $order );
	}

	function sendToNetcash( $order ) {
		// TODO: Check if order number has active subscription to avoid users going back and paying twice
		// This can happen  when again ..?
		if ( empty( $order->code ) ) {
			$order->code = $order->getRandomCode();
		}

		$order->payment_type = 'Netcash';
		$order->CardType = "";
		$order->cardtype = "";
		$order->ProfileStartDate = date_i18n( 'Y-m-d', current_time( 'timestamp' ) );

		// Get the level amount so we can set the initial payment amount.
		$level = $order->getMembershipLevelAtCheckout();
		$payment_prefix = get_option( 'pmpro_netcash_merchant_key' );
		$level_name = $level->name;

		// taxes on initial payment
		$initial_payment     = $order->subtotal;
		$initial_payment_tax = $order->getTaxForPrice( $initial_payment );
		$initial_payment     = round( (float) $initial_payment + (float) $initial_payment_tax, 2 );

		// taxes on the amount
		$billing_amount          = empty( $level->billing_amount ) ? 0 : $level->billing_amount;
		$billing_amount_tax      = $order->getTaxForPrice( $billing_amount );
		$billing_amount          = round( (float) $billing_amount + (float) $billing_amount_tax, 2 );

		$user = get_userdata( $order->user_id );
		// Store the subscription starting date here

		$netcash_url = "https://paynow.netcash.co.za/site/paynow.aspx"; // Netcash Payment Gateway URL
		$params = [
			"m1" => get_option( 'pmpro_netcash_service_key' ), // Service Key
			"m2" => "24ade73c-98cf-47b3-99be-cc7b867b3080", // Vendor Key
			"p2" => strval( $order->code ), // Unique Transaction ID
			"p3" => $payment_prefix . " - " . $level_name,
			"p4" => strval( $initial_payment ), // Amount
			"Budget" => "N", // Required field
			"m9" => $user->user_email, // Cardholder's email
			// "m11" => get_user_meta( $order->user_id, 'phone_number', true ), // Cardholder's mobile number
			"m14" => "1", // Request subscription token
			"m15" => "11ad173c-9d3f-43b3-19se-as7b865e3099", // Credit card token
			"m16" => "1", // Subscription indicator
			"m17" => "999", // Number of cycles
			"m18" => "6", // Can we make this configurable?
			"m19" => date( 'Y-m-d', strtotime( '+1 day', current_time( 'timestamp' ) ) ), // Start date
			"m20" => strval( $billing_amount ) // Recurring amount
		];

		$order->notes = date( 'Ymd', strtotime( '+1 day', current_time( 'timestamp' ) ) );
		$order->status = 'token';
		$order->payment_transaction_id = $order->code;
		$order->subscription_transaction_id = $order->code;
		$order->tax = $initial_payment_tax;
		$order->total = $initial_payment;		

		// Save the order before redirecting to Netcash.
		$order->saveOrder();

		// Convert parameters to URL query string
		$query_string = http_build_query($params);
		$redirect_url = $netcash_url . "?" . $query_string;

		// Redirect user
		wp_redirect($redirect_url);
	}

	function subscribe( &$order ) {
		if ( empty( $order->code ) ) {
			$order->code = $order->getRandomCode();
		}

		// filter order before subscription. use with care.
		$order = apply_filters( 'pmpro_subscribe_order', $order, $this );

		$order->status                      = 'success';
		$order->payment_transaction_id      = $order->code;
		$order->subscription_transaction_id = $order->code;

		// update order
		$order->saveOrder();

		return true;
	}

	/**
	 * Cancel subscription at the gateway.
	 * Supports PMPro 3.2+
	 *
	 * @param Object $subscription
	 * @return bool	$success Returns whether the subscription was successfully cancelled.
	 * @since 1.5
	 */
	function cancel_subscription( $subscription ) {
		$user = get_userdata( $subscription->get_orders()[0]->user_id );
		$subscription_id = $subscription->get_subscription_transaction_id();
		$last_order = $subscription->get_orders( array( 'subscription_transaction_id' => $subscription_id, 'limit' => 100 ) );

		// Get the last order, if it's empty then we can't cancel the subscription.
		if ( empty( $last_order ) ) {
			return false;
		} else {
			$order = end($last_order);
		}

		$user = get_userdata( $order->user_id );
		$myemail = new PMProEmail();
		$myemail->sendCancelEmail( $user );

		$myemail = new PMProEmail();
		$myemail->sendCancelAdminEmail( $user, $order->membership_id );

		$wsdl = 'https://ws.netcash.co.za/PayNow/PayNow.svc?wsdl';

		// Initialize SoapClient using WSDL
		$client = new SoapClient($wsdl);

		$params = [
			'M1' => get_option( 'pmpro_netcash_service_key' ),
			'P2' => strval( $order->code ),
			'M17' => 999,
			'M18' => 1,
			'M19' => date( 'Ymd', strtotime( '+1 day', $order->get_subscription()->get_startdate() ) ),
			'M20' => $order->get_subscription()->get_billing_amount(),
			'Active' => false,
		];

		try {
			// Call the UpdateSubscriptions method
			$response = $client->UpdateSubscriptions($params);
		} catch (SoapFault $e) {
			// Handle SOAP errors
			$err = "Error: " . $e->getMessage();
			$order->updateStatus( 'error' );
			$order->errorcode  = $err;
			$order->error      = $err;
			$order->shorterror = $err;

			return esc_html('Error: ' . $err, 'pmpro-netcash');

			return false;
		}

		return true;
	}

	/**
     * Function to handle cancellations of Subscriptions.
     *
     * @param object $subscription The PMPro Subscription Object
     * @return string|null Error message returned from gateway.
     * @since 1.5
     */
    function update_subscription_info( $subscription ) {
		// 1) Grab the latest order
        $subs_id = $subscription->get_subscription_transaction_id();
        $orders  = $subscription->get_orders([
            'subscription_transaction_id' => $subs_id,
            'limit'                       => 1,
        ]);

        if ( empty( $orders ) ) {
            return __( 'No matching order found', 'pmpro-netcash' );
        }

		$order = $orders[0];

        // 2) Check Netcash
        $req = wp_remote_get('https://ws.netcash.co.za/PayNow/TransactionStatus/Check?RequestTrace=' . $order->paypal_token);
        $req_status = wp_remote_retrieve_response_code($req);
		$res = wp_remote_retrieve_body($req);
        $json = json_decode($res, true);

        if ( isset( $json['TransactionAccepted'] ) ) {
            $new_status = $json['TransactionAccepted'] ? 'active' : 'cancelled';
        } elseif ( $code === 200 && $order->status === 'success' ) {
            $new_status = 'cancelled';
        } else {
            return __( 'Transaction not found or untraceable', 'pmpro-netcash' );
        }

        // 3) Normalize and compare old vs new
        $old_status_raw = $subscription->get( 'status' );
        $old_status     = (string) $old_status_raw;           // null → ''
        
        // 3a) If this is the bootstrap from “nothing” → active, bail silently
        if ( empty( $old_status ) && $new_status === 'active' ) {
            return '';
        }

        // 3b) If nothing really changed, bail silently
        if ( $old_status === $new_status ) {
            return '';
        }

        // 4) Persist the real change (fires PMPro’s email hooks exactly once)
        $subscription->set([ 'status' => $new_status ]);

        // 5) Silence on success
        return '';
    }
} //end of class
