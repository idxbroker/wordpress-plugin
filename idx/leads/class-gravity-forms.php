<?php
add_action( 'init', array( 'IDX_Leads_GF', 'init' ) );

class IDX_Leads_GF {

	public function __construct() {
		if ( ! class_exists( 'GFForms' ) ) {
			exit;
		}

		$this->idx_api = new \IDX\Idx_Api();
	}

	public static function init() {
		add_action( 'gform_after_submission', array( 'IDX_Leads_GF', 'idx_put_lead' ), 10, 2 );
		add_filter( 'gform_form_settings_menu', array( 'IDX_Leads_GF', 'idx_leads_gform_settings_menu' ) );
		add_action( 'gform_form_settings_page_idx_broker_leads_page', array( 'IDX_Leads_GF', 'idx_broker_leads_page' ) );
	}

	/**
	 * Idx_api
	 *
	 * @var mixed
	 * @access public
	 */
	public $idx_api;

	public static function idx_leads_gform_settings_menu( $menu_items ) {

		$menu_items[] = array(
			'name'  => 'idx_broker_leads_page',
			'label' => __( 'IDX Broker' ),
			'icon' => 'https://idx-staticassets.s3.amazonaws.com/images/idx-logo.svg'
		);

		return $menu_items;
	}

	public static function idx_broker_leads_page() {
		$idx_api = new \IDX\Idx_Api();

		GFFormSettings::page_header();

		$form_id      = rgget( 'id' );
		$option_name  = 'idx_lead_form_' . $form_id;
		$form_options = get_option( $option_name );

		if (!$form_options) {
			$form_options = [];
			$form_options['enable_lead'] = false;
		}

		$checked      = $form_options['enable_lead'];
		if ( ! isset( $form_options['category'] ) ) {
			$form_options['category'] = '';
		}
		if ( ! isset( $form_options['agent_id'] ) ) {
			$form_options['agent_id'] = '';
		}

		$can_edit_forms = class_exists( 'GFCommon' ) ? GFCommon::current_user_can_any( 'gravityforms_edit_forms' ) : current_user_can( 'manage_options' );

		if ( isset( $_POST['submit'] ) && $can_edit_forms && check_admin_referer( 'idx_gf_lead_settings_' . $form_id ) ) {

			$new_value                = array();
			$new_value['enable_lead'] = isset( $_POST['enable_lead'] ) ? (int) sanitize_text_field( stripslashes( $_POST['enable_lead'] ) ) : 0;
			$new_value['category']    = isset( $_POST['category'] ) ? (string) sanitize_text_field( stripslashes( $_POST['category'] ) ) : 0;
			$new_value['agent_id']    = isset( $_POST['agent_id'] ) ? (int) sanitize_text_field( stripslashes( $_POST['agent_id'] ) ) : 0;

			update_option( $option_name, $new_value, false );
			wp_redirect($_SERVER['HTTP_REFERER']);
		}
		?>
			<h3><img src="https://idx-staticassets.s3.amazonaws.com/images/idx-logo.svg" alt="" style="max-height:25px"></h3>
			<form action="" method="post" id="gform_form_settings">
				<?php wp_nonce_field( 'idx_gf_lead_settings_' . $form_id ); ?>
				<div class="gform-settings-panel gform-settings-panel--full gform-settings-panel--with-title" id="gform-settings-section-lead-capture">
					<div class="gform-settings-panel__title gform-settings-panel__title--header">Lead Capture Settings</div>
					<div class="gform-settings-panel__content">
						<div id="gform_setting_enable_lead" class="gform-settings-field gform-settings-field__toggle">
							<div class="gform-settings-field__header">
								<label class="gform-settings-label" for="enable_lead">Enable Lead Import?</label>
								<button onclick="return false;" onkeypress="return false;" class="gf_tooltip tooltip tooltip_form_button_import_leads" aria-label="<h6>Enable Lead Import</h6>Selecting this option will send form entry data as a lead and lead note to IDX Broker Middleware. If the lead already exists (by email address), a note will be added to the lead.<br /> <strong style='color: red;'>This requires that your form use the advanced &#34;Name&#34; and &#34;Email&#34; fields AND be marked as required.</strong>">
									<i class="gform-icon gform-icon--question-mark" aria-hidden="true"></i>
								</button>
							</div>
							<span class="gform-settings-input__container">
								<input type="checkbox" name="enable_lead" id="enable_lead" value="1" <?php checked( $checked, 1, true ); ?>>
								<label class="gform-field__toggle-container" for="enable_lead">
									<span class="gform-field__toggle-switch"></span>
								</label>
							</span>
						</div>
						<div id="gform_setting_agent_id" class="gform-settings-field gform-settings-field__select">
							<div class="gform-settings-field__header">
								<label class="gform-settings-label" for="agent_id">Assign to agent (optional)</label>
							</div>
							<span class="gform-settings-input__container">
								<select name="agent_id" id="agent_id">
									<?php $idx_api->get_agents_select_list( $form_options['agent_id'] ); ?>
								</select>
							</span>
						</div>
						<div id="gform_setting_category" class="gform-settings-field gform-settings-field__select">
							<div class="gform-settings-field__header">
								<label class="gform-settings-label" for="category">Assign to category (optional)</label>
								<button onclick="return false;" onkeypress="return false;" class="gf_tooltip tooltip tooltip_form_button_import_leads" aria-label="<h6>Assign to Category</h6>You can optionally assign leads to a category in IDX Broker Middleware.">
									<i class="gform-icon gform-icon--question-mark" aria-hidden="true"></i>
								</button>
							</div>
							<span class="gform-settings-input__container">
								<select name="category" id="category">
									<option value="" <?php selected( $form_options['category'], '', 1 ); ?>>---</option>
									<option value="Buyer" <?php selected( $form_options['category'], 'Buyer', 1 ); ?>>Buyer</option>
									<option value="Contact" <?php selected( $form_options['category'], 'Contact', 1 ); ?>>Contact</option>
									<option value="Direct Signup" <?php selected( $form_options['category'], 'Direct Signup', 1 ); ?>>Direct Signup</option>
									<option value="Home Valuation" <?php selected( $form_options['category'], 'Home Valuation', 1 ); ?>>Home Valuation</option>
									<option value="More Info" <?php selected( $form_options['category'], 'More Info', 1 ); ?>>More Info</option>
									<option value="Property Updates" <?php selected( $form_options['category'], 'Property Updates', 1 ); ?>>Property Updates</option>
									<option value="Scheduled Showing" <?php selected( $form_options['category'], 'Scheduled Showing', 1 ); ?>>Scheduled Showing</option>
									<option value="Seller" <?php selected( $form_options['category'], 'Seller', 1 ); ?>>Seller</option>
									<option value="Unknown" <?php selected( $form_options['category'], 'Unknown', 1 ); ?>>Unknown</option>
								</select>
							</span>
						</div>
					</div>
				</div>
				<div class="gform-settings-save-container">
					<button type="submit" id="gform-settings-submit" name="submit" value="save" class="primary button large">Update Settings &nbsp;→</button>
				</div>
			</form>
		<?php
		GFFormSettings::page_footer();
	}

	public static function idx_put_lead( $entry, $form ) {
		$form_id = $form['id'];

		$option_name = 'idx_lead_form_' . $form_id;

		$form_options = get_option( $option_name );

		$checked = $form_options['enable_lead'] ?? false;

		$apikey = get_option( 'idx_broker_apikey' );

		if ( $checked ) {
			if ( ! empty( $apikey ) ) {

				$fields = self::get_all_form_fields( $form_id );

				$code_firstname = (string) self::find_field( $fields, 'First', 'name' );
				$firstname      = htmlspecialchars( $entry[ $code_firstname ] );

				$code_lastname = (string) self::find_field( $fields, 'Last', 'name' );
				$lastname      = htmlspecialchars( $entry[ $code_lastname ] );

				$code_email = (string) self::find_field( $fields, 'Email', 'email' );
				$email      = htmlspecialchars( $entry[ $code_email ] );

				$code_phone = (string) self::find_field( $fields, 'Phone', 'phone' );
				if ( $code_phone ) {
					$phone = htmlspecialchars( $entry[ $code_phone ] );}

				$code_streetAddress = (string) self::find_field( $fields, 'Address (Street Address)' );
				if ( $code_streetAddress ) {
					$streetAddress = htmlspecialchars( $entry[ $code_streetAddress ] );}

				$code_addressLine = (string) self::find_field( $fields, 'Address (Address Line 2)' );
				if ( $code_addressLine ) {
					$addressLine = htmlspecialchars( $entry[ $code_addressLine ] );}

				$code_city = (string) self::find_field( $fields, 'Address (City)' );
				if ( $code_city ) {
					$city = htmlspecialchars( $entry[ $code_city ] );}

				$code_state = (string) self::find_field( $fields, 'Address (State / Province)' );
				if ( $code_state ) {
					$state = htmlspecialchars( $entry[ $code_state ] );}

				$code_zip = (string) self::find_field( $fields, 'Address (ZIP / Postal Code)' );
				if ( $code_zip ) {
					$zip = htmlspecialchars( $entry[ $code_zip ] );}

				$code_country = (string) self::find_field( $fields, 'Address (Country)' );
				if ( $code_country ) {
					$country = htmlspecialchars( $entry[ $code_country ] );}

				// Get agent ID from form field if it exists
				// otherwise get from form settings
				$code_agent_id = (string) self::find_field( $fields, 'Agent ID' );
				if ( $code_agent_id ) {
					$agent_owner = htmlspecialchars( $entry[ $code_agent_id ] );
				} else {
					$agent_owner = ( isset( $form_options['agent_id'] ) ) ? $form_options['agent_id'] : '';
				}

				$lead_data = array(
					'firstName'      => $firstname,
					'lastName'       => $lastname,
					'email'          => $email,
					'phone'          => ( isset( $phone ) ) ? $phone : '',
					'address'        => ( isset( $streetAddress ) ) ? $streetAddress : '',
					'city'           => ( isset( $city ) ) ? $city : '',
					'stateProvince'  => ( isset( $state ) ) ? $state : '',
					'zipCode'        => ( isset( $zip ) ) ? $zip : '',
					'country'        => ( isset( $country ) ) ? $country : '',
					'actualCategory' => ( isset( $form_options['category'] ) ) ? $form_options['category'] : '',
					'agentOwner'     => $agent_owner,
				);
				$api_url   = IDX_API_URL . '/leads/lead';
				$args      = array(
					'method'    => 'PUT',
					'headers'   => array(
						'content-type' => 'application/x-www-form-urlencoded',
						'accesskey'    => get_option( 'idx_broker_apikey' ),
						'outputtype'   => 'json',
					),
					'sslverify' => \IDX\Idx_Api::ssl_verify(),
					'body'      => http_build_query( $lead_data ),
				);
				$response  = wp_remote_request( $api_url, $args );

				// Check for error then add note
				if ( is_wp_error( $response ) ) {
					return;
				} else {

					$decoded_response = json_decode( $response['body'] );

					$note = array(
						'note' => self::output_form_fields( $entry, $form_id ),
					);

					// Add note if lead already exists
					if ( is_string( $decoded_response ) && str_contains($decoded_response, 'Lead already exists') ) {
						$args = array_replace(
							$args,
							array(
								'method' => 'GET',
								'body'   => null,
							)
						);

						// Get leads
						if ( false === ( $all_leads = get_transient( 'idx_leads_cache' ) ) ) {
							$response  = wp_remote_request( $api_url, $args );
							if ( is_wp_error( $response ) ) {
								return;
							}
							$all_leads = json_decode( $response['body'], 1 )['data'];
							set_transient( 'idx_leads', $all_leads, 60 * 60 * 1 );
						}

						// Loop through leads to match email address
						foreach ( $all_leads as $leads => $lead ) {
							if ( $lead['email'] === $email ) {
								$api_url  = IDX_API_URL . '/leads/note/' . $lead['id'];
								$args     = array_replace(
									$args,
									array(
										'method' => 'PUT',
										'body'   => http_build_query( $note ),
									)
								);
								wp_remote_request( $api_url, $args );
								break;
							}
						}
					} else {
						// Add note for new lead
						$lead_id  = $decoded_response->newID;
						$api_url  = IDX_API_URL . '/leads/note/' . $lead_id;
						$args     = array_replace( $args, array( 'body' => http_build_query( $note ) ) );
						wp_remote_request( $api_url, $args );
					}
				}
			}
		}
	}

	private static function get_all_form_fields( $form_id ) {
		$form   = RGFormsModel::get_form_meta( $form_id );
		$fields = array();

		if ( is_array( $form['fields'] ) ) {
			foreach ( $form['fields'] as $field ) {
				if ( isset( $field['inputs'] ) && is_array( $field['inputs'] ) ) {

					foreach ( $field['inputs'] as $input ) {
						$fields[] = array(
							'id'   => $input['id'],
							'name' => GFCommon::get_label( $field, $input['id'] ),
							'type' => $field['type'],
						);
					}
				} elseif ( ! rgar( $field, 'displayOnly' ) ) {
					$fields[] = array(
						'id'   => $field['id'],
						'name' => GFCommon::get_label( $field ),
						'type' => $field['type'],
					);
				}
			}
		}
		return $fields;
	}

	/**
	 * Finds the field ID given the label or optional advanced field type.
	 *
	 * @param  array  $fields Array of fields from get_all_form_fields()
	 * @param  string $label The field label or piece of label if type is name (i.e. first)
	 * @param  string $type   Optional. Advanced field type (name and email)
	 * @uses   self::get_all_form_fields()
	 *
	 * @return int|false      Field ID or false
	 */
	private static function find_field( $fields, $label, $type = null ) {
		foreach ( $fields as $field ) {
			if ( null !== $type && $type === $field['type'] ) {
				if ( 'name' === $type && is_int( strpos( $field['name'], $label ) ) ) {
					return $field['id'];
				} elseif ( 'email' === $type || 'phone' === $type ) {
					return $field['id'];
				}
			} elseif ( $field['name'] === $label ) {
				return $field['id'];
			}
		}
		return false;
	}

	private static function output_form_fields( $entry, $form_id ) {
		$fields = self::get_all_form_fields( $form_id );
		$output = '';
		foreach ( $fields as $field ) {
			$field_id    = $field['id'];
			if ( ! isset( $entry[ $field_id ] ) ) {
				continue;
			}
			$field_entry = htmlspecialchars( $entry[ $field_id ] );

			if ( $field_entry ) {
				$output .= $field['name'] . ":\r\n" . $field_entry . "\r\n\r\n";
			}
		}

		return $output;
	}
}
