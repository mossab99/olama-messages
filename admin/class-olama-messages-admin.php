<?php
/**
 * Admin controller — registers menus and renders all 8 admin pages.
 *
 * Pages:
 *  1. Dashboard (updated with campaign/queue/template stats)
 *  2. Campaigns [NEW]
 *  3. New Campaign / Edit Campaign [NEW]
 *  4. Templates [NEW]
 *  5. SMS Dispatch Queue [NEW]
 *  6. Recipients Preview (from Phase 1.5)
 *  7. Payment Report Links (from Phase 1)
 *  8. Settings (from Phase 1.5)
 *
 * @package Olama_Messages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Olama_Messages_Admin {

	/** @var Olama_Messages_Plugin */
	private $plugin;
	private $modern;

	public function __construct( Olama_Messages_Plugin $plugin ) {
		$this->plugin = $plugin;
		$this->modern = new Olama_Messages_Modern_Admin( $plugin );
	}

	// ─── Init ────────────────────────────────────────────────────────────────

	public function init() {
		add_action( 'admin_menu',            array( $this, 'register_menus' ) );
        add_filter( 'admin_body_class', array( $this, 'workspace_body_class' ) );
		add_action( 'admin_menu',            array( $this, 'reorder_submenus' ), 99 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );

		// Token / settings actions (Phase 1 / 1.5)
		add_action( 'admin_post_olama_msg_generate_token',  array( $this, 'handle_generate_token' ) );
		add_action( 'admin_post_olama_msg_generate_manual_token',  array( $this, 'handle_generate_manual_token' ) );
		add_action( 'admin_post_olama_msg_revoke_token',    array( $this, 'handle_revoke_token' ) );
		add_action( 'admin_post_olama_msg_delete_token',    array( $this, 'handle_delete_token' ) );
		add_action( 'admin_post_olama_msg_clear_all_tokens', array( $this, 'handle_clear_all_tokens' ) );
		add_action( 'admin_post_olama_msg_delete_queue_item', array( $this, 'handle_delete_queue_item' ) );
		add_action( 'admin_post_olama_msg_save_settings',   array( $this, 'handle_save_settings' ) );
		add_action( 'admin_post_olama_msg_sync_phone_book', array( $this, 'handle_sync_phone_book' ) );
		add_action( 'admin_post_olama_msg_export_phone_book', array( $this, 'handle_export_phone_book' ) );
		add_action( 'admin_post_olama_msg_export_active_school', array( $this, 'handle_export_active_school' ) );
        add_action( 'admin_post_olama_msg_export_delivery', array( $this, 'handle_export_delivery' ) );
        add_action( 'wp_ajax_olama_msg_recipient_detail', array( $this, 'ajax_recipient_detail' ) );

		// Template actions (Phase 2)
		add_action( 'admin_post_olama_msg_save_template',   array( $this, 'handle_save_template' ) );
		add_action( 'admin_post_olama_msg_delete_template', array( $this, 'handle_delete_template' ) );

		// Campaign actions (Phase 2)
		add_action( 'admin_post_olama_msg_save_campaign',     array( $this, 'handle_save_campaign' ) );
		add_action( 'admin_post_olama_msg_delete_campaign',   array( $this, 'handle_delete_campaign' ) );
		add_action( 'admin_post_olama_msg_archive_campaign',  array( $this, 'handle_archive_campaign' ) );
		add_action( 'admin_post_olama_msg_prepare_campaign',  array( $this, 'handle_prepare_campaign' ) );
		add_action( 'admin_post_olama_msg_reset_campaign',    array( $this, 'handle_reset_campaign' ) );
		add_action( 'admin_post_olama_msg_cancel_campaign',   array( $this, 'handle_cancel_campaign' ) );

		// Campaign sending lifecycle actions (Phase 4 Run 4B)
		add_action( 'admin_post_olama_msg_start_campaign',    array( $this, 'handle_start_campaign' ) );
		add_action( 'admin_post_olama_msg_pause_campaign',    array( $this, 'handle_pause_campaign' ) );
		add_action( 'admin_post_olama_msg_resume_campaign',   array( $this, 'handle_resume_campaign' ) );
		add_action( 'admin_post_olama_msg_review_sms', array( $this, 'handle_review_sms' ) );

		// Agent actions (Phase 3)
		add_action( 'admin_post_olama_msg_save_agent',        array( $this, 'handle_save_agent' ) );
		add_action( 'admin_post_olama_msg_revoke_agent',      array( $this, 'handle_revoke_agent' ) );
		add_action( 'admin_post_olama_msg_delete_agent',      array( $this, 'handle_delete_agent' ) );

		// Direct Message actions (Phase 4D Stabilization)
		add_action( 'admin_post_olama_msg_send_direct',         array( $this, 'handle_send_direct' ) );
		add_action( 'wp_ajax_olama_msg_search_families',        array( $this, 'ajax_search_families' ) );
		add_action( 'wp_ajax_olama_msg_render_direct_template',  array( $this, 'ajax_render_direct_template' ) );

		// AJAX actions
		add_action( 'wp_ajax_olama_msg_preview_sms',             array( $this, 'ajax_preview_sms' ) );
		add_action( 'wp_ajax_olama_msg_preview_report',          array( $this, 'ajax_preview_report' ) );
		add_action( 'wp_ajax_olama_msg_preview_campaign_ajax',   array( $this, 'ajax_preview_campaign' ) );
		add_action( 'wp_ajax_olama_msg_transport_route_options', array( $this, 'ajax_transport_route_options' ) );
		add_action( 'wp_ajax_olama_msg_agent_workspace', array( $this, 'ajax_agent_workspace' ) );
		add_action( 'wp_ajax_olama_msg_campaign_progress',       array( $this, 'ajax_campaign_progress' ) );
		add_action( 'wp_ajax_olama_msg_save_campaign_draft',      array( $this, 'ajax_save_campaign_draft' ) );
		add_action( 'wp_ajax_olama_msg_save_recipient_override',  array( $this, 'ajax_save_recipient_override' ) );
		add_action( 'wp_ajax_olama_msg_prepare_campaign_ajax',     array( $this, 'ajax_prepare_campaign' ) );

		// ── New: audience filter option providers ──────────────────────────────
		add_action( 'wp_ajax_olama_msg_audience_school_options',   array( $this, 'ajax_audience_school_options' ) );
		add_action( 'wp_ajax_olama_msg_audience_section_options',  array( $this, 'ajax_audience_section_options' ) );
		add_action( 'wp_ajax_olama_msg_audience_transport_options', array( $this, 'ajax_audience_transport_options' ) );
	}


	// ─── Menus ───────────────────────────────────────────────────────────────

	public function register_menus() {
		add_menu_page(
			__( 'Olama Messages', 'olama-messages' ),
			__( 'Olama Messages', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages',
			Olama_Messages_Workspace::callback( $this->modern, 'overview', $this->plugin ),
			'dashicons-email-alt',
			56
		);

		add_submenu_page(
			'olama-messages',
			__( 'Overview', 'olama-messages' ),
			__( 'Overview', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages',
			Olama_Messages_Workspace::callback( $this->modern, 'overview', $this->plugin ),
			1
		);

		add_submenu_page(
			'olama-messages',
			__( 'Campaign Center', 'olama-messages' ),
			__( 'Campaign Center', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-campaigns',
			Olama_Messages_Workspace::callback( $this->modern, 'campaigns', $this->plugin ),
			2
		);

		add_submenu_page(
			'olama-messages',
			__( 'Message Library', 'olama-messages' ),
			__( 'Message Library', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-templates',
			Olama_Messages_Workspace::callback( $this, 'page_templates', $this->plugin ),
			4
		);

		add_submenu_page(
			'olama-messages',
			__( 'Delivery Operations', 'olama-messages' ),
			__( 'Delivery Operations', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-delivery',
			Olama_Messages_Workspace::callback( $this->modern, 'delivery', $this->plugin ),
			5
		);

		add_submenu_page(
			null,
			__( 'Recipients Preview', 'olama-messages' ),
			__( 'Recipients Preview', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-recipients',
			Olama_Messages_Workspace::callback( $this, 'page_recipients', $this->plugin )
		);

		add_submenu_page(
			'olama-messages',
			__( 'Parent Report Links', 'olama-messages' ),
			__( 'Parent Report Links', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-tokens',
			Olama_Messages_Workspace::callback( $this, 'page_tokens', $this->plugin ),
			6
		);

		add_submenu_page(
			'olama-messages',
			__( 'Settings', 'olama-messages' ),
			__( 'Settings', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-settings',
			Olama_Messages_Workspace::callback( $this, 'page_settings', $this->plugin ),
			7
		);

		add_submenu_page(
			null,
			__( 'Sending Agents', 'olama-messages' ),
			__( 'Sending Agents', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-agents',
			Olama_Messages_Workspace::callback( $this, 'page_agents', $this->plugin )
		);

		// Legacy queue URL remains valid but delegates to Delivery Operations.
		add_submenu_page(
			null,
			__( 'Delivery Operations', 'olama-messages' ),
			__( 'Delivery Operations', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-queue',
			Olama_Messages_Workspace::callback( $this->modern, 'delivery', $this->plugin )
		);

		add_submenu_page(
			'olama-messages',
			__( 'Quick Send', 'olama-messages' ),
			__( 'Quick Send', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-direct',
			Olama_Messages_Workspace::callback( $this, 'page_direct_message', $this->plugin ),
			3
		);

		add_submenu_page(
			'olama-messages',
			__( 'Phone Book', 'olama-messages' ),
			__( 'Phone Book', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-phone-book',
			Olama_Messages_Workspace::callback( $this->modern, 'phone_book', $this->plugin ),
			4
		);

		add_submenu_page(
			'olama-messages',
			__( 'Reports', 'olama-messages' ),
			__( 'Reports', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-reports',
			Olama_Messages_Workspace::callback( $this->modern, 'reports', $this->plugin ),
			5
		);

		// Hidden page for Add/Edit Campaign
		add_submenu_page(
			null,
			__( 'New Campaign', 'olama-messages' ),
			__( 'New Campaign', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-new-campaign',
			Olama_Messages_Workspace::callback( $this->modern, 'wizard', $this->plugin )
		);

		// Hidden page for Campaign Progress (Phase 4 Run 4B)
		add_submenu_page(
			null,
			__( 'Campaign Progress', 'olama-messages' ),
			__( 'Campaign Progress', 'olama-messages' ),
			'olama_access_messages',
			'olama-messages-campaign-progress',
			Olama_Messages_Workspace::callback( $this, 'page_campaign_progress', $this->plugin )
		);
	}

	// ─── Assets ──────────────────────────────────────────────────────────────

    public function workspace_body_class( $classes ) {
        if ( 0 === strpos( sanitize_key( $_GET['page'] ?? '' ), 'olama-messages' ) && current_user_can( 'olama_access_messages' ) ) { $classes .= ' olama-workspace'; }
        return $classes;
    }
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'olama-messages' ) === false ) {
			return;
		}
		wp_enqueue_style(
			'olama-messages-admin',
			OLAMA_MSG_URL . 'assets/admin.css',
			array(),
			(string) filemtime( OLAMA_MSG_PATH . 'assets/admin.css' )
		);
        wp_enqueue_style( 'olama-messages-workspace', OLAMA_MSG_URL . 'assets/workspace.css', array( 'olama-messages-admin' ), (string) filemtime( OLAMA_MSG_PATH . 'assets/workspace.css' ) );
        wp_enqueue_script( 'olama-messages-workspace', OLAMA_MSG_URL . 'assets/workspace.js', array( 'jquery', 'olama-messages-sms-segmentation' ), (string) filemtime( OLAMA_MSG_PATH . 'assets/workspace.js' ), true );
		wp_enqueue_script(
			'olama-messages-admin',
			OLAMA_MSG_URL . 'assets/admin.js',
			array( 'jquery' ),
			(string) filemtime( OLAMA_MSG_PATH . 'assets/admin.js' ),
			true
		);
		wp_localize_script( 'olama-messages-admin', 'olamaMsgAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'olama_msg_ajax' ),
            'i18n' => (function_exists('olama_erp_rtl') ? olama_erp_rtl() : is_rtl()) ? Olama_Messages_Workspace::arabic_labels() : array(),
		) );

		wp_enqueue_script(
			'olama-messages-sms-segmentation',
			OLAMA_MSG_URL . 'assets/sms-segmentation.js',
			array(),
			(string) filemtime( OLAMA_MSG_PATH . 'assets/sms-segmentation.js' ),
			true
		);
		if ( false !== strpos( $hook, 'olama-messages-new-campaign' ) ) {
			wp_enqueue_script(
				'olama-messages-campaign-wizard',
				OLAMA_MSG_URL . 'assets/admin-campaign-wizard.js',
				array( 'jquery', 'olama-messages-sms-segmentation' ),
				(string) filemtime( OLAMA_MSG_PATH . 'assets/admin-campaign-wizard.js' ),
				true
			);
		}
	}

	/** Keep the operator workflow in a predictable intent-first order. */
	public function reorder_submenus() {
		global $submenu;
		if ( empty( $submenu['olama-messages'] ) ) {
			return;
		}
		$order = array(
			'olama-messages'           => 1,
			'olama-messages-campaigns' => 2,
			'olama-messages-direct'    => 3,
			'olama-messages-phone-book'=> 4,
			'olama-messages-reports'   => 5,
			'olama-messages-templates' => 6,
			'olama-messages-delivery'  => 7,
			'olama-messages-tokens'    => 8,
			'olama-messages-settings'  => 9,
		);
		usort(
			$submenu['olama-messages'],
			static function ( $a, $b ) use ( $order ) {
				return ( $order[ $a[2] ] ?? 99 ) <=> ( $order[ $b[2] ] ?? 99 );
			}
		);
	}

	/** Autosave the editable fields of a draft campaign. */
	private function require_workspace($section) {
        if (!class_exists('Olama_Users_Navigation')) return;
        if (current_user_can('olama_page_messages_' . $section)) return;
        if (wp_doing_ajax()) {
            wp_send_json_error(array('message' => __('Unauthorized', 'olama-messages')), 403);
        }
        wp_die(esc_html__('Unauthorized', 'olama-messages'), '', array('response' => 403));
    }

    public function ajax_save_campaign_draft() {
        $this->require_workspace('new_campaign');
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}

		$id = absint( $_POST['campaign_id'] ?? 0 );
		$existing = $id ? $this->plugin->campaigns()->get_campaign( $id ) : null;
		$filters = is_array( $existing['filters'] ?? null ) ? $existing['filters'] : array();
		$filters['ui_step'] = max( 1, min( 5, absint( $_POST['ui_step'] ?? 1 ) ) );

		// Capture academic filters
		if ( isset( $_POST['filter_school_id'] ) ) { $filters['school_id'] = sanitize_text_field( wp_unslash( $_POST['filter_school_id'] ) ); }
		if ( isset( $_POST['filter_class_id'] ) ) { $filters['class_id'] = sanitize_text_field( wp_unslash( $_POST['filter_class_id'] ) ); }
		if ( isset( $_POST['filter_section_id'] ) ) { $filters['section_id'] = sanitize_text_field( wp_unslash( $_POST['filter_section_id'] ) ); }

		// Capture transportation filters
		if ( isset( $_POST['filter_major_area_id'] ) ) { $filters['major_area_id'] = sanitize_text_field( wp_unslash( $_POST['filter_major_area_id'] ) ); }
		if ( isset( $_POST['filter_departure_bus'] ) ) { $filters['departure_bus'] = sanitize_text_field( wp_unslash( $_POST['filter_departure_bus'] ) ); }
		if ( isset( $_POST['filter_arrival_bus'] ) ) { $filters['arrival_bus'] = sanitize_text_field( wp_unslash( $_POST['filter_arrival_bus'] ) ); }

		// Capture store filters
		if ( isset( $_POST['filter_store_item_type'] ) ) { $filters['store_item_type'] = sanitize_text_field( wp_unslash( $_POST['filter_store_item_type'] ) ); }

		// Capture finance filters
		if ( isset( $_POST['filter_due_month'] ) ) {
			$due_month = sanitize_text_field( wp_unslash( $_POST['filter_due_month'] ) );
			$filters['due_month'] = preg_match( '/^\d{4}-(0[1-9]|1[0-2])$/', $due_month ) ? $due_month : '';
		}
		if ( isset( $_POST['filter_min_balance'] ) ) {
			$raw_min = sanitize_text_field( wp_unslash( $_POST['filter_min_balance'] ) );
			$filters['min_balance'] = '' !== $raw_min ? (float) $raw_min : null;
		}
		if ( isset( $_POST['ui_step'] ) && in_array( (int) $_POST['ui_step'], array(1,2), true ) ) {
			$filters['exclude_credit_balances'] = ! empty( $_POST['filter_exclude_credit'] ) ? 1 : 0;
			$filters['exclude_zero_balances']   = ! empty( $_POST['filter_exclude_zero'] ) ? 1 : 0;
		}

		$data = array(
			'title'              => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
			'study_year'         => sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) ),
			'target_type'        => sanitize_key( $_POST['target_type'] ?? 'finance_outstanding' ),
			'recipient_policy'   => sanitize_key( $_POST['recipient_policy'] ?? 'father_first' ),
			'template_id'        => ! empty( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : null,
			'message_body_draft' => sanitize_textarea_field( wp_unslash( $_POST['message_body_draft'] ?? '' ) ),
			'filters_json'       => $filters,
		);

		try {
			if ( $id ) {
				$this->plugin->campaigns()->update_campaign( $id, $data );
			} else {
				if ( '' === $data['title'] ) {
					$data['title'] = __( 'Untitled campaign', 'olama-messages' );
				}
				$id = $this->plugin->campaigns()->create_campaign( $data );
			}
			wp_send_json_success(
				array(
					'campaign_id' => $id,
					'saved_at'    => current_time( 'H:i:s' ),
					'url'         => admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $id ),
				)
			);
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 409 );
		}
	}

	/** Prepare a wizard campaign and return the authorization-stage URL. */
	public function ajax_prepare_campaign() {
        $this->require_workspace('new_campaign');
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}

		$id = absint( $_POST['campaign_id'] ?? 0 );
		if ( ! $id ) {
			wp_send_json_error( array( 'message' => __( 'Save the campaign before preparing it.', 'olama-messages' ) ), 400 );
		}

		try {
			$result = $this->plugin->campaigns()->prepare_campaign( $id );
			wp_send_json_success(
				array(
					'total_prepared' => absint( $result['total_prepared'] ?? 0 ),
					'url'            => admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $id . '&step=5' ),
				)
			);
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 409 );
		}
	}

	/** Persist one or a page-sized batch of preview overrides. */
	public function ajax_save_recipient_override() {
        $this->require_workspace('new_campaign');
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}
		$id       = absint( $_POST['campaign_id'] ?? 0 );
		$key      = sanitize_text_field( wp_unslash( $_POST['override_key'] ?? '' ) );
		$scope    = sanitize_key( wp_unslash( $_POST['selection_scope'] ?? '' ) );
		$changes  = array();
		$raw_bulk = wp_unslash( $_POST['overrides'] ?? '' );
		if ( '' !== $raw_bulk ) {
			$decoded = json_decode( $raw_bulk, true );
			if ( is_array( $decoded ) ) {
				$changes = array_slice( $decoded, 0, 100, true );
			}
		} elseif ( '' !== $key ) {
			$changes[ $key ] = array(
				'excluded' => ! empty( $_POST['excluded'] ),
				'message'  => wp_unslash( $_POST['message'] ?? '' ),
			);
		}
		if ( ! $id || ( 'all' !== $scope && empty( $changes ) ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid recipient override.', 'olama-messages' ) ), 400 );
		}
		$campaign = $this->plugin->campaigns()->get_campaign( $id );
		if ( ! $campaign || 'draft' !== $campaign['status'] ) {
			wp_send_json_error( array( 'message' => __( 'Only draft campaigns can be changed.', 'olama-messages' ) ), 409 );
		}
		if ( 'all' === $scope ) {
			$select_all = '1' === sanitize_text_field( wp_unslash( $_POST['selected'] ?? '0' ) );
			try {
				$all_targets = $this->plugin->campaigns()->preview_candidates(
					$id,
					array( 'show_excluded' => true )
				);
			} catch ( Exception $e ) {
				wp_send_json_error( array( 'message' => $e->getMessage() ), 409 );
			}
			foreach ( $all_targets['items'] ?? array() as $target ) {
				$is_selectable = ! empty( $target['included'] ) || 'manually_excluded' === ( $target['excluded_reason'] ?? '' );
				if ( ! $is_selectable ) {
					continue;
				}
				$target_key = (string) ( $target['oracle_family_id'] ?? '' ) . ':' . (string) ( $target['recipient_type'] ?? '' );
				$changes[ $target_key ] = array( 'excluded' => ! $select_all );
				if ( count( $changes ) > 5000 ) {
					wp_send_json_error( array( 'message' => __( 'This campaign has too many recipient targets to update at once.', 'olama-messages' ) ), 409 );
				}
			}
		}
		$filters = $campaign['filters'];
		$filters['recipient_overrides'] = is_array( $filters['recipient_overrides'] ?? null ) ? $filters['recipient_overrides'] : array();
		foreach ( $changes as $change_key => $change ) {
			$change_key = sanitize_text_field( (string) $change_key );
			if ( ! preg_match( '/^[A-Za-z0-9_-]+:(father|mother|sponsor)$/', $change_key ) || ! is_array( $change ) ) {
				wp_send_json_error( array( 'message' => __( 'Invalid recipient override.', 'olama-messages' ) ), 400 );
			}
			$existing_override = is_array( $filters['recipient_overrides'][ $change_key ] ?? null )
				? $filters['recipient_overrides'][ $change_key ]
				: array();
			$filters['recipient_overrides'][ $change_key ] = array(
				'excluded' => ! empty( $change['excluded'] ),
				'message'  => array_key_exists( 'message', $change )
					? mb_substr( sanitize_textarea_field( $change['message'] ), 0, 1600 )
					: (string) ( $existing_override['message'] ?? '' ),
			);
		}
		try {
			$this->plugin->campaigns()->update_campaign( $id, array( 'filters_json' => $filters ) );
			wp_send_json_success(
				array(
					'saved_at'      => current_time( 'H:i:s' ),
					'updated_count' => count( $changes ),
				)
			);
		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => $e->getMessage() ), 409 );
		}
	}

	// ─── Classified Audience AJAX Handlers ───────────────────────────────────

	/**
	 * Return list of unique school names for the Academic audience filter.
	 * GET params: study_year (optional)
	 */
	public function ajax_audience_school_options() {
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}
		$study_year = sanitize_text_field( wp_unslash( $_GET['study_year'] ?? '' ) );
		if ( ! function_exists( 'olama_core' ) ) {
			wp_send_json_error( array( 'message' => __( 'Core plugin unavailable.', 'olama-messages' ) ), 503 );
		}
		global $wpdb;
		$sy_table = olama_core()->read_models()->table( 'student_years' );
		$where    = array( "school_name IS NOT NULL", "school_name <> ''" );
		$values   = array();
		if ( $study_year !== '' ) {
			$alt      = strpos( $study_year, '/' ) !== false ? str_replace( '/', '-', $study_year ) : str_replace( '-', '/', $study_year );
			$where[]  = 'study_year IN (%s, %s)';
			array_push( $values, $study_year, $alt );
		}
		$where_sql = 'WHERE ' . implode( ' AND ', $where );
		$sql       = "SELECT DISTINCT school_id, school_name FROM `{$sy_table}` {$where_sql} ORDER BY school_name ASC";
		$rows      = $values ? $wpdb->get_results( $wpdb->prepare( $sql, $values ), ARRAY_A ) : $wpdb->get_results( $sql, ARRAY_A );
		$schools   = array_values( array_map( static function ( $r ) {
			return array( 'id' => (string) $r['school_id'], 'name' => (string) $r['school_name'] );
		}, (array) $rows ) );
		wp_send_json_success( array( 'schools' => $schools ) );
	}

	/**
	 * Return grades and sections for the Academic audience filter.
	 * GET params: study_year, school_id (optional), class_id (optional)
	 */
	public function ajax_audience_section_options() {
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}
		$study_year = sanitize_text_field( wp_unslash( $_GET['study_year'] ?? '' ) );
		$school_id  = sanitize_text_field( wp_unslash( $_GET['school_id'] ?? '' ) );
		$class_id   = sanitize_text_field( wp_unslash( $_GET['class_id'] ?? '' ) );
		if ( ! function_exists( 'olama_core' ) ) {
			wp_send_json_error( array( 'message' => __( 'Core plugin unavailable.', 'olama-messages' ) ), 503 );
		}
		global $wpdb;
		$sy_table   = olama_core()->read_models()->table( 'student_years' );
		$where      = array( "class_name IS NOT NULL", "class_name <> ''" );
		$values     = array();
		if ( $study_year !== '' ) {
			$alt      = strpos( $study_year, '/' ) !== false ? str_replace( '/', '-', $study_year ) : str_replace( '-', '/', $study_year );
			$where[]  = 'study_year IN (%s, %s)';
			array_push( $values, $study_year, $alt );
		}
		if ( $school_id !== '' ) {
			$where[]  = 'school_id = %s';
			$values[] = $school_id;
		}
		$where_sql  = 'WHERE ' . implode( ' AND ', $where );
		$grades     = $values
			? $wpdb->get_results( $wpdb->prepare( "SELECT DISTINCT class_id, class_name FROM `{$sy_table}` {$where_sql} ORDER BY class_name ASC", $values ), ARRAY_A )
			: $wpdb->get_results( "SELECT DISTINCT class_id, class_name FROM `{$sy_table}` {$where_sql} ORDER BY class_name ASC", ARRAY_A );
		$sec_where  = $where;
		$sec_values = $values;
		if ( $class_id !== '' ) {
			$sec_where[]  = 'class_id = %s';
			$sec_values[] = $class_id;
		}
		$sec_where[] = "section_name IS NOT NULL";
		$sec_where[] = "section_name <> ''";
		$sec_sql     = "SELECT DISTINCT section_id, section_name, class_id FROM `{$sy_table}` WHERE " . implode( ' AND ', $sec_where ) . ' ORDER BY section_name ASC';
		$sections    = $sec_values
			? $wpdb->get_results( $wpdb->prepare( $sec_sql, $sec_values ), ARRAY_A )
			: $wpdb->get_results( $sec_sql, ARRAY_A );
		wp_send_json_success( array(
			'grades'   => array_values( array_map( static function ( $r ) {
				return array( 'id' => (string) $r['class_id'], 'name' => (string) $r['class_name'] );
			}, (array) $grades ) ),
			'sections' => array_values( array_map( static function ( $r ) {
				return array( 'id' => (string) $r['section_id'], 'name' => (string) $r['section_name'], 'class_id' => (string) $r['class_id'] );
			}, (array) $sections ) ),
		) );
	}

	/**
	 * Return available transportation filter options (buses + areas + routes).
	 * GET params: study_year
	 */
	public function ajax_audience_transport_options() {
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}
		$study_year = sanitize_text_field( wp_unslash( $_GET['study_year'] ?? '' ) );
		if ( ! function_exists( 'olama_core' ) ) {
			wp_send_json_error( array( 'message' => __( 'Core plugin unavailable.', 'olama-messages' ) ), 503 );
		}
		$core_options = array(
			'departure_buses' => array(),
			'arrival_buses'   => array(),
			'routes'          => array(),
		);
		try {
			$core_options = olama_core()->transportation()->get_options( $study_year );
		} catch ( Exception $e ) {
			// Non-fatal.
		}
		$areas = array();
		if ( method_exists( $this->plugin, 'transportation' ) ) {
			$areas = $this->plugin->transportation()->get_transport_area_options();
		}
		wp_send_json_success( array(
			'departure_buses' => $core_options['departure_buses'] ?? array(),
			'arrival_buses'   => $core_options['arrival_buses'] ?? array(),
			'routes'          => $core_options['routes'] ?? array(),
			'areas'           => $areas,
		) );
	}

	// ─── Helpers ─────────────────────────────────────────────────────────────

	/** Print a styled admin notice. */
	private function notice( $message, $type = 'info' ) {
		$type = in_array( $type, array( 'success', 'error', 'warning', 'info' ), true ) ? $type : 'info';
		echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . wp_kses_post( $message ) . '</p></div>';
	}

	/** Get the current page's flash message from transient. */
	private function get_flash() {
		$user_id = get_current_user_id();
		$flash   = get_transient( 'olama_msg_flash_' . $user_id );
		if ( $flash ) {
			delete_transient( 'olama_msg_flash_' . $user_id );
		}
		return $flash;
	}

	/** Set a flash message to display after redirect. */
	private function set_flash( $message, $type = 'success' ) {
		$user_id = get_current_user_id();
		set_transient( 'olama_msg_flash_' . $user_id, array( 'message' => $message, 'type' => $type ), 60 );
	}

	/** Print flash message if any. */
	private function print_flash() {
		$flash = $this->get_flash();
		if ( $flash ) {
			$this->notice( $flash['message'], $flash['type'] );
		}
	}

	/**
	 * Refresh family details through the authoritative Olama Bridge importer,
	 * then continue reading the resulting Olama Core records.
	 */
	public function handle_sync_phone_book() {
        $this->require_workspace('phone_book');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), '', array( 'response' => 405 ) );
		}
		if ( ! current_user_can( 'olama_access_messages' ) || ! current_user_can( 'olama_access_oracle_sync' ) ) {
			wp_die( esc_html__( 'You are not allowed to synchronize family contacts.', 'olama-messages' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'olama_msg_sync_phone_book' );

		$study_year = sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) );
		$redirect = add_query_arg(
			array(
				'page'       => 'olama-messages-phone-book',
				'study_year' => $study_year,
			),
			admin_url( 'admin.php' )
		);

		if ( ! function_exists( 'olama_core' ) || ! method_exists( olama_core(), 'sync' ) || ! olama_core()->sync()->available( 'family_contacts' ) ) {
			$this->set_flash( __( 'Olama Bridge is unavailable. Activate or update Olama Oracle Sync before synchronizing family details.', 'olama-messages' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}

		try {
			$result = olama_core()->sync()->family_contacts();
			if ( is_wp_error( $result ) || ! is_array( $result ) || empty( $result['success'] ) ) {
				$message = is_wp_error( $result ) ? $result->get_error_message() : ( is_array( $result ) ? ( $result['message'] ?? '' ) : '' );
				$this->set_flash( sanitize_text_field( $message ?: __( 'Family contacts sync failed.', 'olama-messages' ) ), 'error' );
			} else {
				$audit = is_array( $result['audit'] ?? null ) ? $result['audit'] : array();
				$this->set_flash(
					sprintf(
						/* translators: 1: records received, 2: created, 3: updated, 4: failed */
						__( 'Latest family details synchronized from Olama Bridge to Olama Core. Received: %1$d; created: %2$d; updated: %3$d; failed: %4$d. Refresh draft campaign previews before preparing.', 'olama-messages' ),
						absint( $audit['records_seen'] ?? 0 ),
						absint( $audit['records_created'] ?? 0 ),
						absint( $audit['records_updated'] ?? 0 ),
						absint( $audit['records_failed'] ?? 0 )
					),
					empty( $audit['records_failed'] ) ? 'success' : 'warning'
				);
			}
		} catch ( Throwable $e ) {
			$this->set_flash( __( 'Family contacts sync failed: ', 'olama-messages' ) . sanitize_text_field( $e->getMessage() ), 'error' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Download a Google Contacts CSV for one study year, optionally merged
	 * with a second year without duplicate family rows.
	 */
	public function handle_export_phone_book() {
        $this->require_workspace('phone_book');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), '', array( 'response' => 405 ) );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'You are not allowed to export the phone book.', 'olama-messages' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'olama_msg_export_phone_book' );

		$study_year = sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) );
		$merge      = ! empty( $_POST['merge_years'] );
		$merge_year = $merge ? sanitize_text_field( wp_unslash( $_POST['merge_year'] ?? '' ) ) : '';
		$years      = array_map( 'strval', $this->plugin->provider()->get_phone_book_study_years() );
		$redirect   = add_query_arg(
			array(
				'page'       => 'olama-messages-phone-book',
				'study_year' => $study_year,
			),
			admin_url( 'admin.php' )
		);

		if ( ! in_array( $study_year, $years, true ) ) {
			$this->set_flash( __( 'Choose a valid study year before exporting.', 'olama-messages' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}
		if ( $merge && ( ! in_array( $merge_year, $years, true ) || $merge_year === $study_year ) ) {
			$this->set_flash( __( 'Choose a different valid study year to merge.', 'olama-messages' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}

		try {
			$contacts = $this->plugin->phone_book_exporter()->build_contacts( $study_year, $merge_year );
			$csv      = $this->plugin->phone_book_exporter()->to_csv( $contacts );
		} catch ( Throwable $e ) {
			$this->set_flash(
				__( 'Google Contacts export failed: ', 'olama-messages' ) . sanitize_text_field( $e->getMessage() ),
				'error'
			);
			wp_safe_redirect( $redirect );
			exit;
		}

		$filename = 'olama-google-contacts-' . preg_replace( '/[^A-Za-z0-9-]+/', '-', $study_year );
		if ( $merge ) {
			$filename .= '-merged-' . preg_replace( '/[^A-Za-z0-9-]+/', '-', $merge_year );
		}
		$filename .= '.csv';

		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $csv ) );
		echo $csv; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Deliberate CSV download.
		exit;
	}

	/** Download the current-year Active School contacts or student CSV. */
	public function handle_export_active_school() {
        $this->require_workspace('phone_book');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), '', array( 'response' => 405 ) );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'You are not allowed to export the phone book.', 'olama-messages' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'olama_msg_export_active_school' );
		$study_year = sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) );
		$format     = sanitize_key( wp_unslash( $_POST['format'] ?? 'google' ) );
		$years      = array_map( 'strval', $this->plugin->provider()->get_phone_book_study_years() );
		$redirect   = add_query_arg( array( 'page' => 'olama-messages-phone-book', 'study_year' => $study_year ), admin_url( 'admin.php' ) );
		if ( ! in_array( $study_year, $years, true ) ) {
			$this->set_flash( __( 'Choose a valid current study year before exporting.', 'olama-messages' ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}
		try {
			if ( 'school_grade_section' === $format ) {
				$data      = $this->plugin->phone_book_exporter()->to_active_school_csv( $this->plugin->phone_book_exporter()->build_active_school_grade_sections( $study_year ) );
				$filename  = 'phone-book-school-grade-section-' . preg_replace( '/[^A-Za-z0-9-]+/', '-', $study_year ) . '.csv';
				$mime_type = 'text/csv; charset=UTF-8';
			} else {
				$data      = $this->plugin->phone_book_exporter()->to_csv( $this->plugin->phone_book_exporter()->build_active_school_contacts( $study_year ) );
				$filename  = 'phone-book-active-school-' . preg_replace( '/[^A-Za-z0-9-]+/', '-', $study_year ) . '.csv';
				$mime_type = 'text/csv; charset=UTF-8';
			}
		} catch ( Throwable $e ) {
			$this->set_flash( __( 'Active School export failed: ', 'olama-messages' ) . sanitize_text_field( $e->getMessage() ), 'error' );
			wp_safe_redirect( $redirect );
			exit;
		}
		while ( ob_get_level() ) {
			ob_end_clean();
		}
		nocache_headers();
		header( 'Content-Type: ' . $mime_type );
		header( 'Content-Disposition: attachment; filename="' . $filename . '"' );
		header( 'Content-Length: ' . strlen( $data ) );
		echo $data; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Deliberate file download.
		exit;
	}

	/** Badge HTML. */
	private function status_badge( $status ) {
		$labels = array(
			'active'                 => array( __( 'Active', 'olama-messages' ),            'olama-msg-badge--active' ),
			'revoked'                => array( __( 'Revoked', 'olama-messages' ),           'olama-msg-badge--revoked' ),
			'expired'                => array( __( 'Expired', 'olama-messages' ),           'olama-msg-badge--expired' ),
			'maxed'                  => array( __( 'Max Views', 'olama-messages' ),         'olama-msg-badge--maxed' ),
			'draft'                  => array( __( 'Draft', 'olama-messages' ),             'olama-msg-badge--draft' ),
			'prepared'               => array( __( 'Prepared', 'olama-messages' ),          'olama-msg-badge--prepared' ),
			'sending'                => array( __( 'Sending', 'olama-messages' ),           'olama-msg-badge--sending' ),
			'paused'                 => array( __( 'Paused', 'olama-messages' ),            'olama-msg-badge--paused' ),
			'completed'              => array( __( 'KDE submission complete', 'olama-messages' ),         'olama-msg-badge--completed' ),
			'completed_with_errors'  => array( __( 'Completed (Errors)', 'olama-messages' ),'olama-msg-badge--completed-errors' ),
			'cancelled'              => array( __( 'Cancelled', 'olama-messages' ),         'olama-msg-badge--revoked' ),
			// Queue-level statuses
			'reserved'               => array( __( 'Reserved', 'olama-messages' ),          'olama-msg-badge--sending' ),
			'unknown'                => array( __( 'Outcome unknown — review needed', 'olama-messages' ), 'olama-msg-badge--failed' ),
			'sent'                   => array( __( 'Submitted via KDE', 'olama-messages' ),              'olama-msg-badge--completed' ),
			'failed'                 => array( __( 'Failed', 'olama-messages' ),            'olama-msg-badge--revoked' ),
			'retry_wait'             => array( __( 'Retry Wait', 'olama-messages' ),        'olama-msg-badge--paused' ),
		);
		$item = $labels[ $status ] ?? array( esc_html( $status ), '' );
		return '<span class="olama-msg-badge ' . esc_attr( $item[1] ) . '">' . esc_html( Olama_Messages_Workspace::label($item[0]) ) . '</span>';
	}

	/** Validate per-recipient draft exclusions and custom SMS text. */
	private function sanitize_recipient_overrides( $json ) {
		$decoded = json_decode( (string) $json, true );
		if ( ! is_array( $decoded ) ) {
			return array();
		}
		$clean = array();
		foreach ( array_slice( $decoded, 0, 5000, true ) as $key => $override ) {
			if ( ! preg_match( '/^[A-Za-z0-9_-]+:(father|mother|sponsor)$/', (string) $key ) || ! is_array( $override ) ) {
				continue;
			}
			$clean[ $key ] = array(
				'excluded' => ! empty( $override['excluded'] ),
				'message'  => isset( $override['message'] ) ? mb_substr( sanitize_textarea_field( $override['message'] ), 0, 1600 ) : '',
			);
		}
		return $clean;
	}

    private function explorer_args( array $input ) {
        return array('search'=>sanitize_text_field(wp_unslash($input['recipient_search'] ?? '')), 'status'=>sanitize_key($input['recipient_status'] ?? ''), 'orderby'=>sanitize_key($input['recipient_sort'] ?? 'id'), 'order'=>sanitize_key($input['recipient_order'] ?? 'ASC'), 'page'=>max(1,absint($input['paged'] ?? 1)));
    }

    /** Read-only, nonce-protected export; stream bounded batches, mask phones. */
    public function handle_export_delivery() {
        $this->require_workspace('delivery');
        if (!current_user_can('olama_access_messages')) { wp_die(esc_html__('Unauthorized','olama-messages'),'',array('response'=>403)); }
        $id = absint($_GET['campaign_id'] ?? 0);
        check_admin_referer('olama_msg_export_delivery_'.$id);
        if (!$this->plugin->campaigns()->get_campaign($id)) { wp_die(esc_html__('Campaign not found.','olama-messages'),'',array('response'=>404)); }
        nocache_headers(); header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="olama-campaign-'. $id . '-submissions.csv"');
        $stream = fopen('php://output','w'); fwrite($stream,"\xEF\xBB\xBF");
        fputcsv($stream,array('ID','Recipient','Phone (masked)','Submission status (not delivery)','Attempts','Last error','Submitted at (UTC)','Updated at (UTC)'),',','"','');
        $args = $this->explorer_args($_GET); $args['limit']=500; $args['page']=1;
        do {
            $batch = $this->plugin->operations()->campaign_recipients($id,$args);
            foreach ($batch['items'] as $row) {
                $cells = Olama_Messages_Operations_Service::delivery_csv_row($row);
                fputcsv($stream,$cells,',','"','');
            }
            $args['page']++;
        } while (count($batch['items'])===500 && !connection_aborted());
        fclose($stream); exit;
    }

    public function ajax_recipient_detail() {
        check_ajax_referer('olama_msg_ajax','nonce');
        if (!current_user_can('olama_access_messages')) { wp_send_json_error(array('message'=>__('Unauthorized','olama-messages')),403); }
        global $wpdb;
        $id=absint($_POST['queue_id'] ?? 0); $campaign_id=absint($_POST['campaign_id'] ?? 0);
        $row=$wpdb->get_row($wpdb->prepare("SELECT q.id,q.status,q.phone_e164,q.attempt_count,q.last_error_message,q.created_at,q.sent_at,q.updated_at,r.recipient_name FROM {$wpdb->prefix}olama_msg_queue q LEFT JOIN {$wpdb->prefix}olama_msg_campaign_recipients r ON r.id=q.campaign_recipient_id WHERE q.id=%d AND q.campaign_id=%d",$id,$campaign_id),ARRAY_A);
        if (!$row) { wp_send_json_error(array('message'=>__('Recipient not found.','olama-messages')),404); }
        $row['phone_e164']=$row['phone_e164'] ? substr($row['phone_e164'],0,5).'•••'.substr($row['phone_e164'],-3) : '—';
        $attempts=(array)$wpdb->get_results($wpdb->prepare("SELECT attempt_id,status,created_at,updated_at FROM {$wpdb->prefix}olama_msg_dispatch_attempts WHERE queue_id=%d ORDER BY created_at DESC LIMIT 20",$id),ARRAY_A);
        wp_send_json_success(array('recipient'=>$row,'attempts'=>$attempts));
    }

	/** Return fresh campaign/queue state for the live progress page. */
	public function ajax_campaign_progress() {
        $this->require_workspace('campaign_progress');
		check_ajax_referer( 'olama_msg_ajax', 'nonce' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ), 403 );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$paged       = isset( $_POST['paged'] ) ? max( 1, absint( $_POST['paged'] ) ) : 1;
		$campaign    = $this->plugin->campaigns()->get_campaign( $campaign_id );
		if ( ! $campaign ) {
			wp_send_json_error( array( 'message' => __( 'Campaign not found.', 'olama-messages' ) ), 404 );
		}

		global $wpdb;
		$table_queue      = $wpdb->prefix . 'olama_msg_queue';
		$table_recipients = $wpdb->prefix . 'olama_msg_campaign_recipients';
		$counts           = $wpdb->get_results( $wpdb->prepare(
			"SELECT status, COUNT(*) AS cnt FROM {$table_queue} WHERE campaign_id = %d GROUP BY status",
			$campaign_id
		), ARRAY_A );
		$counter = array_fill_keys( array( 'prepared', 'reserved', 'sent', 'failed', 'retry_wait', 'cancelled', 'unknown' ), 0 );
		$total   = 0;
		foreach ( $counts as $count ) {
			$counter[ $count['status'] ] = (int) $count['cnt'];
			$total += (int) $count['cnt'];
		}

        $explorer = $this->plugin->operations()->campaign_recipients($campaign_id,$this->explorer_args($_POST));
        $rows = $explorer['items'];

		$row_data = array();
		foreach ( $rows as $row ) {
			$row_data[] = array(
				'id'         => (int) $row['id'],
				'status_html'=> $this->status_badge( $row['status'] ),
				'attempts'   => (int) $row['attempt_count'],
				'last_error' => $row['last_error_message'] ?: '—',
				'sent_at'    => $row['sent_at'] ?: '—',
				'updated_at' => $row['updated_at'] ?: '—',
			);
		}

		$pending = $counter['prepared'] + $counter['reserved'] + $counter['retry_wait'];
		$dispatch_diagnostic = array( 'level' => '', 'message' => '' );
		if ( 'sending' === $campaign['status'] && $pending > 0 ) {
			$agent = $this->plugin->agents()->get_ready_dispatcher_agent();
			if ( ! $agent ) {
				// Keep stalled workers visible so their last error/poll can explain
				// why an otherwise online agent cannot continue sending.
				$agent = $this->plugin->agents()->get_online_dispatcher_agent();
			}
			if ( ! $agent ) {
				$dispatch_diagnostic = array(
					'level'   => 'error',
					'message' => __( 'Sending is waiting: no ready dispatcher is online to claim the remaining messages.', 'olama-messages' ),
				);
			} else {
				$heartbeat = (array) ( $agent['heartbeat'] ?? array() );
				$last_error = sanitize_text_field( (string) ( $heartbeat['dispatcher_last_error'] ?? '' ) );
				$last_poll  = sanitize_text_field( (string) ( $heartbeat['dispatcher_last_poll_at'] ?? '' ) );
				$poll_time  = $last_poll ? strtotime( $last_poll . ' UTC' ) : false;
				if ( 2 !== (int) ( $heartbeat['dispatch_protocol_version'] ?? 0 ) ) {
					$dispatch_diagnostic = array( 'level' => 'error', 'message' => __( 'Update and restart the Windows sending agent to use safe SMS recovery.', 'olama-messages' ) );
				} elseif ( '' !== $last_error || 'Error' === ( $heartbeat['dispatcher_state'] ?? '' ) ) {
					$dispatch_diagnostic = array(
						'level'   => 'error',
						'message' => sprintf( __( 'Sending is waiting: the desktop dispatcher reported an error: %s', 'olama-messages' ), $last_error ?: __( 'Restart or resume the desktop sending agent.', 'olama-messages' ) ),
					);
				} elseif ( ! $poll_time || $poll_time < ( time() - 90 ) ) {
					$dispatch_diagnostic = array(
						'level'   => 'warning',
						'message' => sprintf(
							__( 'Sending is waiting: %1$s is online, but its dispatcher has not requested another message since %2$s. Restart or resume the desktop sending agent.', 'olama-messages' ),
							$agent['agent_name'],
							$last_poll ?: __( 'it started', 'olama-messages' )
						),
					);
				}
			}
		}
		if ( ! empty( $counter['unknown'] ) ) {
			$dispatch_diagnostic = array( 'level' => 'warning', 'message' => sprintf( __( '%d SMS outcomes need review. Refresh this page, check the phone history, and resolve them before retrying.', 'olama-messages' ), $counter['unknown'] ) );
		}
		wp_send_json_success( array(
			'campaign_status'      => $campaign['status'],
			'campaign_status_html' => $this->status_badge( $campaign['status'] ),
			'terminal'             => in_array( $campaign['status'], array( 'completed', 'completed_with_errors', 'cancelled' ), true ),
			'counts'               => array_merge( array( 'total' => $total ), $counter ),
			'percent'              => array(
				'sent'     => $total ? round( ( $counter['sent'] / $total ) * 100 ) : 0,
				'reserved' => $total ? round( ( $counter['reserved'] / $total ) * 100 ) : 0,
				'failed'   => $total ? round( ( $counter['failed'] / $total ) * 100 ) : 0,
			),
			'eta_seconds' => $this->plugin->dispatcher()->estimate_remaining_seconds( $campaign_id, $pending ),
			'dispatch_diagnostic' => $dispatch_diagnostic,
			'rows'        => $row_data,
		) );
	}

	// ─── Page: Dashboard ─────────────────────────────────────────────────────

	public function page_dashboard() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		global $wpdb;
		$provider     = $this->plugin->provider();
		$tokens_svc   = $this->plugin->tokens();
		$core_ok      = $provider->is_core_available();
		$fin_ok       = $provider->is_financial_provider_ready();
		$total_tokens = $tokens_svc->count_tokens();
		$total_views  = $tokens_svc->count_views();

		// Phase 2 dashboard metrics
		$total_campaigns = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms'" );
		$draft_campaigns = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms' AND status = %s", 'draft' ) );
		$prep_campaigns  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms' AND status = %s", 'prepared' ) );
		$total_templates = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_templates" );
		$queue_prepared  = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_queue WHERE status = %s", 'prepared' ) );

		// Phase 3 dashboard metrics
		$agent_stats = $this->plugin->agents()->count_agents_by_status();

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'Olama Messages — Dashboard', 'olama-messages' ); ?>
			</h1>

			<div class="olama-msg-cards">

				<!-- Core Status -->
				<div class="olama-msg-card">
					<div class="olama-msg-card__header"><?php esc_html_e( 'Olama Core & APIs', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Core detected', 'olama-messages' ); ?></span>
							<?php echo $core_ok
								? '<span class="olama-msg-pill olama-msg-pill--ok">✓ ' . esc_html__( 'Yes', 'olama-messages' ) . '</span>'
								: '<span class="olama-msg-pill olama-msg-pill--err">✗ ' . esc_html__( 'No', 'olama-messages' ) . '</span>'; ?>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Data provider ready', 'olama-messages' ); ?></span>
							<?php echo $core_ok
								? '<span class="olama-msg-pill olama-msg-pill--ok">✓ ' . esc_html__( 'Yes', 'olama-messages' ) . '</span>'
								: '<span class="olama-msg-pill olama-msg-pill--err">✗ ' . esc_html__( 'No', 'olama-messages' ) . '</span>'; ?>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Financial provider ready', 'olama-messages' ); ?></span>
							<?php echo $fin_ok
								? '<span class="olama-msg-pill olama-msg-pill--ok">✓ ' . esc_html__( 'Connected', 'olama-messages' ) . '</span>'
								: '<span class="olama-msg-pill olama-msg-pill--warn">⚠ ' . esc_html__( 'Not available', 'olama-messages' ) . '</span>'; ?>
						</div>
						<?php if ( ! $core_ok ) : ?>
							<p class="olama-msg-warning-text">
								<?php esc_html_e( 'Olama Core plugin is not active. Activate it to enable recipient data.', 'olama-messages' ); ?>
							</p>
						<?php elseif ( ! $fin_ok ) : ?>
							<p class="olama-msg-warning-text olama-msg-warning-text--financial">
								<?php echo esc_html( $provider::FINANCIAL_WARNING ); ?>
							</p>
						<?php endif; ?>
					</div>
				</div>

				<!-- Campaigns Stats (Phase 2) -->
				<div class="olama-msg-card">
					<div class="olama-msg-card__header"><?php esc_html_e( 'Campaign & Queue Overview', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $total_campaigns ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Total Campaigns', 'olama-messages' ); ?></span>
						</div>
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $queue_prepared ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Prepared Messages in Queue', 'olama-messages' ); ?></span>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Draft Campaigns', 'olama-messages' ); ?></span>
							<span><strong><?php echo esc_html( $draft_campaigns ); ?></strong></span>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Prepared Campaigns', 'olama-messages' ); ?></span>
							<span><strong><?php echo esc_html( $prep_campaigns ); ?></strong></span>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Active Templates', 'olama-messages' ); ?></span>
							<span><strong><?php echo esc_html( $total_templates ); ?></strong></span>
						</div>
					</div>
				</div>

				<!-- Token Stats (Phase 1) -->
				<div class="olama-msg-card">
					<div class="olama-msg-card__header"><?php esc_html_e( 'Parent Access Stats', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $total_tokens ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Tokens Generated', 'olama-messages' ); ?></span>
						</div>
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $total_views ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Total Report Views', 'olama-messages' ); ?></span>
						</div>
					</div>
				</div>

				<!-- Sending Agents Stats (Phase 3) -->
				<div class="olama-msg-card">
					<div class="olama-msg-card__header"><?php esc_html_e( 'Sending Agents', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $agent_stats['total'] ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Registered Agents', 'olama-messages' ); ?></span>
						</div>
						<div class="olama-msg-stat">
							<span class="olama-msg-stat__num"><?php echo esc_html( number_format( $agent_stats['online'] ) ); ?></span>
							<span class="olama-msg-stat__label"><?php esc_html_e( 'Online Agents', 'olama-messages' ); ?></span>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'KDE Ready Agents', 'olama-messages' ); ?></span>
							<span><strong><?php echo esc_html( $agent_stats['kde_ready'] ); ?></strong></span>
						</div>
						<div class="olama-msg-status-row">
							<span><?php esc_html_e( 'Last Agent Seen', 'olama-messages' ); ?></span>
							<span style="font-size: 0.9em;"><strong><?php echo esc_html( $agent_stats['last_seen'] ); ?></strong></span>
						</div>
					</div>
				</div>

			</div><!-- /.olama-msg-cards -->
		</div>
		<?php
	}

	// ─── Page: Campaigns (Phase 2) ───────────────────────────────────────────

	public function page_campaigns() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_svc = $this->plugin->campaigns();
		$paged        = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per_page     = 20;
		$offset       = ( $paged - 1 ) * $per_page;

		// Simple filter from query.
		$status_filter = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';

		$campaigns = $campaign_svc->list_campaigns( array(
			'status' => $status_filter,
			'limit'  => $per_page,
			'offset' => $offset,
		) );

		global $wpdb;
		if ( 'completed' === $status_filter ) {
			$total_campaigns = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms' AND status IN ('completed', 'completed_with_errors')" );
		} elseif ( $status_filter ) {
			$total_campaigns = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms' AND status = %s", $status_filter ) );
		} else {
			$total_campaigns = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms'" );
		}
		$total_pages     = (int) ceil( $total_campaigns / $per_page );

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'SMS Campaigns', 'olama-messages' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-new-campaign' ) ); ?>" class="page-title-action">
					<?php esc_html_e( 'New Campaign', 'olama-messages' ); ?>
				</a>
			</h1>

			<!-- Filters -->
			<ul class="subsubsub">
				<li class="all"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns' ) ); ?>" class="<?php echo empty( $status_filter ) ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'olama-messages' ); ?></a> |</li>
				<li class="draft"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=draft' ) ); ?>" class="<?php echo $status_filter === 'draft' ? 'current' : ''; ?>"><?php esc_html_e( 'Drafts', 'olama-messages' ); ?></a> |</li>
				<li class="prepared"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=prepared' ) ); ?>" class="<?php echo $status_filter === 'prepared' ? 'current' : ''; ?>"><?php esc_html_e( 'Prepared', 'olama-messages' ); ?></a> |</li>
				<li class="sending"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=sending' ) ); ?>" class="<?php echo $status_filter === 'sending' ? 'current' : ''; ?>"><?php esc_html_e( 'Sending', 'olama-messages' ); ?></a> |</li>
				<li class="paused"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=paused' ) ); ?>" class="<?php echo $status_filter === 'paused' ? 'current' : ''; ?>"><?php esc_html_e( 'Paused', 'olama-messages' ); ?></a> |</li>
				<li class="completed"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=completed' ) ); ?>" class="<?php echo $status_filter === 'completed' ? 'current' : ''; ?>"><?php esc_html_e( 'Completed', 'olama-messages' ); ?></a> |</li>
				<li class="cancelled"><a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns&status=cancelled' ) ); ?>" class="<?php echo $status_filter === 'cancelled' ? 'current' : ''; ?>"><?php esc_html_e( 'Cancelled', 'olama-messages' ); ?></a></li>
			</ul>

			<?php if ( ! $campaigns ) : ?>
				<div class="olama-msg-empty" style="clear:both;">
					<?php esc_html_e( 'No campaigns found. Click "New Campaign" to draft your first notification campaign.', 'olama-messages' ); ?>
				</div>
			<?php else : ?>

			<div class="olama-msg-table-wrap" style="clear:both;">
				<table class="olama-msg-table widefat">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Campaign Title', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Study Year', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Recipient Policy', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Status', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Metrics', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Created', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Prepared At', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'olama-messages' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $campaigns as $c ) :
							$prepare_url  = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_prepare_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_prepare_' . $c['id']
							);
							$reset_url    = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_reset_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_reset_' . $c['id']
							);
							$cancel_url   = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_cancel_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_cancel_' . $c['id']
							);
							$delete_url   = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_delete_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_delete_' . $c['id']
							);
							$start_url    = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_start_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_start_' . $c['id']
							);
							$pause_url    = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_pause_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_pause_' . $c['id']
							);
							$resume_url   = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_resume_campaign&campaign_id=' . $c['id'] ),
								'olama_msg_resume_' . $c['id']
							);
							$progress_url = admin_url( 'admin.php?page=olama-messages-campaign-progress&campaign_id=' . $c['id'] );
						?>
						<tr>
							<td>
								<strong>
									<?php if ( $c['status'] === 'draft' ) : ?>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-new-campaign&action=edit&campaign_id=' . $c['id'] ) ); ?>">
											<?php echo esc_html( $c['title'] ); ?>
										</a>
									<?php elseif ( in_array( $c['status'], array( 'sending', 'paused', 'completed', 'completed_with_errors' ), true ) ) : ?>
										<a href="<?php echo esc_url( $progress_url ); ?>">
											<?php echo esc_html( $c['title'] ); ?>
										</a>
									<?php else : ?>
										<?php echo esc_html( $c['title'] ); ?>
									<?php endif; ?>
								</strong>
								<?php if ( isset( $c['filters']['type'] ) && $c['filters']['type'] === 'direct' ) : ?>
									<span class="olama-msg-pill" style="background:#e0f2fe;color:#0369a1;border:1px solid #bae6fd;margin-left:8px;font-weight:600;font-size:10px;text-transform:uppercase;padding:2px 6px;border-radius:4px;vertical-align:middle;display:inline-block;line-height:1.2;">Direct</span>
								<?php endif; ?>
							</td>
							<td>
								<code><?php echo esc_html( $c['study_year'] ); ?></code>
								<?php if ( ! empty( $c['core_snapshot_at'] ) ) : ?>
									<small class="olama-msg-muted" style="display:block;margin-top:4px;">
										<?php
										printf(
											esc_html__( 'Core snapshot: %s', 'olama-messages' ),
											esc_html( $c['core_snapshot_at'] )
										);
										?>
									</small>
								<?php endif; ?>
							</td>
							<td>
								<?php
								$policies = array(
									'father_first' => __( 'Father First, Mother Fallback', 'olama-messages' ),
									'mother_first' => __( 'Mother First, Father Fallback', 'olama-messages' ),
									'father_only'  => __( 'Father Only', 'olama-messages' ),
									'mother_only'  => __( 'Mother Only', 'olama-messages' ),
									'both_parents' => __( 'Both Parents (Separate SMS)', 'olama-messages' ),
								);
								echo esc_html( $policies[ $c['recipient_policy'] ] ?? $c['recipient_policy'] );
								?>
							</td>
							<td><?php echo $this->status_badge( $c['status'] ); ?></td>
							<td>
								<?php if ( $c['status'] !== 'draft' ) : ?>
									<span class="olama-msg-pill olama-msg-pill--ok" title="<?php esc_attr_e( 'Targets included & written to queue', 'olama-messages' ); ?>">
										<?php echo esc_html( $c['total_included'] ); ?> <?php esc_html_e( 'Included', 'olama-messages' ); ?>
									</span>
									<span class="olama-msg-pill olama-msg-pill--err" title="<?php esc_attr_e( 'Targets excluded by filters', 'olama-messages' ); ?>">
										<?php echo esc_html( $c['total_excluded'] ); ?> <?php esc_html_e( 'Excluded', 'olama-messages' ); ?>
									</span>
								<?php else : ?>
									<span class="olama-msg-muted"><?php esc_html_e( 'Unprepared', 'olama-messages' ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo esc_html( $c['created_at'] ); ?></td>
							<td><?php echo esc_html( $c['prepared_at'] ?: '—' ); ?></td>
							<td class="olama-msg-actions">
								<?php if ( $c['status'] === 'draft' ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-new-campaign&action=edit&campaign_id=' . $c['id'] ) ); ?>" class="button button-small">
										<?php esc_html_e( 'Edit', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $prepare_url ); ?>" class="button button-small button-primary" onclick="return confirm('<?php esc_attr_e( 'Prepare this campaign? This will snapshot targets and lock settings.', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Prepare Queue', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this draft campaign permanently?', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
									</a>
								<?php elseif ( $c['status'] === 'prepared' ) : ?>
									<?php if ( intval( $c['total_included'] ) > 0 ) : ?>
										<button type="button" class="button button-small button-primary olama-msg-start-btn"
											data-campaign-id="<?php echo esc_attr( $c['id'] ); ?>"
											data-title="<?php echo esc_attr( $c['title'] ); ?>"
											data-recipients="<?php echo esc_attr( $c['total_included'] ); ?>"
											data-start-url="<?php echo esc_attr( $start_url ); ?>">
											▶ <?php esc_html_e( 'Start Sending', 'olama-messages' ); ?>
										</button>
									<?php else : ?>
										<span class="olama-msg-safety-warning" style="color: #d63638; font-weight: bold; display: inline-block; padding: 4px 8px; background: #fcf1f1; border: 1px solid #f8cbcb; border-radius: 4px; margin-bottom: 5px;">
											<?php esc_html_e( 'No eligible messages are available to send.', 'olama-messages' ); ?>
										</span>
									<?php endif; ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-queue&campaign_id=' . $c['id'] ) ); ?>" class="button button-small">
										<?php esc_html_e( 'View Queue', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $reset_url ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Reset this campaign back to draft? This will clear all prepared queue records.', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Reset to Draft', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $cancel_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Cancel this prepared campaign? This is audit-permanent.', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Cancel', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this campaign permanently?', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
									</a>
								<?php elseif ( $c['status'] === 'sending' ) : ?>
									<a href="<?php echo esc_url( $progress_url ); ?>" class="button button-small button-primary">
										<?php esc_html_e( 'View Progress', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $pause_url ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Pause sending? The agent will stop picking up new jobs.', 'olama-messages' ); ?>');">
										⏸ <?php esc_html_e( 'Pause', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this campaign permanently?', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
									</a>
								<?php elseif ( $c['status'] === 'paused' ) : ?>
									<a href="<?php echo esc_url( $progress_url ); ?>" class="button button-small button-primary">
										<?php esc_html_e( 'View Progress', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $resume_url ); ?>" class="button button-small" onclick="return confirm('<?php esc_attr_e( 'Resume sending this campaign?', 'olama-messages' ); ?>');">
										▶ <?php esc_html_e( 'Resume Sending', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $cancel_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Cancel this paused campaign? All pending queue records will be cancelled.', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Cancel Campaign', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this campaign permanently?', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
									</a>
								<?php elseif ( in_array( $c['status'], array( 'completed', 'completed_with_errors' ), true ) ) : ?>
									<a href="<?php echo esc_url( $progress_url ); ?>" class="button button-small button-primary">
										<?php esc_html_e( 'View Results', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-queue&campaign_id=' . $c['id'] ) ); ?>" class="button button-small">
										<?php esc_html_e( 'View Queue', 'olama-messages' ); ?>
									</a>
								<?php elseif ( $c['status'] === 'cancelled' ) : ?>
									<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-queue&campaign_id=' . $c['id'] ) ); ?>" class="button button-small">
										<?php esc_html_e( 'View Queue', 'olama-messages' ); ?>
									</a>
									<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this campaign permanently?', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
									</a>
								<?php else : ?>
									<?php if ( ! in_array( $c['status'], array( 'completed', 'completed_with_errors' ), true ) ) : ?>
										<a href="<?php echo esc_url( $delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Delete this campaign permanently?', 'olama-messages' ); ?>');">
											<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
										</a>
									<?php endif; ?>
								<?php endif; ?>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $total_pages > 1 ) :
				$base_url = admin_url( 'admin.php?page=olama-messages-campaigns&status=' . rawurlencode( $status_filter ) );
			?>
			<div class="olama-msg-pagination">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<?php if ( $p === $paged ) : ?>
						<span class="olama-msg-page-current"><?php echo esc_html( $p ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( $base_url . '&paged=' . $p ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endif; ?>
				<?php endfor; ?>
			</div>
			<?php endif; ?>

			<?php endif; ?>

			<!-- Confirm Campaign Sending Modal -->
			<div id="olama-msg-confirm-send-modal" class="olama-msg-modal" style="display:none;">
				<div class="olama-msg-modal__backdrop" id="olama-msg-confirm-backdrop"></div>
				<div class="olama-msg-modal__box olama-msg-confirm-box">
					<button type="button" class="olama-msg-modal__close" id="olama-msg-confirm-close" aria-label="<?php esc_attr_e( 'Close', 'olama-messages' ); ?>">×</button>
					<h2>🚀 <?php esc_html_e( 'Confirm: Start Sending Campaign', 'olama-messages' ); ?></h2>
					<div class="olama-msg-confirm-body">
						<p><?php esc_html_e( 'You are about to start sending SMS messages for:', 'olama-messages' ); ?></p>
						<div class="olama-msg-confirm-title" id="olama-msg-confirm-campaign-title"></div>
						<div class="olama-msg-confirm-stats">
							<div class="olama-msg-confirm-stat">
								<span class="olama-msg-confirm-stat__num" id="olama-msg-confirm-recipients">—</span>
								<span class="olama-msg-confirm-stat__label"><?php esc_html_e( 'Recipients', 'olama-messages' ); ?></span>
							</div>
						</div>
						<p class="olama-msg-confirm-warning">
							⚠ <?php esc_html_e( 'This action will allow the Windows sending agent to start dispatching SMS messages immediately. Ensure an agent is online and KDE Connect is ready before proceeding.', 'olama-messages' ); ?>
						</p>
					</div>
					<div class="olama-msg-confirm-actions">
						<a href="#" id="olama-msg-confirm-proceed" class="button button-primary olama-msg-confirm-proceed-btn">
							▶ <?php esc_html_e( 'Proceed — Start Sending', 'olama-messages' ); ?>
						</a>
						<button type="button" id="olama-msg-confirm-cancel" class="button">
							<?php esc_html_e( 'Cancel', 'olama-messages' ); ?>
						</button>
					</div>
				</div>
			</div>

		</div>
		<?php
	}

	// ─── Page: Campaign Progress (Phase 4 Run 4B) ────────────────────────────

	public function page_campaign_progress() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		$campaign_svc = $this->plugin->campaigns();
		$campaign     = $campaign_svc->get_campaign( $campaign_id );
		if ( ! $campaign ) {
			wp_die( esc_html__( 'Campaign not found.', 'olama-messages' ) );
		}

		global $wpdb;
		$table_queue = $wpdb->prefix . 'olama_msg_queue';

		// Aggregated queue counters for this campaign.
		$counts = $wpdb->get_results( $wpdb->prepare(
			"SELECT status, COUNT(*) AS cnt FROM {$table_queue} WHERE campaign_id = %d GROUP BY status",
			$campaign_id
		), ARRAY_A );

		$counter = array(
			'prepared'   => 0,
			'reserved'   => 0,
			'sent'       => 0,
			'failed'     => 0,
			'retry_wait' => 0,
			'unknown' => 0,
			'cancelled'  => 0,
		);
		$total_queue = 0;
		foreach ( $counts as $row ) {
			$counter[ $row['status'] ] = (int) $row['cnt'];
			$total_queue += (int) $row['cnt'];
		}

		$pending = $counter['prepared'] + $counter['reserved'] + $counter['retry_wait'];
		$done    = $counter['sent'] + $counter['failed'] + $counter['cancelled'];

		// Estimate from enforced limits and recent reservation throughput.
		$est_seconds  = $this->plugin->dispatcher()->estimate_remaining_seconds( $campaign_id, $pending );
		$est_display  = '';
		if ( $est_seconds > 0 ) {
			$est_display = sprintf(
				/* translators: 1: minutes, 2: seconds */
				__( '~%1$d min %2$d sec', 'olama-messages' ),
				(int) floor( $est_seconds / 60 ),
				$est_seconds % 60
			);
		}

		// Retrieve active agent info for this campaign if sending.
		$active_agent = null;
		if ( in_array( $campaign['status'], array( 'sending', 'paused' ), true ) ) {
			$table_agents = $wpdb->prefix . 'olama_msg_agents';
			$active_agent = $wpdb->get_row( $wpdb->prepare(
				"SELECT agent_name, last_seen_at FROM {$table_agents}
				 WHERE id = (
				   SELECT DISTINCT reserved_by_agent_id FROM {$table_queue}
				   WHERE campaign_id = %d AND reserved_by_agent_id IS NOT NULL
				   ORDER BY updated_at DESC LIMIT 1
				 )",
				$campaign_id
			), ARRAY_A );
		}

		// Paginated queue records.
		$paged    = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per_page = 12;
		$offset   = ( $paged - 1 ) * $per_page;

        $explorer_args = $this->explorer_args($_GET);
        $explorer = $this->plugin->operations()->campaign_recipients($campaign_id,$explorer_args);
        $queue_rows = $explorer['items'];
        $total_pages = $explorer['pages'];

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap" id="olama-msg-campaign-progress"
			data-campaign-id="<?php echo esc_attr( $campaign_id ); ?>"
			data-paged="<?php echo esc_attr( $paged ); ?>">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'Campaign Progress', 'olama-messages' ); ?>
				<span id="olama-msg-campaign-status"><?php echo $this->status_badge( $campaign['status'] ); ?></span>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns' ) ); ?>" class="page-title-action">
					<?php esc_html_e( '← Back to Campaigns', 'olama-messages' ); ?>
				</a>
			</h1>

			<!-- Campaign Title -->
			<h2 style="font-size:1.2rem;color:var(--omsg-text);margin-bottom:1.5rem;">
				<?php echo esc_html( $campaign['title'] ); ?>
				<span style="font-size:.85rem;color:var(--omsg-muted);margin-left:.5rem;">
					<?php echo esc_html( $campaign['study_year'] ); ?>
				</span>
			</h2>

            <div class="omw-delivery-meta"><bdi>#<?php echo (int)$campaign_id; ?></bdi><span><?php echo esc_html($campaign['target_type']); ?></span><span><?php echo esc_html(Olama_Messages_Agent_Dashboard::time_label($campaign['created_at'])); ?></span><a href="<?php echo esc_url(Olama_Messages_Workspace::url('olama-messages-recipients',array('campaign_id'=>$campaign_id,'show_excluded'=>1))); ?>"><?php echo number_format_i18n($campaign['total_excluded']); ?> <?php echo esc_html(Olama_Messages_Workspace::text('excluded recipients · review','مستلماً مستبعداً · مراجعة')); ?></a></div>
            <ol class="omw-delivery-pipeline" aria-label="<?php echo esc_attr(Olama_Messages_Workspace::text('Campaign lifecycle','مراحل الحملة')); ?>"><?php foreach(array(array(!empty($campaign['prepared_at']),'Prepared','مجهزة'),array(!empty($campaign['started_at']),'Authorized','معتمدة'),array($total_queue>0,'Queued','في قائمة الانتظار'),array($counter['sent']>0,'Submitted to KDE','مقدمة إلى KDE'),array(false,'Recipient delivery unconfirmed','تسليم المستلم غير مؤكد')) as $stage) : ?><li class="<?php echo $stage[0] ? 'is-complete' : ''; ?>"><?php echo $stage[0] ? '✓ ' : '○ '; ?><?php echo esc_html(Olama_Messages_Workspace::text($stage[1],$stage[2])); ?></li><?php endforeach; ?></ol>
            <section class="omw-delivery-note"><strong><?php echo esc_html(Olama_Messages_Workspace::text('KDE submission is separate from recipient delivery.','التقديم إلى KDE يختلف عن وصول الرسالة إلى المستلم.')); ?></strong><p><?php echo esc_html(Olama_Messages_Workspace::text('Delivery confirmation unavailable. A successful submission only means the KDE command completed.','تأكيد التسليم غير متاح. نجاح التقديم يعني اكتمال أمر KDE فقط.')); ?></p></section>
			<!-- Controls -->
			<div class="olama-msg-progress-controls" id="olama-msg-progress-controls">
				<?php if ( $campaign['status'] === 'sending' ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="olama_msg_pause_campaign"><input type="hidden" name="campaign_id" value="<?php echo absint( $campaign_id ); ?>"><?php wp_nonce_field( 'olama_msg_pause_' . $campaign_id ); ?><button class="button button-secondary">⏸ <?php esc_html_e( 'Pause Sending', 'olama-messages' ); ?></button></form>
				<?php elseif ( $campaign['status'] === 'paused' ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="olama_msg_resume_campaign"><input type="hidden" name="campaign_id" value="<?php echo absint( $campaign_id ); ?>"><?php wp_nonce_field( 'olama_msg_resume_' . $campaign_id ); ?><button class="button button-primary">▶ <?php esc_html_e( 'Resume Sending', 'olama-messages' ); ?></button></form>
					<form method="post" onsubmit="return window.confirm('<?php echo esc_js(Olama_Messages_Workspace::text('Cancel this campaign and its remaining queue?','إلغاء الحملة وما تبقى في قائمة الإرسال؟')); ?>');" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="olama_msg_cancel_campaign"><input type="hidden" name="campaign_id" value="<?php echo absint( $campaign_id ); ?>"><?php wp_nonce_field( 'olama_msg_cancel_' . $campaign_id ); ?><button class="button button-link-delete"><?php esc_html_e( 'Cancel Campaign', 'olama-messages' ); ?></button></form>
				<?php endif; ?>
			</div>

			<?php $this->render_unknown_sms_reviews( $campaign_id ); ?>
			<!-- Progress Stats -->
			<div class="olama-msg-progress-stats">
				<div class="olama-msg-progress-stat olama-msg-progress-stat--total">
					<span class="olama-msg-progress-stat__num" data-progress-count="total"><?php echo esc_html( number_format( $total_queue ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'Total Queue', 'olama-messages' ); ?></span>
				</div>
				<div class="olama-msg-progress-stat olama-msg-progress-stat--prepared">
					<span class="olama-msg-progress-stat__num" data-progress-count="prepared"><?php echo esc_html( number_format( $counter['prepared'] ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'Prepared', 'olama-messages' ); ?></span>
				</div>
				<div class="olama-msg-progress-stat olama-msg-progress-stat--reserved">
					<span class="olama-msg-progress-stat__num" data-progress-count="reserved"><?php echo esc_html( number_format( $counter['reserved'] ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'In Progress', 'olama-messages' ); ?></span>
				</div>
				<div class="olama-msg-progress-stat olama-msg-progress-stat--sent">
					<span class="olama-msg-progress-stat__num" data-progress-count="sent"><?php echo esc_html( number_format( $counter['sent'] ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'Submitted via KDE', 'olama-messages' ); ?></span>
				</div>
				<div class="olama-msg-progress-stat olama-msg-progress-stat--failed">
					<span class="olama-msg-progress-stat__num" data-progress-count="failed"><?php echo esc_html( number_format( $counter['failed'] ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'Failed', 'olama-messages' ); ?></span>
				</div>
				<div class="olama-msg-progress-stat olama-msg-progress-stat--cancelled">
					<span class="olama-msg-progress-stat__num" data-progress-count="cancelled"><?php echo esc_html( number_format( $counter['cancelled'] ) ); ?></span>
					<span class="olama-msg-progress-stat__label"><?php esc_html_e( 'Cancelled', 'olama-messages' ); ?></span>
				</div>                <?php foreach(array('unknown'=>Olama_Messages_Workspace::text('Need review','تحتاج مراجعة')) as $key=>$label) : ?><div class="olama-msg-progress-stat"><span class="olama-msg-progress-stat__num" data-progress-count="<?php echo esc_attr($key); ?>"><?php echo number_format_i18n($counter[$key]); ?></span><span class="olama-msg-progress-stat__label"><?php echo esc_html($label); ?></span></div><?php endforeach; ?>
                <div class="olama-msg-progress-stat"><span class="olama-msg-progress-stat__num"><?php echo number_format_i18n($campaign['total_excluded']); ?></span><span class="olama-msg-progress-stat__label"><?php echo esc_html(Olama_Messages_Workspace::text('Excluded','مستبعدون')); ?></span></div>

			</div>

			<!-- Progress Bar -->
			<?php if ( $total_queue > 0 ) :
				$pct_sent      = round( ( $counter['sent'] / $total_queue ) * 100 );
				$pct_failed    = round( ( $counter['failed'] / $total_queue ) * 100 );
				$pct_reserved  = round( ( $counter['reserved'] / $total_queue ) * 100 );
			?>
			<div class="olama-msg-progressbar-wrap">
				<div class="olama-msg-progressbar">
					<div class="olama-msg-progressbar__sent" style="width:<?php echo esc_attr( $pct_sent ); ?>%" title="<?php printf( esc_attr__( '%d%% Submitted', 'olama-messages' ), $pct_sent ); ?>"></div>
					<div class="olama-msg-progressbar__reserved" style="width:<?php echo esc_attr( $pct_reserved ); ?>%" title="<?php printf( esc_attr__( '%d%% In Progress', 'olama-messages' ), $pct_reserved ); ?>"></div>
					<div class="olama-msg-progressbar__failed" style="width:<?php echo esc_attr( $pct_failed ); ?>%" title="<?php printf( esc_attr__( '%d%% Failed', 'olama-messages' ), $pct_failed ); ?>"></div>
				</div>
				<div class="olama-msg-progressbar-legend">
					<span class="olama-msg-progressbar__legend--sent" id="olama-msg-progress-sent-label"><?php printf( esc_html__( '%d%% Submitted', 'olama-messages' ), $pct_sent ); ?></span>
					<?php if ( $est_display ) : ?>
					<span class="olama-msg-progressbar__legend--eta" id="olama-msg-progress-eta"><?php printf( esc_html__( 'Est. remaining: %s', 'olama-messages' ), $est_display ); ?></span>
					<?php endif; ?>
				</div>
			</div>
			<?php endif; ?>

			<!-- Agent Info -->
			<?php if ( $active_agent ) : ?>
			<div class="olama-msg-agent-info">
				<span class="dashicons dashicons-desktop"></span>
				<?php printf(
					esc_html__( 'Active Agent: %s — Last seen: %s', 'olama-messages' ),
					esc_html( $active_agent['agent_name'] ),
					esc_html( $active_agent['last_seen_at'] ?? '—' )
				); ?>
			</div>
			<?php endif; ?>
			<div id="olama-msg-dispatch-diagnostic" class="notice inline" hidden aria-live="polite"></div>

            <p class="description"><?php echo esc_html(Olama_Messages_Workspace::text('Retry scheduled','إعادة محاولة مجدولة')); ?>: <strong data-progress-count="retry_wait"><?php echo number_format_i18n($counter['retry_wait']); ?></strong></p>
            <?php $t=array('Olama_Messages_Workspace','text'); ?>
            <form class="omsg-filterbar" data-workspace-filter method="get"><input type="hidden" name="page" value="olama-messages-campaign-progress"><input type="hidden" name="campaign_id" value="<?php echo (int)$campaign_id; ?>">
                <label><span class="screen-reader-text"><?php echo esc_html($t('Search recipients','البحث في المستلمين')); ?></span><input type="search" name="recipient_search" value="<?php echo esc_attr($explorer_args['search']); ?>" placeholder="<?php echo esc_attr($t('Recipient name, phone or ID','اسم المستلم أو الهاتف أو الرقم')); ?>"></label>
                <label><span class="screen-reader-text"><?php echo esc_html($t('Status','الحالة')); ?></span><select name="recipient_status"><option value=""><?php echo esc_html($t('All statuses','كل الحالات')); ?></option><?php foreach(array('prepared','reserved','sent','failed','unknown','retry_wait','cancelled') as $value) : ?><option value="<?php echo esc_attr($value); ?>" <?php selected($explorer_args['status'],$value); ?>><?php echo esc_html(Olama_Messages_Workspace::label(ucwords(str_replace('_',' ',$value)))); ?></option><?php endforeach; ?></select></label>
                <label><span class="screen-reader-text"><?php echo esc_html($t('Sort by','الترتيب حسب')); ?></span><select name="recipient_sort"><?php foreach(array('id'=>$t('Recipient ID','رقم المستلم'),'status'=>$t('Status','الحالة'),'attempt_count'=>$t('Attempts','المحاولات'),'sent_at'=>$t('Submission time','وقت التقديم'),'updated_at'=>$t('Updated','آخر تحديث')) as $key=>$label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($explorer_args['orderby'],$key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select></label><label><span class="screen-reader-text"><?php echo esc_html($t('Sort direction','اتجاه الترتيب')); ?></span><select name="recipient_order"><option value="ASC" <?php selected(strtoupper($explorer_args['order']),'ASC'); ?>><?php echo esc_html($t('Ascending','تصاعدي')); ?></option><option value="DESC" <?php selected(strtoupper($explorer_args['order']),'DESC'); ?>><?php echo esc_html($t('Descending','تنازلي')); ?></option></select></label>
                <button class="button"><?php echo esc_html($t('Apply','تطبيق')); ?></button><a class="button" href="<?php echo esc_url(wp_nonce_url(add_query_arg(array('action'=>'olama_msg_export_delivery','campaign_id'=>$campaign_id,'recipient_search'=>$explorer_args['search'],'recipient_status'=>$explorer_args['status'],'recipient_sort'=>$explorer_args['orderby'],'recipient_order'=>$explorer_args['order']),admin_url('admin-post.php')),'olama_msg_export_delivery_'.$campaign_id)); ?>"><?php echo esc_html($t('Export CSV','تصدير CSV')); ?></a>
            </form><p class="description"><?php echo number_format_i18n($explorer['total']); ?> <?php echo esc_html($t('matching recipients · times below are UTC','مستلماً مطابقاً · أوقات السجل أدناه بتوقيت UTC')); ?></p>
            <dialog id="omw-recipient-drawer" class="omw-drawer" aria-labelledby="omw-recipient-title"><form method="dialog"><button class="button omw-drawer-close" aria-label="<?php echo esc_attr($t('Close details','إغلاق التفاصيل')); ?>">×</button></form><h2 id="omw-recipient-title"><?php echo esc_html($t('Recipient details','تفاصيل المستلم')); ?></h2><div data-recipient-content aria-live="polite"></div></dialog>
			<!-- Queue Table -->
			<div class="olama-msg-table-wrap" style="margin-top:1.5rem;">
				<table class="olama-msg-table widefat">
					<thead>
						<tr>
							<th><?php esc_html_e( '#', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Recipient', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Phone', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Status', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Attempts', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Last Error', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Submitted At', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Updated', 'olama-messages' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( $queue_rows ) : ?>
							<?php foreach ( $queue_rows as $row ) : ?>
							<tr data-queue-id="<?php echo esc_attr( $row['id'] ); ?>">
								<td><?php echo esc_html( $row['id'] ); ?></td>
								<td><?php echo esc_html( $row['recipient_name'] ?: '—' ); ?><br><button class="button button-small" type="button" data-recipient-detail="<?php echo (int)$row['id']; ?>"><?php echo esc_html(Olama_Messages_Workspace::text('Details','التفاصيل')); ?></button></td>
								<td dir="ltr"><code><?php echo esc_html( $row['phone_e164'] ? substr($row['phone_e164'],0,5).'•••'.substr($row['phone_e164'],-3) : '—' ); ?></code></td>
								<td data-queue-field="status"><?php echo $this->status_badge( $row['status'] ); ?></td>
								<td data-queue-field="attempts"><?php echo esc_html( $row['attempt_count'] ); ?></td>
								<td data-queue-field="last_error">
									<?php if ( $row['last_error_message'] ) : ?>
										<span class="olama-msg-error-cell" title="<?php echo esc_attr( $row['last_error_message'] ); ?>">
											<?php echo esc_html( mb_strimwidth( $row['last_error_message'], 0, 40, '…' ) ); ?>
										</span>
									<?php else : ?>
										<span class="olama-msg-muted">—</span>
									<?php endif; ?>
								</td>
								<td data-queue-field="sent_at"><?php echo esc_html( $row['sent_at'] ?: '—' ); ?></td>
								<td data-queue-field="updated_at"><?php echo esc_html( $row['updated_at'] ?: '—' ); ?></td>
							</tr>
							<?php endforeach; ?>
						<?php else : ?>
							<tr><td colspan="8" style="text-align:center;padding:2rem;color:var(--omsg-muted);">
								<?php esc_html_e( 'No queue records found for this campaign.', 'olama-messages' ); ?>
							</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $total_pages > 1 ) :
				$base_url = add_query_arg(array('page'=>'olama-messages-campaign-progress','campaign_id'=>$campaign_id,'recipient_search'=>$explorer_args['search'],'recipient_status'=>$explorer_args['status'],'recipient_sort'=>$explorer_args['orderby'],'recipient_order'=>$explorer_args['order']),admin_url('admin.php'));
			?>
			<div class="olama-msg-pagination">
				<?php foreach ( array_filter(range(max(1,$paged-2),min($total_pages,$paged+2))) as $p ) : ?>
					<?php if ( $p === $paged ) : ?>
						<span class="olama-msg-page-current"><?php echo esc_html( $p ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( $base_url . '&paged=' . $p ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

		</div>
		<?php
	}

	// ─── Page: New Campaign / Edit Campaign (Phase 2) ─────────────────────────

	public function page_new_campaign() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
		$is_edit     = isset( $_GET['action'] ) && $_GET['action'] === 'edit' && $campaign_id > 0;

		$campaign = null;
		if ( $is_edit ) {
			$campaign = $this->plugin->campaigns()->get_campaign( $campaign_id );
			if ( ! $campaign || $campaign['status'] !== 'draft' ) {
				wp_die( esc_html__( 'Campaign not found or is locked (not in draft status).', 'olama-messages' ) );
			}
		}

		$provider    = $this->plugin->provider();
		$study_years = $provider->get_available_study_years();
		$templates   = $this->plugin->templates()->list_templates( array( 'is_active' => 1 ) );
		$selected_study_year = $campaign['study_year'] ?? ( $study_years[0] ?? '' );
		$selected_target_type = $campaign['target_type'] ?? 'collection';
		$sync_health = $provider->get_sync_health( $selected_target_type, $selected_study_year );
		$class_names   = $provider->get_available_class_names( $selected_study_year );
		$section_names = $provider->get_available_section_names( $selected_study_year );
		$route_options = $this->plugin->transportation()->get_route_options( $selected_study_year );
		$transport_class_id = (string) ( $campaign['filters']['class_id'] ?? '' );
		$transport_section_id = (string) ( $campaign['filters']['section_id'] ?? '' );
		// Migrate legacy name-based draft filters to Oracle IDs in the UI.
		if ( '' === $transport_class_id && ! empty( $campaign['filters']['class_name'] ) ) {
			foreach ( $route_options['classes'] ?? array() as $option ) {
				if ( 0 === strcasecmp( trim( $option['name'] ), trim( $campaign['filters']['class_name'] ) ) ) {
					$transport_class_id = (string) $option['id'];
					break;
				}
			}
		}
		if ( '' === $transport_section_id && ! empty( $campaign['filters']['section_name'] ) ) {
			foreach ( $route_options['sections'] ?? array() as $option ) {
				if ( ( '' === $transport_class_id || (string) $option['class_id'] === $transport_class_id ) && 0 === strcasecmp( trim( $option['name'] ), trim( $campaign['filters']['section_name'] ) ) ) {
					$transport_section_id = (string) $option['id'];
					break;
				}
			}
		}

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap" id="olama-campaign-builder">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php echo $is_edit ? esc_html__( 'Edit SMS Campaign Draft', 'olama-messages' ) : esc_html__( 'Draft New SMS Campaign', 'olama-messages' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns' ) ); ?>" class="page-title-action">
					<?php esc_html_e( 'Back to Campaigns', 'olama-messages' ); ?>
				</a>
			</h1>

			<div id="poststuff">
				<div id="post-body" class="metabox-holder columns-2">

					<!-- Left Form Columns -->
					<div id="post-body-content">
						<div class="postbox">
							<div class="postbox-header">
								<h2 class="hndle"><?php esc_html_e( 'Campaign Configuration', 'olama-messages' ); ?></h2>
							</div>
										<div class="inside">
											<div class="notice notice-info inline" style="margin:0 0 1rem;">
												<p style="margin:0;">
													<strong><?php esc_html_e( 'Collection:', 'olama-messages' ); ?></strong> <?php esc_html_e( 'shows balance filters only.', 'olama-messages' ); ?>
													<strong style="margin-left:12px;"><?php esc_html_e( 'General:', 'olama-messages' ); ?></strong> <?php esc_html_e( 'shows grade/class and section filters.', 'olama-messages' ); ?>
													<strong style="margin-left:12px;"><?php esc_html_e( 'Transportation:', 'olama-messages' ); ?></strong> <?php esc_html_e( 'shows bus and round filters.', 'olama-messages' ); ?>
												</p>
											</div>
											<div id="olama-campaign-core-health" class="notice <?php echo ! empty( $sync_health['ready'] ) ? 'notice-success' : 'notice-error'; ?> inline" style="margin:0 0 1rem;">
												<p>
													<strong><?php esc_html_e( 'Olama Core data:', 'olama-messages' ); ?></strong>
													<span data-core-health-message>
														<?php
														echo ! empty( $sync_health['ready'] )
															? esc_html( sprintf( __( 'Ready. Oldest required source sync: %s', 'olama-messages' ), $sync_health['last_synced_at'] ?: __( 'timestamp unavailable', 'olama-messages' ) ) )
															: esc_html__( 'Not ready for this campaign type and study year.', 'olama-messages' );
														?>
													</span>
												</p>
											</div>
											<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="olama-campaign-form">
									<input type="hidden" id="olama-campaign-recipient-overrides" name="recipient_overrides" value="<?php echo esc_attr( wp_json_encode( $campaign['filters']['recipient_overrides'] ?? array() ) ); ?>">
									<input type="hidden" name="action" value="olama_msg_save_campaign">
									<?php if ( $is_edit ) : ?>
										<input type="hidden" name="campaign_id" value="<?php echo esc_attr( $campaign_id ); ?>">
									<?php endif; ?>
									<?php wp_nonce_field( 'olama_msg_save_campaign', 'olama_msg_campaign_nonce' ); ?>

									<table class="form-table" role="presentation" style="margin-top:0;">
										<tbody>
											<tr>
												<th scope="row">
													<label for="campaign-target-type"><?php esc_html_e( 'Campaign Target', 'olama-messages' ); ?></label>
												</th>
												<td>
													<select id="campaign-target-type" name="target_type" required style="max-width:25rem;width:100%;">
														<option value="collection" <?php selected( $campaign['target_type'] ?? 'collection', 'collection' ); ?>><?php esc_html_e( 'Collection', 'olama-messages' ); ?></option>
														<option value="general" <?php selected( $campaign['target_type'] ?? '', 'general' ); ?>><?php esc_html_e( 'General', 'olama-messages' ); ?></option>
														<option value="transportation" <?php selected( $campaign['target_type'] ?? '', 'transportation' ); ?>><?php esc_html_e( 'Transportation', 'olama-messages' ); ?></option>
													</select>
													<p class="description"><?php esc_html_e( 'Choose the audience type so the form shows only the relevant filters.', 'olama-messages' ); ?></p>
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="campaign-title"><?php esc_html_e( 'Campaign Title', 'olama-messages' ); ?></label>
												</th>
												<td>
													<input type="text" id="campaign-title" name="title" value="<?php echo esc_attr( $campaign['title'] ?? '' ); ?>" class="large-text" required placeholder="<?php esc_attr_e( 'e.g. مطالبات رسوم النصف الأول 2025/2026', 'olama-messages' ); ?>">
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="campaign-study-year"><?php esc_html_e( 'Study Year Scope', 'olama-messages' ); ?></label>
												</th>
												<td>
													<select id="campaign-study-year" name="study_year" required style="max-width:25rem;width:100%;">
														<option value=""><?php esc_html_e( '— Select Study Year —', 'olama-messages' ); ?></option>
														<?php foreach ( $study_years as $yr ) : ?>
															<option value="<?php echo esc_attr( $yr ); ?>" <?php selected( $campaign['study_year'] ?? '', $yr ); ?>>
																<?php echo esc_html( $yr ); ?>
															</option>
														<?php endforeach; ?>
													</select>
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="campaign-template"><?php esc_html_e( 'Message Template', 'olama-messages' ); ?></label>
												</th>
												<td>
													<select id="campaign-template" name="template_id" required style="max-width:25rem;width:100%;">
														<option value=""><?php esc_html_e( '— Select Template —', 'olama-messages' ); ?></option>
														<?php foreach ( $templates as $tpl ) : ?>
															<option value="<?php echo esc_attr( $tpl['id'] ); ?>" <?php selected( $campaign['template_id'] ?? 0, $tpl['id'] ); ?>>
																<?php echo esc_html( $tpl['name'] ); ?>
															</option>
														<?php endforeach; ?>
													</select>
													<p class="description">
														<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-templates' ) ); ?>" target="_blank">
															<?php esc_html_e( 'Manage templates in new tab ↗', 'olama-messages' ); ?>
														</a>
													</p>
												</td>
											</tr>
											<tr>
												<th scope="row">
													<label for="campaign-policy"><?php esc_html_e( 'Parent Recipient Policy', 'olama-messages' ); ?></label>
												</th>
												<td>
													<select id="campaign-policy" name="recipient_policy" required style="max-width:25rem;width:100%;">
														<option value="father_first" <?php selected( $campaign['recipient_policy'] ?? 'father_first', 'father_first' ); ?>><?php esc_html_e( 'Father First, Mother Fallback', 'olama-messages' ); ?></option>
														<option value="mother_first" <?php selected( $campaign['recipient_policy'] ?? '', 'mother_first' ); ?>><?php esc_html_e( 'Mother First, Father Fallback', 'olama-messages' ); ?></option>
														<option value="father_only" <?php selected( $campaign['recipient_policy'] ?? '', 'father_only' ); ?>><?php esc_html_e( 'Father Only', 'olama-messages' ); ?></option>
														<option value="mother_only" <?php selected( $campaign['recipient_policy'] ?? '', 'mother_only' ); ?>><?php esc_html_e( 'Mother Only', 'olama-messages' ); ?></option>
														<option value="both_parents" <?php selected( $campaign['recipient_policy'] ?? '', 'both_parents' ); ?>><?php esc_html_e( 'Both Parents (Two Messages)', 'olama-messages' ); ?></option>
													</select>
												</td>
											</tr>
											<tr class="olama-msg-collection-only">
												<th scope="row">
													<label for="campaign-min-balance"><?php esc_html_e( 'Minimum Outstanding Balance', 'olama-messages' ); ?></label>
												</th>
												<td>
													<input type="number" step="0.001" id="campaign-min-balance" name="min_balance" value="<?php echo esc_attr( null !== ( $campaign['min_balance'] ?? null ) ? $campaign['min_balance'] : '' ); ?>" class="regular-text" placeholder="e.g. 10.000"> JOD
													<p class="description"><?php esc_html_e( 'Only notify families who owe this amount or more. Leave blank for no minimum.', 'olama-messages' ); ?></p>
												</td>
											</tr>
											<tr class="olama-msg-collection-only">
												<th scope="row"><?php esc_html_e( 'Exclusions & Filters', 'olama-messages' ); ?></th>
												<td>
													<fieldset>
														<label for="campaign-exclude-credit">
															<input type="checkbox" id="campaign-exclude-credit" name="exclude_credit_balances" value="1" <?php checked( $campaign['exclude_credit_balances'] ?? 1, 1 ); ?>>
															<strong><?php esc_html_e( 'Exclude credit balances (balances less than 0)', 'olama-messages' ); ?></strong>
														</label>
														<br>
														<label for="campaign-exclude-zero" style="display:inline-block;margin-top:0.5rem;">
															<input type="checkbox" id="campaign-exclude-zero" name="exclude_zero_balances" value="1" <?php checked( $campaign['exclude_zero_balances'] ?? 1, 1 ); ?>>
															<strong><?php esc_html_e( 'Exclude zero balances (fully paid accounts)', 'olama-messages' ); ?></strong>
														</label>
													</fieldset>
												</td>
											</tr>
											<tr class="olama-msg-general-only olama-msg-transport-only">
												<th scope="row"><?php esc_html_e( 'Target Filters', 'olama-messages' ); ?></th>
												<td>
													<div class="olama-msg-target-general">
														<label for="campaign-class-name"><strong><?php esc_html_e( 'Grade / Class', 'olama-messages' ); ?></strong></label><br>
														<select id="campaign-class-name" name="class_name" style="max-width:25rem;width:100%;">
															<option value=""><?php esc_html_e( '— Select Grade —', 'olama-messages' ); ?></option>
															<?php foreach ( $class_names as $class_name ) : ?>
																<option value="<?php echo esc_attr( $class_name ); ?>" <?php selected( $campaign['filters']['class_name'] ?? '', $class_name ); ?>>
																	<?php echo esc_html( $class_name ); ?>
																</option>
															<?php endforeach; ?>
														</select>
														<br><br>
														<label for="campaign-section-name"><strong><?php esc_html_e( 'Section', 'olama-messages' ); ?></strong></label><br>
														<select id="campaign-section-name" name="section_name" style="max-width:25rem;width:100%;">
															<option value=""><?php esc_html_e( '— Select Section —', 'olama-messages' ); ?></option>
															<?php foreach ( $section_names as $section_name ) : ?>
																<option value="<?php echo esc_attr( $section_name ); ?>" <?php selected( $campaign['filters']['section_name'] ?? '', $section_name ); ?>>
																	<?php echo esc_html( $section_name ); ?>
																</option>
															<?php endforeach; ?>
														</select>
											</div>
											<div class="olama-msg-target-transport" style="margin-top:1rem;">
												<label for="campaign-transport-class-id"><strong><?php esc_html_e( 'Grade / Class', 'olama-messages' ); ?></strong></label><br>
												<select id="campaign-transport-class-id" name="class_id" style="max-width:25rem;width:100%;">
													<option value=""><?php esc_html_e( '— Select Grade —', 'olama-messages' ); ?></option>
													<?php foreach ( $route_options['classes'] ?? array() as $option ) : ?>
														<option value="<?php echo esc_attr( $option['id'] ); ?>" <?php selected( $transport_class_id, $option['id'] ); ?>><?php echo esc_html( $option['name'] ); ?></option>
													<?php endforeach; ?>
												</select>
												<br><br>
												<label for="campaign-transport-section-id"><strong><?php esc_html_e( 'Section', 'olama-messages' ); ?></strong></label><br>
												<select id="campaign-transport-section-id" name="section_id" style="max-width:25rem;width:100%;">
													<option value=""><?php esc_html_e( '— Select Section —', 'olama-messages' ); ?></option>
													<?php foreach ( $route_options['sections'] ?? array() as $option ) : ?>
														<option value="<?php echo esc_attr( $option['id'] ); ?>" data-class-id="<?php echo esc_attr( $option['class_id'] ); ?>" <?php selected( $transport_section_id, $option['id'] ); ?>><?php echo esc_html( $option['name'] ); ?></option>
													<?php endforeach; ?>
												</select>
												<br><br>
												<label for="campaign-departure-bus"><strong><?php esc_html_e( 'Departure Bus', 'olama-messages' ); ?></strong></label><br>
														<select id="campaign-departure-bus" name="departure_bus" style="max-width:25rem;width:100%;">
															<option value=""><?php esc_html_e( '— Select Departure Bus —', 'olama-messages' ); ?></option>
															<?php foreach ( $route_options['departure'] as $route ) : ?>
																<option value="<?php echo esc_attr( $route['id'] ); ?>" <?php selected( $campaign['filters']['departure_bus'] ?? '', $route['id'] ); ?>>
																	<?php echo esc_html( trim( $route['name'] . ( ! empty( $route['seq'] ) ? ' (' . $route['seq'] . ')' : '' ) ) ); ?>
																</option>
															<?php endforeach; ?>
														</select>
														<br><br>
														<label for="campaign-arrival-bus"><strong><?php esc_html_e( 'Arrival Bus', 'olama-messages' ); ?></strong></label><br>
														<select id="campaign-arrival-bus" name="arrival_bus" style="max-width:25rem;width:100%;">
															<option value=""><?php esc_html_e( '— Select Arrival Bus —', 'olama-messages' ); ?></option>
															<?php foreach ( $route_options['arrival'] as $route ) : ?>
																<option value="<?php echo esc_attr( $route['id'] ); ?>" <?php selected( $campaign['filters']['arrival_bus'] ?? '', $route['id'] ); ?>>
																	<?php echo esc_html( trim( $route['name'] . ( ! empty( $route['seq'] ) ? ' (' . $route['seq'] . ')' : '' ) ) ); ?>
																</option>
															<?php endforeach; ?>
														</select>
														<input type="hidden" id="campaign-bus-name" name="bus_name" value="<?php echo esc_attr( $campaign['filters']['bus_name'] ?? '' ); ?>">
														<br><br>
												<label for="campaign-bus-round"><strong><?php esc_html_e( 'Round', 'olama-messages' ); ?></strong></label><br>
												<select id="campaign-bus-round" name="round_name" style="max-width:25rem;width:100%;">
													<option value=""><?php esc_html_e( '— Select Round —', 'olama-messages' ); ?></option>
													<?php foreach ( $route_options['rounds'] ?? array() as $route ) : ?>
														<option value="<?php echo esc_attr( $route['id'] ); ?>" <?php selected( $campaign['filters']['round_name'] ?? '', $route['id'] ); ?>><?php echo esc_html( $route['name'] ); ?></option>
													<?php endforeach; ?>
												</select>
													</div>
												</td>
											</tr>
										</tbody>
									</table>
									<script type="application/json" id="olama-campaign-meta"><?php echo wp_json_encode( array(
										'target_type'       => $campaign['target_type'] ?? 'collection',
										'class_name'        => $campaign['filters']['class_name'] ?? '',
										'section_name'      => $campaign['filters']['section_name'] ?? '',
										'class_id'          => $campaign['filters']['class_id'] ?? '',
										'section_id'        => $campaign['filters']['section_id'] ?? '',
										'bus_name'          => $campaign['filters']['bus_name'] ?? '',
										'round_name'        => $campaign['filters']['round_name'] ?? '',
										'departure_bus'     => $campaign['filters']['departure_bus'] ?? '',
										'arrival_bus'       => $campaign['filters']['arrival_bus'] ?? '',
										'class_options'     => $class_names,
										'section_options'   => $section_names,
										'route_options'     => $route_options,
										'study_year_default'=> $selected_study_year,
									) ); ?></script>

									<div style="margin-top:1.5rem;border-top:1px solid #eee;padding-top:1.25rem;display:flex;gap:0.5rem;flex-wrap:wrap;">
										<button type="submit" class="button" name="campaign_action" value="save">
											<?php echo $is_edit ? esc_html__( 'Update Draft', 'olama-messages' ) : esc_html__( 'Save Draft', 'olama-messages' ); ?>
										</button>
										<button type="submit" class="button button-primary" name="campaign_action" value="prepare">
											<?php esc_html_e( 'Save & Review Queue', 'olama-messages' ); ?>
										</button>
										<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-campaigns' ) ); ?>" class="button" style="margin-left:0.5rem;">
											<?php esc_html_e( 'Cancel', 'olama-messages' ); ?>
										</a>
									</div>
								</form>
							</div>
						</div>
					</div>

					<!-- Right Sidebar Panel (Live Preview) -->
					<div id="postbox-container-1" class="postbox-container">
						<div class="postbox" id="olama-campaign-preview-box" style="border-color:#3858e9;">
							<div class="postbox-header" style="background:#f0f2ff;border-bottom-color:#dee2fe;">
								<h2 class="hndle" style="color:#1e293b;"><?php esc_html_e( 'Live Candidate Preview', 'olama-messages' ); ?></h2>
							</div>
							<div class="inside" id="olama-campaign-preview-results" style="padding:0.75rem 0.5rem;">
								<!-- Counts Grid -->
								<div class="olama-campaign-preview-stats" style="display:grid;grid-template-columns:repeat(3, 1fr);gap:0.5rem;margin-bottom:1rem;">
									<div class="olama-campaign-preview-stat-card" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.375rem;padding:0.5rem;text-align:center;">
										<span class="olama-campaign-preview-stat-val" id="olama-campaign-stat-candidates" style="font-size:1.25rem;font-weight:700;display:block;">0</span>
										<span class="olama-campaign-preview-stat-label" style="font-size:0.75rem;color:#64748b;"><?php esc_html_e( 'Candidates', 'olama-messages' ); ?></span>
									</div>
									<div class="olama-campaign-preview-stat-card" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:0.375rem;padding:0.5rem;text-align:center;">
										<span class="olama-campaign-preview-stat-val" id="olama-campaign-stat-included" style="font-size:1.25rem;font-weight:700;color:#16a34a;display:block;">0</span>
										<span class="olama-campaign-preview-stat-label" style="font-size:0.75rem;color:#166534;"><?php esc_html_e( 'Included', 'olama-messages' ); ?></span>
									</div>
									<div class="olama-campaign-preview-stat-card" style="background:#fef2f2;border:1px solid #fecaca;border-radius:0.375rem;padding:0.5rem;text-align:center;">
										<span class="olama-campaign-preview-stat-val" id="olama-campaign-stat-excluded" style="font-size:1.25rem;font-weight:700;color:#dc2626;display:block;">0</span>
										<span class="olama-campaign-preview-stat-label" style="font-size:0.75rem;color:#991b1b;"><?php esc_html_e( 'Excluded', 'olama-messages' ); ?></span>
									</div>
								</div>
								<div id="olama-campaign-preview-guidance" class="notice notice-warning inline" style="display:none;margin:0 0 12px;"><p></p></div>

								<!-- Live List -->
								<div class="olama-campaign-preview-controls">
									<label><input type="checkbox" name="show_excluded" id="olama-campaign-show-excluded" value="1"> <strong><?php esc_html_e( 'Show excluded families', 'olama-messages' ); ?></strong></label>
								</div>
								<div class="olama-campaign-selection-toolbar">
									<button type="button" class="button" id="olama-campaign-select-page"><?php esc_html_e( 'Select eligible on this page', 'olama-messages' ); ?></button>
									<button type="button" class="button" id="olama-campaign-clear-page"><?php esc_html_e( 'Clear this page', 'olama-messages' ); ?></button>
									<strong id="olama-campaign-selection-summary"></strong>
								</div>
								<div class="olama-campaign-preview-table-wrap" style="max-height:30rem;overflow-y:auto;border:1px solid #e2e8f0;border-radius:0.375rem;">
									<table class="widefat striped" id="olama-campaign-preview-table" style="box-shadow:none;border:none;">
										<thead>
										<tr>
											<th class="check-column"><input type="checkbox" id="olama-campaign-toggle-page" aria-label="<?php esc_attr_e( 'Select all eligible recipients on this page', 'olama-messages' ); ?>"></th>
											<th><button type="button" class="olama-campaign-sort" data-sort-field="family_id"><?php esc_html_e( 'Family ID', 'olama-messages' ); ?> <span></span></button></th>
												<th><button type="button" class="olama-campaign-sort" data-sort-field="recipient"><?php esc_html_e( 'Recipient', 'olama-messages' ); ?> <span></span></button></th>
												<th><?php esc_html_e( 'Normalized Phone', 'olama-messages' ); ?></th>
												<th><button type="button" class="olama-campaign-sort" data-sort-field="balance"><?php esc_html_e( 'Balance', 'olama-messages' ); ?> <span></span></button></th>
												<th><?php esc_html_e( 'Status', 'olama-messages' ); ?></th>
												<th><?php esc_html_e( 'Actions', 'olama-messages' ); ?></th>
											</tr>
										</thead>
										<tbody id="olama-campaign-preview-tbody">
											<tr>
											<td colspan="7" style="text-align:center;padding:1.5rem;color:#64748b;">
													<?php esc_html_e( 'Fill the Study Year and select a template to run preview.', 'olama-messages' ); ?>
												</td>
											</tr>
										</tbody>
									</table>
								</div>
								<div class="olama-campaign-preview-pagination">
									<label class="olama-campaign-per-page"><?php esc_html_e( 'Rows per page:', 'olama-messages' ); ?>
										<select id="olama-campaign-preview-per-page">
											<option value="10">10</option>
											<option value="25" selected>25</option>
											<option value="50">50</option>
											<option value="100">100</option>
										</select>
									</label>
									<button type="button" class="button" id="olama-campaign-preview-prev"><?php esc_html_e( 'Previous', 'olama-messages' ); ?></button>
									<div id="olama-campaign-preview-pages" class="olama-campaign-page-numbers" aria-label="<?php esc_attr_e( 'Candidate preview pages', 'olama-messages' ); ?>"></div>
									<span id="olama-campaign-preview-page-label" class="screen-reader-text"></span>
									<button type="button" class="button" id="olama-campaign-preview-next"><?php esc_html_e( 'Next', 'olama-messages' ); ?></button>
								</div>
							</div>
						</div>
					</div>

				</div>
			</div>
		</div>

		<!-- SMS Preview Modal (Reused) -->
		<div id="olama-msg-sms-modal" class="olama-msg-modal" style="display:none;" role="dialog" aria-modal="true">
			<div class="olama-msg-modal__backdrop"></div>
			<div class="olama-msg-modal__box">
				<button class="olama-msg-modal__close" id="olama-msg-sms-modal-close" aria-label="Close">&times;</button>
				<h2><?php esc_html_e( 'SMS Draft Preview', 'olama-messages' ); ?></h2>
				<div class="olama-msg-sms-bubble" id="olama-msg-sms-text" dir="rtl" style="font-family:Tahoma, Arial, sans-serif;font-size:1.05em;"></div>
				<div class="olama-msg-sms-meta">
					<span id="olama-msg-sms-chars"></span>
					<span id="olama-msg-sms-parts"></span>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Page: Templates (Phase 2) ───────────────────────────────────────────

	public function page_templates() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$template_svc = $this->plugin->templates();

		// Handle edit action query
		$edit_id = isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0;
		$is_edit = isset( $_GET['action'] ) && $_GET['action'] === 'edit' && $edit_id > 0;
		$edit_tpl = $is_edit ? $template_svc->get_template( $edit_id ) : null;

		$template_search = sanitize_text_field(wp_unslash($_GET['template_search'] ?? ''));
        $template_page = max(1,absint($_GET['paged'] ?? 1));
        $templates = $template_svc->list_templates(array('search'=>$template_search,'limit'=>25,'offset'=>($template_page-1)*24));
        $template_next = count($templates)>24; $templates = array_slice($templates,0,24);

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'Message library', 'olama-messages' ); ?>
			</h1>

			<div id="col-container" class="wp-clearfix">

				<!-- Left Column: Add/Edit Form -->
                <details class="omw-template-disclosure" <?php echo $is_edit ? 'open' : ''; ?>><summary><?php echo esc_html( $is_edit ? __( 'Edit template', 'olama-messages' ) : __( '+ Create a reusable message', 'olama-messages' ) ); ?></summary>
				<div id="col-left" style="width:35%;">
					<div class="col-wrap">
						<div class="postbox">
							<div class="postbox-header">
								<h2 class="hndle">
									<?php echo $is_edit ? esc_html__( 'Edit Template', 'olama-messages' ) : esc_html__( 'Add New Template', 'olama-messages' ); ?>
								</h2>
							</div>
							<div class="inside">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="olama_msg_save_template">
									<?php if ( $is_edit ) : ?>
										<input type="hidden" name="template_id" value="<?php echo esc_attr( $edit_id ); ?>">
									<?php endif; ?>
									<?php wp_nonce_field( 'olama_msg_save_template', 'olama_msg_template_nonce' ); ?>

									<div class="form-field form-required" style="margin-bottom:1rem;">
										<label for="template-name"><strong><?php esc_html_e( 'Template Name', 'olama-messages' ); ?></strong></label>
										<input type="text" id="template-name" name="name" value="<?php echo esc_attr( $edit_tpl['name'] ?? '' ); ?>" required style="width:100%;margin-top:0.25rem;">
										<p class="description"><?php esc_html_e( 'Descriptive name for admin selection.', 'olama-messages' ); ?></p>
									</div>

									<div class="form-field form-required" style="margin-bottom:1rem;">
										<label for="olama-template-body"><strong><?php esc_html_e( 'Message Body', 'olama-messages' ); ?></strong></label>
										<textarea id="olama-template-body" name="body" rows="8" required style="width:100%;margin-top:0.25rem;font-family:inherit;" dir="auto"><?php echo esc_textarea( $edit_tpl['body'] ?? '' ); ?></textarea>
										
										<!-- Live Char Counter -->
										<div style="margin-top:0.25rem;font-size:0.85em;color:#64748b;">
											<?php esc_html_e( 'Length:', 'olama-messages' ); ?>
											<span id="olama-template-char-count"><strong><?php echo esc_html( strlen( $edit_tpl['body'] ?? '' ) ); ?></strong></span> <?php esc_html_e( 'characters', 'olama-messages' ); ?>
											| <span id="olama-template-sms-parts"><strong><?php echo esc_html( ceil( strlen( $edit_tpl['body'] ?? '' ) / 70 ) ); ?></strong></span> <?php esc_html_e( 'SMS parts', 'olama-messages' ); ?>
										</div>

										<p class="description" style="margin-top:0.5rem;line-height:1.4;">
											<?php esc_html_e( 'Placeholders:', 'olama-messages' ); ?><br>
											<code>{sponsor_name}</code> <code>{family_id}</code> <code>{students}</code>
											<code>{balance}</code> <code>{monthly_due}</code> <code>{monthly_due_source}</code>
											<code>{payment_link}</code> <code>{study_year}</code> <code>{school_name}</code>
										</p>
									</div>

									<div class="form-field" style="margin-bottom:1rem;">
										<label for="template-default">
											<input type="checkbox" id="template-default" name="is_default" value="1" <?php checked( $edit_tpl['is_default'] ?? 0, 1 ); ?>>
											<strong><?php esc_html_e( 'Set as default template', 'olama-messages' ); ?></strong>
										</label>
									</div>

									<div class="form-field" style="margin-bottom:1rem;">
										<label for="template-active">
											<input type="checkbox" id="template-active" name="is_active" value="1" <?php checked( $edit_tpl['is_active'] ?? 1, 1 ); ?>>
											<strong><?php esc_html_e( 'Active (available for campaigns)', 'olama-messages' ); ?></strong>
										</label>
									</div>

									<div style="margin-top:1.5rem;">
										<?php submit_button( $is_edit ? __( 'Save Changes', 'olama-messages' ) : __( 'Add Template', 'olama-messages' ), 'primary', 'submit', false ); ?>
										<?php if ( $is_edit ) : ?>
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-templates' ) ); ?>" class="button" style="margin-left:0.5rem;">
												<?php esc_html_e( 'Cancel Edit', 'olama-messages' ); ?>
											</a>
										<?php endif; ?>
									</div>
								</form>
							</div>
						</div>
					</div>
				</div>

                </details>
                <form class="omsg-filterbar" data-workspace-filter method="get"><input type="hidden" name="page" value="olama-messages-templates"><label><span class="screen-reader-text"><?php echo esc_html(Olama_Messages_Workspace::text('Search messages','البحث في القوالب')); ?></span><input type="search" name="template_search" value="<?php echo esc_attr($template_search); ?>" placeholder="<?php echo esc_attr(Olama_Messages_Workspace::text('Search title or message content','ابحث في العنوان أو نص الرسالة')); ?>"></label><button class="button"><?php echo esc_html(Olama_Messages_Workspace::text('Search','بحث')); ?></button></form>
                <div class="omw-template-grid">
                <?php if ( ! $templates ) : ?><section class="omw-panel omw-empty"><h2><?php esc_html_e( 'Start your message library.', 'olama-messages' ); ?></h2><p><?php esc_html_e( 'Create reusable wording for school updates, reminders and invitations.', 'olama-messages' ); ?></p></section><?php endif; ?>
                <?php foreach ( $templates as $t ) : ?>
                    <article class="omw-template-card"><div class="omw-panel-top"><span class="olama-msg-pill <?php echo $t['is_active'] ? 'olama-msg-pill--ok' : ''; ?>"><?php echo esc_html( $t['is_active'] ? __( 'Available for campaigns', 'olama-messages' ) : __( 'Inactive', 'olama-messages' ) ); ?></span><?php if ( $t['is_default'] ) : ?><span class="olama-msg-badge"><?php esc_html_e( 'Default', 'olama-messages' ); ?></span><?php endif; ?></div><h2><?php echo esc_html( $t['name'] ); ?></h2><div class="omw-template-body" dir="auto"><?php echo esc_html( $t['body'] ); ?></div><footer><a href="<?php echo esc_url( Olama_Messages_Workspace::url( 'olama-messages-templates', array( 'action' => 'edit', 'template_id' => $t['id'] ) ) ); ?>"><?php esc_html_e( 'Edit message', 'olama-messages' ); ?></a><?php if ( $t['is_active'] ) : ?><a class="button button-small" href="<?php echo esc_url( Olama_Messages_Workspace::url( 'olama-messages-new-campaign', array( 'template_id' => $t['id'] ) ) ); ?>"><?php esc_html_e( 'Use message', 'olama-messages' ); ?> →</a><?php endif; ?></footer><?php if ( ! $t['is_default'] ) : ?><details><summary><?php esc_html_e( 'More options', 'olama-messages' ); ?></summary><a class="button button-small button-link-delete" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=olama_msg_delete_template&template_id=' . $t['id'] ), 'olama_msg_del_tpl_' . $t['id'] ) ); ?>" onclick="return confirm('<?php esc_attr_e( 'Delete this template permanently?', 'olama-messages' ); ?>');"><?php esc_html_e( 'Delete template', 'olama-messages' ); ?></a></details><?php endif; ?></article>
                <?php endforeach; ?></div><nav class="omw-pagination" aria-label="<?php echo esc_attr(Olama_Messages_Workspace::text('Template pages','صفحات القوالب')); ?>"><span><?php echo esc_html(sprintf(Olama_Messages_Workspace::text('Page %d','الصفحة %d'),$template_page)); ?></span><div><?php if($template_page>1) : ?><a class="button" href="<?php echo esc_url(Olama_Messages_Workspace::url('olama-messages-templates',array('template_search'=>$template_search,'paged'=>$template_page-1))); ?>"><?php echo esc_html(Olama_Messages_Workspace::text('Previous','السابق')); ?></a><?php endif; if($template_next) : ?><a class="button" href="<?php echo esc_url(Olama_Messages_Workspace::url('olama-messages-templates',array('template_search'=>$template_search,'paged'=>$template_page+1))); ?>"><?php echo esc_html(Olama_Messages_Workspace::text('Next','التالي')); ?></a><?php endif; ?></div></nav>
            </div>
        </div>
        <?php
    }

	// ─── Page: SMS Dispatch Queue (Phase 2) ──────────────────────────────────────

	public function page_queue() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		global $wpdb;

		// Fetch all prepared/cancelled campaigns for filtering
		$campaigns = $wpdb->get_results(
			$wpdb->prepare( "SELECT id, title FROM {$wpdb->prefix}olama_msg_campaigns WHERE channel='sms' AND status IN (%s, %s) ORDER BY id DESC", 'prepared', 'cancelled' ),
			ARRAY_A
		);

		// Get filters
		$f_campaign_id = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
		$f_status      = isset( $_GET['status'] ) ? sanitize_text_field( wp_unslash( $_GET['status'] ) ) : '';
		$paged         = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per_page      = 25;
		$offset        = ( $paged - 1 ) * $per_page;

		// Build WHERE
		$where  = array();
		$values = array();

		if ( $f_campaign_id > 0 ) {
			$where[]  = 'q.campaign_id = %d';
			$values[] = $f_campaign_id;
		}

		if ( ! empty( $f_status ) ) {
			$where[]  = 'q.status = %s';
			$values[] = $f_status;
		}

		$where_sql = $where ? 'WHERE ' . implode( ' AND ', $where ) : '';

		// Query queue items with JOINs to retrieve campaign and recipient details
		$query = $wpdb->prepare(
			"SELECT q.*, c.title as campaign_title, r.recipient_name, r.recipient_type
			 FROM {$wpdb->prefix}olama_msg_queue q
			 LEFT JOIN {$wpdb->prefix}olama_msg_campaigns c ON q.campaign_id = c.id
			 LEFT JOIN {$wpdb->prefix}olama_msg_campaign_recipients r ON q.campaign_recipient_id = r.id
			 {$where_sql}
			 ORDER BY q.id ASC
			 LIMIT %d OFFSET %d",
			array_merge( $values, array( $per_page, $offset ) )
		);

		$queue_items = $wpdb->get_results( $query, ARRAY_A );

		// Count total
		$total = (int) $wpdb->get_var(
			$where_sql 
				? $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_queue q {$where_sql}", $values )
				: "SELECT COUNT(*) FROM {$wpdb->prefix}olama_msg_queue"
		);

		$total_pages = (int) ceil( $total / $per_page );
		$selected_campaign = $f_campaign_id ? $this->plugin->campaigns()->get_campaign( $f_campaign_id ) : null;
		$selected_start_url = ( $selected_campaign && 'prepared' === $selected_campaign['status'] )
			? wp_nonce_url(
				admin_url( 'admin-post.php?action=olama_msg_start_campaign&campaign_id=' . $f_campaign_id ),
				'olama_msg_start_' . $f_campaign_id
			)
			: '';

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-list-view"></span>
				<?php esc_html_e( 'SMS Dispatch Queue', 'olama-messages' ); ?>
				<?php if ( $selected_start_url ) : ?>
					<a href="<?php echo esc_url( $selected_start_url ); ?>" class="page-title-action" onclick="return confirm('<?php esc_attr_e( 'Start paced sending for all prepared messages in this campaign?', 'olama-messages' ); ?>');">
						▶ <?php esc_html_e( 'Start Sending', 'olama-messages' ); ?>
					</a>
				<?php endif; ?>
			</h1>

			<div class="notice notice-info inline">
				<p>
					<?php esc_html_e( 'Messages are sent only after a campaign is started and an authenticated Windows agent is online. The dispatcher processes the campaign sequentially, one SMS per reservation, with retry and pause controls.', 'olama-messages' ); ?>
				</p>
			</div>

			<!-- Filters Form -->
			<form method="get" class="olama-msg-filters" style="margin-bottom:1.5rem;padding:0.75rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.375rem;">
				<input type="hidden" name="page" value="olama-messages-queue">

				<div class="olama-msg-filter-group" style="display:inline-block;margin-right:1rem;">
					<label for="queue-campaign"><strong><?php esc_html_e( 'Filter by Campaign', 'olama-messages' ); ?></strong></label>
					<select id="queue-campaign" name="campaign_id" style="margin-left:0.5rem;">
						<option value=""><?php esc_html_e( '— All Campaigns —', 'olama-messages' ); ?></option>
						<?php foreach ( $campaigns as $camp ) : ?>
							<option value="<?php echo esc_attr( $camp['id'] ); ?>" <?php selected( $f_campaign_id, $camp['id'] ); ?>>
								<?php echo esc_html( $camp['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>

				<div class="olama-msg-filter-group" style="display:inline-block;margin-right:1rem;">
					<label for="queue-status"><strong><?php esc_html_e( 'Status', 'olama-messages' ); ?></strong></label>
					<select id="queue-status" name="status" style="margin-left:0.5rem;">
						<option value=""><?php esc_html_e( '— All Statuses —', 'olama-messages' ); ?></option>
						<option value="prepared" <?php selected( $f_status, 'prepared' ); ?>><?php esc_html_e( 'Prepared', 'olama-messages' ); ?></option>
						<option value="reserved" <?php selected( $f_status, 'reserved' ); ?>><?php esc_html_e( 'Reserved', 'olama-messages' ); ?></option>
						<option value="retry_wait" <?php selected( $f_status, 'retry_wait' ); ?>><?php esc_html_e( 'Retry Wait', 'olama-messages' ); ?></option>
						<option value="sent" <?php selected( $f_status, 'sent' ); ?>><?php esc_html_e( 'Submitted via KDE', 'olama-messages' ); ?></option>
						<option value="failed" <?php selected( $f_status, 'failed' ); ?>><?php esc_html_e( 'Failed', 'olama-messages' ); ?></option>
						<option value="cancelled" <?php selected( $f_status, 'cancelled' ); ?>><?php esc_html_e( 'Cancelled', 'olama-messages' ); ?></option>
					</select>
				</div>

				<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'olama-messages' ); ?></button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-queue' ) ); ?>" class="button"><?php esc_html_e( 'Reset', 'olama-messages' ); ?></a>
			</form>

			<p class="olama-msg-total-count">
				<?php printf( esc_html__( 'Total prepared records in queue: %d', 'olama-messages' ), $total ); ?>
			</p>

			<?php if ( empty( $queue_items ) ) : ?>
				<div class="olama-msg-empty">
					<?php esc_html_e( 'No prepared records found in the queue.', 'olama-messages' ); ?>
				</div>
			<?php else : ?>

			<div class="olama-msg-table-wrap">
				<table class="olama-msg-table widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Campaign', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Family ID', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Recipient Name', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Phone (E.164)', 'olama-messages' ); ?></th>
							<th style="max-width:30rem;"><?php esc_html_e( 'Rendered SMS Preview (Arabic)', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Size', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Status', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Created', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'olama-messages' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $queue_items as $item ) : ?>
						<tr>
							<td><strong><?php echo esc_html( $item['campaign_title'] ); ?></strong></td>
							<td><code><?php echo esc_html( $item['family_id'] ); ?></code></td>
							<td>
								<?php echo esc_html( $item['recipient_name'] ); ?>
								<br><span class="description" style="font-size:0.8em;">(<?php echo esc_html( $item['recipient_type'] === 'father' ? __( 'Father', 'olama-messages' ) : ( $item['recipient_type'] === 'mother' ? __( 'Mother', 'olama-messages' ) : __( 'Sponsor', 'olama-messages' ) ) ); ?>)</span>
							</td>
							<td><code><?php echo esc_html( $item['phone_e164'] ); ?></code></td>
							<td dir="rtl" style="text-align:right;font-family:Tahoma, Arial, sans-serif;font-size:0.9em;padding:0.75rem;line-height:1.4;">
								<?php echo esc_html( $item['message_body_preview'] ); ?>
							</td>
							<td>
								<span title="<?php esc_attr_e( 'Character count / SMS parts count', 'olama-messages' ); ?>">
									<?php echo esc_html( $item['message_char_count'] ); ?> / <strong><?php echo esc_html( $item['message_sms_parts'] ); ?></strong>
								</span>
							</td>
							<td><?php echo $this->status_badge( $item['status'] ); ?></td>
							<td><?php echo esc_html( $item['created_at'] ); ?></td>
							<td>
								<?php
									$delete_queue_url = wp_nonce_url(
										admin_url( 'admin-post.php?action=olama_msg_delete_queue_item&queue_id=' . absint( $item['id'] ) ),
										'olama_msg_delete_queue_item_' . $item['id']
									);
								?>
								<a href="<?php echo esc_url( $delete_queue_url ); ?>"
									class="button button-small button-link-delete"
									onclick="return confirm('<?php esc_attr_e( 'Delete this queue item? It will be removed from dispatch.', 'olama-messages' ); ?>');">
									<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
								</a>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $total_pages > 1 ) :
				$base_url = admin_url( 'admin.php?page=olama-messages-queue&campaign_id=' . $f_campaign_id . '&status=' . rawurlencode( $f_status ) );
			?>
			<div class="olama-msg-pagination">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<?php if ( $p === $paged ) : ?>
						<span class="olama-msg-page-current"><?php echo esc_html( $p ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( $base_url . '&paged=' . $p ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endif; ?>
				<?php endfor; ?>
			</div>
			<?php endif; ?>

			<?php endif; ?>
		</div>
		<?php
	}

	// ─── Page: Recipients Preview (Phase 1.5) ────────────────────────────────

	public function page_recipients() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}
        if ( ! empty($_GET['campaign_id']) ) { $this->modern->campaign_exclusions(absint($_GET['campaign_id'])); return; }

		$provider   = $this->plugin->provider();
		$core_ok    = $provider->is_core_available();
		$study_years = $core_ok ? $provider->get_available_study_years() : array();

		// Filters from GET.
		$f_study_year   = isset( $_GET['study_year'] )   ? sanitize_text_field( wp_unslash( $_GET['study_year'] ) )   : '';
		$f_family_id    = isset( $_GET['family_id'] )    ? sanitize_text_field( wp_unslash( $_GET['family_id'] ) )    : '';
		$f_class_name   = isset( $_GET['class_name'] )   ? sanitize_text_field( wp_unslash( $_GET['class_name'] ) )   : '';
		$f_section_name = isset( $_GET['section_name'] ) ? sanitize_text_field( wp_unslash( $_GET['section_name'] ) ) : '';
		$paged          = isset( $_GET['paged'] )         ? max( 1, absint( $_GET['paged'] ) )                         : 1;
		$per_page       = 25;
		$offset         = ( $paged - 1 ) * $per_page;

		$result = array( 'items' => array(), 'total' => 0, 'financial_available' => false, 'financial_warning' => null );
		if ( $core_ok ) {
			$result = $provider->get_recipients_preview( array(
				'study_year'   => $f_study_year,
				'family_id'    => $f_family_id,
				'class_name'   => $f_class_name,
				'section_name' => $f_section_name,
				'min_balance'  => isset( $_GET['min_balance'] ) ? sanitize_text_field( wp_unslash( $_GET['min_balance'] ) ) : '',
				'limit'        => $per_page,
				'offset'       => $offset,
			) );
		}

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-groups"></span>
				<?php esc_html_e( 'Recipients Preview', 'olama-messages' ); ?>
			</h1>

			<?php if ( ! $core_ok ) : ?>
				<div class="notice notice-error"><p>
					<?php esc_html_e( 'Olama Core is not active. Please activate the Olama Core plugin to load recipient data.', 'olama-messages' ); ?>
				</p></div>
			<?php else : ?>

				<?php if ( ! ( $result['financial_available'] ?? false ) ) : ?>
					<div class="notice notice-warning inline"><p>
						<strong><?php esc_html_e( 'Financial Data:', 'olama-messages' ); ?></strong>
						<?php echo esc_html( $result['financial_warning'] ?? Olama_Messages_Core_Provider::FINANCIAL_ADMIN_NOTICE ); ?>
						<br><em><?php esc_html_e( 'Balance and monthly due show N/A when financial data has not yet been synchronized into Olama Core.', 'olama-messages' ); ?></em>
					</p></div>
				<?php endif; ?>

				<!-- Filters -->
				<form method="get" class="olama-msg-filters" id="olama-msg-recipient-filters">
					<input type="hidden" name="page" value="olama-messages-recipients">

					<div class="olama-msg-filter-group">
						<label for="filter-study-year"><?php esc_html_e( 'Study Year', 'olama-messages' ); ?></label>
						<select id="filter-study-year" name="study_year">
							<option value=""><?php esc_html_e( '— All Years —', 'olama-messages' ); ?></option>
							<?php foreach ( $study_years as $yr ) : ?>
								<option value="<?php echo esc_attr( $yr ); ?>" <?php selected( $f_study_year, $yr ); ?>>
									<?php echo esc_html( $yr ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="olama-msg-filter-group">
						<label for="filter-family-id"><?php esc_html_e( 'Family ID', 'olama-messages' ); ?></label>
						<input type="text" id="filter-family-id" name="family_id" value="<?php echo esc_attr( $f_family_id ); ?>" placeholder="<?php esc_attr_e( 'e.g. 459', 'olama-messages' ); ?>">
					</div>

					<?php $f_min_bal = isset( $_GET['min_balance'] ) ? sanitize_text_field( wp_unslash( $_GET['min_balance'] ) ) : ''; ?>
					<div class="olama-msg-filter-group">
						<label for="filter-min-balance"><?php esc_html_e( 'Min Balance', 'olama-messages' ); ?></label>
						<input type="number" step="0.01" id="filter-min-balance" name="min_balance" value="<?php echo esc_attr( $f_min_bal ); ?>" placeholder="<?php esc_attr_e( 'e.g. 100', 'olama-messages' ); ?>" class="small-text">
					</div>

					<div class="olama-msg-filter-group">
						<label for="filter-class"><?php esc_html_e( 'Class', 'olama-messages' ); ?></label>
						<input type="text" id="filter-class" name="class_name" value="<?php echo esc_attr( $f_class_name ); ?>" placeholder="<?php esc_attr_e( 'Class name…', 'olama-messages' ); ?>">
					</div>

					<div class="olama-msg-filter-group">
						<label for="filter-section"><?php esc_html_e( 'Section', 'olama-messages' ); ?></label>
						<input type="text" id="filter-section" name="section_name" value="<?php echo esc_attr( $f_section_name ); ?>" placeholder="<?php esc_attr_e( 'Section…', 'olama-messages' ); ?>">
					</div>

					<div class="olama-msg-filter-actions">
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Filter', 'olama-messages' ); ?></button>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=olama-messages-recipients' ) ); ?>" class="button"><?php esc_html_e( 'Reset', 'olama-messages' ); ?></a>
					</div>
				</form>

				<p class="olama-msg-total-count">
					<?php printf(
						esc_html__( 'Total families: %d', 'olama-messages' ),
						(int) $result['total']
					); ?>
				</p>

				<?php if ( $result['items'] ) : ?>
				<div class="olama-msg-table-wrap">
					<table class="olama-msg-table widefat">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Family ID', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Sponsor / Parent', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Students', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Father Mobile', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Mother Mobile', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Balance', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Monthly Due', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Token', 'olama-messages' ); ?></th>
								<th><?php esc_html_e( 'Actions', 'olama-messages' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $result['items'] as $item ) :
								$family_id_val = esc_attr( $item['family_id'] );
								$gen_url = wp_nonce_url(
									admin_url( 'admin-post.php?action=olama_msg_generate_token&family_id=' . rawurlencode( $item['family_id'] ) . '&study_year=' . rawurlencode( $f_study_year ) ),
									'olama_msg_gen_' . $item['family_id']
								);
							?>
							<tr>
								<td><code><?php echo esc_html( $item['family_id'] ); ?></code></td>
								<td><?php echo esc_html( $item['sponsor_name'] ); ?></td>
								<td>
									<?php if ( $item['students'] ) : ?>
										<ul class="olama-msg-student-list">
											<?php foreach ( $item['students'] as $s ) : ?>
												<li><?php echo esc_html( $s ); ?></li>
											<?php endforeach; ?>
										</ul>
									<?php else : ?>
										<span class="olama-msg-muted">—</span>
									<?php endif; ?>
								</td>
								<td><code><?php echo esc_html( $item['father_mobile'] ?: '—' ); ?></code></td>
								<td><code><?php echo esc_html( $item['mother_mobile'] ?: '—' ); ?></code></td>
								<td>
									<?php if ( ( $item['financial_available'] ?? false ) && $item['balance'] !== null ) : ?>
										<?php echo esc_html( number_format( (float) $item['balance'], 3 ) ); ?> JOD
									<?php else : ?>
										<span class="olama-msg-unavailable" title="<?php esc_attr_e( 'Financial data not available yet', 'olama-messages' ); ?>"><?php esc_html_e( 'N/A', 'olama-messages' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( ( $item['financial_available'] ?? false ) && $item['monthly_due'] !== null ) : ?>
										<?php echo esc_html( number_format( (float) $item['monthly_due'], 3 ) ); ?> JOD
									<?php else : ?>
										<span class="olama-msg-unavailable" title="<?php esc_attr_e( 'Financial data not available yet', 'olama-messages' ); ?>"><?php esc_html_e( 'N/A', 'olama-messages' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php
									// Check if this family has any active token, scoped by study year if selected.
									global $wpdb;
									$tok_table   = $wpdb->prefix . 'olama_msg_tokens';
									$family_int  = absint( $item['family_id'] );
									
									$active_tok_query = 'SELECT COUNT(*) FROM `' . esc_sql( $tok_table ) . '`
										 WHERE family_id = %d AND revoked_at IS NULL AND (expires_at IS NULL OR expires_at > %s)';
									$active_tok_args = array( $family_int, current_time( 'mysql' ) );

									if ( $f_study_year !== '' ) {
										$active_tok_query .= ' AND study_year = %s';
										$active_tok_args[] = $f_study_year;
									}

									$active_tok = $family_int ? $wpdb->get_var( $wpdb->prepare(
										$active_tok_query,
										$active_tok_args
									) ) : 0;
									?>
									<?php if ( $active_tok > 0 ) : ?>
										<?php echo $this->status_badge( 'active' ); ?>
									<?php else : ?>
										<span class="olama-msg-muted"><?php esc_html_e( 'None', 'olama-messages' ); ?></span>
									<?php endif; ?>
								</td>
								<td class="olama-msg-actions">
									<a href="<?php echo esc_url( $gen_url ); ?>" class="button button-small">
										<?php esc_html_e( 'Generate Token', 'olama-messages' ); ?>
									</a>
									<button
										type="button"
										class="button button-small olama-msg-preview-sms-btn"
										data-family-id="<?php echo esc_attr( $item['family_id'] ); ?>"
										data-oracle-id="<?php echo esc_attr( $item['oracle_family_id'] ?? $item['family_id'] ); ?>"
										data-sponsor="<?php echo esc_attr( $item['sponsor_name'] ); ?>"
										data-students="<?php echo esc_attr( implode( '، ', $item['students'] ) ); ?>"
										data-financial-available="<?php echo ! empty( $item['financial_available'] ) ? '1' : '0'; ?>"
										data-balance="<?php echo esc_attr( $item['balance'] ?? '' ); ?>"
										data-monthly-due="<?php echo esc_attr( $item['monthly_due'] ?? '' ); ?>"
										data-study-year="<?php echo esc_attr( $f_study_year ); ?>"
									>
										<?php esc_html_e( 'SMS Template Preview', 'olama-messages' ); ?>
									</button>
								</td>
							</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>

				<?php
				// Pagination.
				$total_pages = (int) ceil( $result['total'] / $per_page );
				if ( $total_pages > 1 ) :
					$base_url = admin_url( 'admin.php?page=olama-messages-recipients&study_year=' . rawurlencode( $f_study_year ) . '&family_id=' . rawurlencode( $f_family_id ) . '&class_name=' . rawurlencode( $f_class_name ) . '&section_name=' . rawurlencode( $f_section_name ) );
				?>
				<div class="olama-msg-pagination">
					<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
						<?php if ( $p === $paged ) : ?>
							<span class="olama-msg-page-current"><?php echo esc_html( $p ); ?></span>
						<?php else : ?>
							<a href="<?php echo esc_url( $base_url . '&paged=' . $p ); ?>"><?php echo esc_html( $p ); ?></a>
						<?php endif; ?>
					<?php endfor; ?>
				</div>
				<?php endif; ?>

				<?php else : ?>
					<div class="olama-msg-empty">
						<?php esc_html_e( 'No recipients found matching your filters. If the list is empty, ensure Olama Core has synced data from Oracle.', 'olama-messages' ); ?>
					</div>
				<?php endif; ?>

			<?php endif; /* $core_ok */ ?>
		</div>

		<!-- SMS Preview Modal -->
		<div id="olama-msg-sms-modal" class="olama-msg-modal" style="display:none;" role="dialog" aria-modal="true" aria-labelledby="olama-msg-sms-modal-title">
			<div class="olama-msg-modal__backdrop"></div>
			<div class="olama-msg-modal__box">
				<button class="olama-msg-modal__close" id="olama-msg-sms-modal-close" aria-label="Close">&times;</button>
				<h2 id="olama-msg-sms-modal-title"><?php esc_html_e( 'SMS Template Preview', 'olama-messages' ); ?></h2>
				<div class="olama-msg-sms-bubble" id="olama-msg-sms-text" dir="rtl"></div>
				<div class="olama-msg-sms-meta">
					<span id="olama-msg-sms-chars"></span>
					<span id="olama-msg-sms-parts"></span>
				</div>
			</div>
		</div>
		<?php
	}

	// ─── Page: Payment Report Links (Tokens) ─────────────────────────────────

	public function page_tokens() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$tokens_svc   = $this->plugin->tokens();
		$campaign_svc = $this->plugin->campaigns();
		$paged        = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$per_page     = isset( $_GET['per_page'] ) ? max( 10, min( 100, absint( $_GET['per_page'] ) ) ) : 25;
		$offset       = ( $paged - 1 ) * $per_page;
		$f_campaign_id = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
		$f_view_state  = isset( $_GET['view_state'] ) ? sanitize_text_field( wp_unslash( $_GET['view_state'] ) ) : '';
		$tokens_args  = array( 'limit' => $per_page, 'offset' => $offset );
		if ( $f_campaign_id ) {
			$tokens_args['campaign_id'] = $f_campaign_id;
		}
		if ( 'viewed' === $f_view_state ) {
			$tokens_args['viewed_only'] = 1;
		} elseif ( 'not_viewed' === $f_view_state ) {
			$tokens_args['not_viewed_only'] = 1;
		}
		$total        = $tokens_svc->count_tokens( $tokens_args );
		$tokens       = $tokens_svc->get_tokens_list( $tokens_args );
		$total_pages = (int) ceil( $total / $per_page );
		$campaigns    = $campaign_svc->list_campaigns( array( 'limit' => 200, 'offset' => 0, 'orderby' => 'created_at', 'order' => 'DESC' ) );

		// Lookup provider for family names.
		$provider = $this->plugin->provider();
		$core_ok  = $provider->is_core_available();

		$this->print_flash();

		$new_token_id  = isset( $_GET['new_token_id'] ) ? absint( $_GET['new_token_id'] ) : 0;
		$new_token_url = '';
		if ( $new_token_id ) {
			$transient_key = 'olama_msg_new_token_' . get_current_user_id() . '_' . $new_token_id;
			$new_token_url = get_transient( $transient_key );
			if ( $new_token_url ) {
				delete_transient( $transient_key );
			}
		}
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-admin-links"></span>
				<?php esc_html_e( 'Payment Report Links', 'olama-messages' ); ?>
			</h1>

			<div style="display:flex; flex-wrap:wrap; gap:12px; align-items:center; margin: 0 0 14px 0;">
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex; flex-wrap:wrap; gap:10px; align-items:center;">
					<input type="hidden" name="page" value="olama-messages-tokens">
					<label for="olama-msg-campaign-filter"><strong><?php esc_html_e( 'Campaign', 'olama-messages' ); ?></strong></label>
					<select id="olama-msg-campaign-filter" name="campaign_id">
						<option value="0"><?php esc_html_e( 'All campaigns', 'olama-messages' ); ?></option>
						<?php foreach ( $campaigns as $camp ) : ?>
							<option value="<?php echo esc_attr( $camp['id'] ); ?>" <?php selected( $f_campaign_id, (int) $camp['id'] ); ?>>
								<?php echo esc_html( $camp['title'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<label for="olama-msg-per-page"><strong><?php esc_html_e( 'Per page', 'olama-messages' ); ?></strong></label>
					<select id="olama-msg-per-page" name="per_page">
						<?php foreach ( array( 10, 25, 50, 100 ) as $n ) : ?>
							<option value="<?php echo esc_attr( $n ); ?>" <?php selected( $per_page, $n ); ?>><?php echo esc_html( $n ); ?></option>
						<?php endforeach; ?>
					</select>
					<label for="olama-msg-view-state"><strong><?php esc_html_e( 'View state', 'olama-messages' ); ?></strong></label>
					<select id="olama-msg-view-state" name="view_state">
						<option value=""><?php esc_html_e( 'All', 'olama-messages' ); ?></option>
						<option value="viewed" <?php selected( $f_view_state, 'viewed' ); ?>><?php esc_html_e( 'Viewed', 'olama-messages' ); ?></option>
						<option value="not_viewed" <?php selected( $f_view_state, 'not_viewed' ); ?>><?php esc_html_e( 'Not viewed', 'olama-messages' ); ?></option>
					</select>
					<button type="submit" class="button"><?php esc_html_e( 'Filter', 'olama-messages' ); ?></button>
				</form>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php esc_attr_e( 'Clear all active payment report links? This will revoke them.', 'olama-messages' ); ?>');">
					<input type="hidden" name="action" value="olama_msg_clear_all_tokens">
					<?php wp_nonce_field( 'olama_msg_clear_all_tokens', 'olama_msg_clear_all_tokens_nonce' ); ?>
					<button type="submit" class="button button-link-delete"><?php esc_html_e( 'Delete All Links', 'olama-messages' ); ?></button>
				</form>
			</div>

			<div class="olama-msg-new-token-box" style="margin-bottom:16px;">
				<h3><?php esc_html_e( 'Generate a manual family link', 'olama-messages' ); ?></h3>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:flex; flex-wrap:wrap; gap:10px; align-items:end;">
					<input type="hidden" name="action" value="olama_msg_generate_manual_token">
					<?php wp_nonce_field( 'olama_msg_generate_manual_token', 'olama_msg_generate_manual_token_nonce' ); ?>
					<p style="margin:0;">
						<label for="olama-msg-manual-family"><strong><?php esc_html_e( 'Family ID', 'olama-messages' ); ?></strong></label><br>
						<input type="number" id="olama-msg-manual-family" name="family_id" min="1" required>
					</p>
					<p style="margin:0;">
						<label for="olama-msg-manual-study"><strong><?php esc_html_e( 'Study Year', 'olama-messages' ); ?></strong></label><br>
						<input type="text" id="olama-msg-manual-study" name="study_year" placeholder="2026-2027">
					</p>
					<p style="margin:0;">
						<label for="olama-msg-manual-campaign"><strong><?php esc_html_e( 'Campaign', 'olama-messages' ); ?></strong></label><br>
						<select id="olama-msg-manual-campaign" name="campaign_id">
							<option value="0"><?php esc_html_e( 'Manual', 'olama-messages' ); ?></option>
							<?php foreach ( $campaigns as $camp ) : ?>
								<option value="<?php echo esc_attr( $camp['id'] ); ?>"><?php echo esc_html( $camp['title'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Generate Manual Link', 'olama-messages' ); ?></button>
				</form>
			</div>

			<?php if ( $new_token_url ) : ?>
			<div class="olama-msg-new-token-box" id="olama-msg-new-token-box">
				<h3><?php esc_html_e( '⚠ Save this link now — it is shown once only!', 'olama-messages' ); ?></h3>
				<div class="olama-msg-token-url-row">
					<input type="text" id="olama-msg-new-token-url" value="<?php echo esc_url( $new_token_url ); ?>" readonly class="olama-msg-token-url-input">
					<button type="button" class="button button-primary" id="olama-msg-copy-new-url" data-clipboard="olama-msg-new-token-url">
						<?php esc_html_e( 'Copy Link', 'olama-messages' ); ?>
					</button>
				</div>
				<p class="olama-msg-muted"><?php esc_html_e( 'The raw token is not stored in the database. This link is shown once only. If you lose this link, you must regenerate a new one.', 'olama-messages' ); ?></p>
			</div>
			<?php endif; ?>

			<?php if ( ! $tokens ) : ?>
				<div class="olama-msg-empty">
					<?php esc_html_e( 'No tokens generated yet. Use the Recipients Preview page to generate tokens for families.', 'olama-messages' ); ?>
				</div>
			<?php else : ?>

			<div class="olama-msg-table-wrap">
				<table class="olama-msg-table widefat">
					<thead>
						<tr>
							<th><?php esc_html_e( 'ID', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Family ID', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Prefix', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Study Year', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Campaign', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Source', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Created', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Expires', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Views', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Last Viewed', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Status', 'olama-messages' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'olama-messages' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $tokens as $tok ) :
							$status     = $tokens_svc->get_token_status( $tok );
							$revoke_url = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_revoke_token&token_id=' . absint( $tok['id'] ) ),
								'olama_msg_revoke_' . $tok['id']
							);
							$regen_url  = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_generate_token&family_id=' . rawurlencode( $tok['family_id'] ) . '&study_year=' . rawurlencode( $tok['study_year'] ?? '' ) ),
								'olama_msg_gen_' . $tok['family_id']
							);
							$delete_url = wp_nonce_url(
								admin_url( 'admin-post.php?action=olama_msg_delete_token&token_id=' . absint( $tok['id'] ) ),
								'olama_msg_delete_token_' . $tok['id']
							);
						?>
						<tr>
							<td><?php echo esc_html( $tok['id'] ); ?></td>
							<td><code><?php echo esc_html( $tok['family_id'] ); ?></code></td>
							<td><code class="olama-msg-prefix"><?php echo esc_html( $tok['token_prefix'] ); ?>…</code></td>
							<td><?php echo esc_html( $tok['study_year'] ?: '—' ); ?></td>
							<td><?php echo esc_html( $tok['campaign_title'] ?? '—' ); ?></td>
							<td><?php echo esc_html( $tok['generated_source'] ?? 'campaign' ); ?></td>
							<td><?php echo esc_html( $tok['created_at'] ); ?></td>
							<td><?php echo esc_html( $tok['expires_at'] ?: '—' ); ?></td>
							<td><?php echo esc_html( $tok['view_count'] ); ?></td>
							<td><?php echo esc_html( $tok['last_viewed_at'] ?: '—' ); ?></td>
							<td><?php echo $this->status_badge( $status ); ?></td>
							<td class="olama-msg-actions">
								<?php if ( 'active' === $status ) : ?>
									<a href="<?php echo esc_url( $revoke_url ); ?>"
										class="button button-small button-link-delete"
										onclick="return confirm('<?php esc_attr_e( 'Revoke this token? It will immediately stop working.', 'olama-messages' ); ?>');">
										<?php esc_html_e( 'Revoke', 'olama-messages' ); ?>
									</a>
								<?php endif; ?>
								<a href="<?php echo esc_url( $regen_url ); ?>" class="button button-small">
									<?php esc_html_e( 'Regenerate', 'olama-messages' ); ?>
								</a>
								<a href="<?php echo esc_url( $delete_url ); ?>"
									class="button button-small button-link-delete"
									onclick="return confirm('<?php esc_attr_e( 'Delete this token permanently? This cannot be undone.', 'olama-messages' ); ?>');">
									<?php esc_html_e( 'Delete', 'olama-messages' ); ?>
								</a>
							</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>

			<?php if ( $total_pages > 1 ) :
				$base_url = admin_url( 'admin.php?page=olama-messages-tokens' );
				if ( $f_campaign_id ) {
					$base_url .= '&campaign_id=' . $f_campaign_id;
				}
				$base_url .= '&per_page=' . $per_page;
			?>
			<div class="olama-msg-pagination">
				<?php for ( $p = 1; $p <= $total_pages; $p++ ) : ?>
					<?php if ( $p === $paged ) : ?>
						<span class="olama-msg-page-current"><?php echo esc_html( $p ); ?></span>
					<?php else : ?>
						<a href="<?php echo esc_url( $base_url . '&paged=' . $p ); ?>"><?php echo esc_html( $p ); ?></a>
					<?php endif; ?>
				<?php endfor; ?>
			</div>
			<?php endif; ?>

			<?php endif; ?>
		</div>
		<?php
	}

	// ─── Page: Settings ──────────────────────────────────────────────────────

	public function page_settings() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$this->print_flash();
		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-admin-settings"></span>
				<?php esc_html_e( 'Olama Messages — Settings', 'olama-messages' ); ?>
			</h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="olama_msg_save_settings">
				<?php wp_nonce_field( 'olama_msg_save_settings', 'olama_msg_settings_nonce' ); ?>

				<table class="form-table" role="presentation">
					<tbody>
						<tr>
							<th scope="row">
								<label for="olama_msg_school_name"><?php esc_html_e( 'School Display Name', 'olama-messages' ); ?></label>
							</th>
							<td>
								<input type="text" id="olama_msg_school_name" name="olama_msg_school_name"
									value="<?php echo esc_attr( get_option( 'olama_msg_school_name', '' ) ); ?>"
									class="regular-text"
									placeholder="<?php esc_attr_e( 'e.g. أكاديمية علماء المستقبل', 'olama-messages' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="olama_msg_contact_phone"><?php esc_html_e( 'Report Contact Phone', 'olama-messages' ); ?></label>
							</th>
							<td>
								<input type="text" id="olama_msg_contact_phone" name="olama_msg_contact_phone"
									value="<?php echo esc_attr( get_option( 'olama_msg_contact_phone', '' ) ); ?>"
									class="regular-text"
									placeholder="<?php esc_attr_e( 'e.g. 0799999999', 'olama-messages' ); ?>">
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="olama_msg_payment_instructions"><?php esc_html_e( 'Payment Instructions', 'olama-messages' ); ?></label>
							</th>
							<td>
								<textarea id="olama_msg_payment_instructions" name="olama_msg_payment_instructions"
									rows="5" class="large-text"><?php echo esc_textarea( get_option( 'olama_msg_payment_instructions', '' ) ); ?></textarea>
								<p class="description"><?php esc_html_e( 'Shown on the public payment report page.', 'olama-messages' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="olama_msg_token_expiry_days"><?php esc_html_e( 'Default Token Expiry (days)', 'olama-messages' ); ?></label>
							</th>
							<td>
								<input type="number" id="olama_msg_token_expiry_days" name="olama_msg_token_expiry_days"
									value="<?php echo esc_attr( get_option( 'olama_msg_token_expiry_days', 30 ) ); ?>"
									min="0" max="3650" class="small-text">
								<p class="description"><?php esc_html_e( 'Set to 0 for no expiry.', 'olama-messages' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row">
								<label for="olama_msg_default_study_year"><?php esc_html_e( 'Active Study Year (Olama Core)', 'olama-messages' ); ?></label>
							</th>
							<td>
								<?php
								$years = $this->plugin->provider()->get_available_study_years();
								$saved = $this->plugin->provider()->get_current_study_year();
								?>
								<?php if ( $years ) : ?>
									<select id="olama_msg_default_study_year" disabled>
										<option value=""><?php esc_html_e( '— None —', 'olama-messages' ); ?></option>
										<?php foreach ( $years as $yr ) : ?>
											<option value="<?php echo esc_attr( $yr ); ?>" <?php selected( $saved, $yr ); ?>>
												<?php echo esc_html( $yr ); ?>
											</option>
										<?php endforeach; ?>
									</select>
								<?php else : ?>
									<input type="text" id="olama_msg_default_study_year" disabled readonly
										value="<?php echo esc_attr( $saved ); ?>"
										class="regular-text"
										placeholder="<?php esc_attr_e( 'e.g. 2025/2026', 'olama-messages' ); ?>">
								<?php endif; ?>
							</td>
						</tr>
					</tbody>
				</table>

				<?php submit_button( __( 'Save Settings', 'olama-messages' ) ); ?>
			</form>
		</div>
		<?php
	}

	// ─── Handlers: POST actions ───────────────────────────────────────────────

	/** Handle template save/update POST. */
	public function handle_save_template() {
        $this->require_workspace('templates');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_save_template', 'olama_msg_template_nonce' );

		$template_svc = $this->plugin->templates();
		$template_id  = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;

		$data = array(
			'name'       => sanitize_text_field( wp_unslash( $_POST['name'] ?? '' ) ),
			'channel'    => 'sms',
			'body'       => sanitize_textarea_field( wp_unslash( $_POST['body'] ?? '' ) ),
			'is_default' => isset( $_POST['is_default'] ) ? 1 : 0,
			'is_active'  => isset( $_POST['is_active'] ) ? 1 : 0,
		);

		// Warn on unknown placeholders.
		$val_res = $template_svc->validate_template_body( $data['body'] );
		$warning_suffix = '';
		if ( ! empty( $val_res['warnings'] ) ) {
			$warning_suffix = ' ' . __( 'Warning: Unknown placeholders were found.', 'olama-messages' );
		}

		if ( $template_id > 0 ) {
			$ok = $template_svc->update_template( $template_id, $data );
			if ( $ok ) {
				$this->set_flash( __( 'Template updated successfully.', 'olama-messages' ) . $warning_suffix, 'success' );
			} else {
				$this->set_flash( __( 'Failed to update template.', 'olama-messages' ), 'error' );
			}
		} else {
			$new_id = $template_svc->create_template( $data );
			if ( $new_id ) {
				$this->set_flash( __( 'Template created successfully.', 'olama-messages' ) . $warning_suffix, 'success' );
			} else {
				$this->set_flash( __( 'Failed to create template.', 'olama-messages' ), 'error' );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-templates' ) );
		exit;
	}

	/** Handle template deletion POST. */
	public function handle_delete_template() {
        $this->require_workspace('templates');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$template_id = isset( $_GET['template_id'] ) ? absint( $_GET['template_id'] ) : 0;
		if ( ! $template_id ) {
			wp_die( esc_html__( 'Missing template ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_del_tpl_' . $template_id );

		$template_svc = $this->plugin->templates();
		$tpl = $template_svc->get_template( $template_id );

		if ( ! $tpl ) {
			$this->set_flash( __( 'Template not found.', 'olama-messages' ), 'error' );
		} elseif ( $tpl['is_default'] ) {
			$this->set_flash( __( 'Cannot delete the default template.', 'olama-messages' ), 'error' );
		} else {
			global $wpdb;
			$result = $wpdb->delete( $wpdb->prefix . 'olama_msg_templates', array( 'id' => $template_id ) );
			if ( false !== $result ) {
				$this->set_flash( __( 'Template deleted successfully.', 'olama-messages' ), 'success' );
			} else {
				$this->set_flash( __( 'Failed to delete template.', 'olama-messages' ), 'error' );
			}
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-templates' ) );
		exit;
	}

	/** Handle campaign save/update. */
	public function handle_save_campaign() {
        $this->require_workspace('new_campaign');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_save_campaign', 'olama_msg_campaign_nonce' );

		$campaign_svc = $this->plugin->campaigns();
		$campaign_id  = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		$campaign_action = sanitize_key( wp_unslash( $_POST['campaign_action'] ?? 'save' ) );
		if ( ! in_array( $campaign_action, array( 'save', 'prepare' ), true ) ) {
			$campaign_action = 'save';
		}

		$data = array(
			'title'                   => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
			'study_year'              => sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) ),
			'template_id'             => isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : null,
			'target_type'             => sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ),
			'recipient_policy'        => sanitize_text_field( wp_unslash( $_POST['recipient_policy'] ?? 'father_first' ) ),
			'min_balance'             => in_array( sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ), array( 'collection' ), true ) && isset( $_POST['min_balance'] ) && $_POST['min_balance'] !== '' ? floatval( $_POST['min_balance'] ) : null,
			'exclude_credit_balances' => in_array( sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ), array( 'collection' ), true ) && isset( $_POST['exclude_credit_balances'] ) ? 1 : 0,
			'exclude_zero_balances'   => in_array( sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ), array( 'collection' ), true ) && isset( $_POST['exclude_zero_balances'] ) ? 1 : 0,
			'filters_json'            => array(
				'recipient_overrides' => $this->sanitize_recipient_overrides( wp_unslash( $_POST['recipient_overrides'] ?? '{}' ) ),
				'class_name'          => sanitize_text_field( wp_unslash( $_POST['class_name'] ?? '' ) ),
				'section_name'        => sanitize_text_field( wp_unslash( $_POST['section_name'] ?? '' ) ),
				'class_id'            => absint( $_POST['class_id'] ?? 0 ),
				'section_id'          => absint( $_POST['section_id'] ?? 0 ),
				'departure_bus'       => sanitize_text_field( wp_unslash( $_POST['departure_bus'] ?? '' ) ),
				'arrival_bus'         => sanitize_text_field( wp_unslash( $_POST['arrival_bus'] ?? '' ) ),
				'bus_name'            => sanitize_text_field( wp_unslash( $_POST['bus_name'] ?? '' ) ),
				'round_name'          => sanitize_text_field( wp_unslash( $_POST['round_name'] ?? '' ) ),
			),
		);

		try {
			$saved_campaign_id = $campaign_id;
			if ( $campaign_id > 0 ) {
				$ok = $campaign_svc->update_campaign( $campaign_id, $data );
				if ( $ok ) {
					$this->set_flash( __( 'Campaign draft updated successfully.', 'olama-messages' ), 'success' );
				} else {
					$saved_campaign_id = 0;
					$this->set_flash( __( 'Failed to update campaign draft.', 'olama-messages' ), 'error' );
				}
			} else {
				$new_id = $campaign_svc->create_campaign( $data );
				if ( $new_id ) {
					$saved_campaign_id = $new_id;
					$this->set_flash( __( 'Campaign draft created successfully.', 'olama-messages' ), 'success' );
				} else {
					$this->set_flash( __( 'Failed to create campaign draft.', 'olama-messages' ), 'error' );
				}
			}

			if ( $saved_campaign_id && 'prepare' === $campaign_action ) {
				$prepared = $campaign_svc->prepare_campaign( $saved_campaign_id );
				$this->set_flash(
					sprintf(
						__( 'Campaign prepared: %1$d messages ready; %2$d recipients excluded.', 'olama-messages' ),
						$prepared['total_prepared'],
						$prepared['total_excluded']
					),
					'success'
				);

				wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $saved_campaign_id . '&step=5' ) );
				exit;
			}
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaigns' ) );
		exit;
	}

	/** Handle campaign deletion. */
	public function handle_delete_campaign() {
        $this->require_workspace('campaigns');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_REQUEST['campaign_id'] ) ? absint( $_REQUEST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_delete_' . $campaign_id );

		try {
			$ok = $this->plugin->campaigns()->delete_campaign( $campaign_id );
			if ( $ok ) {
				$this->set_flash( __( 'Campaign deleted successfully.', 'olama-messages' ), 'success' );
			} else {
				$this->set_flash( __( 'Failed to delete campaign.', 'olama-messages' ), 'error' );
			}
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaigns' ) );
		exit;
	}

	/** Archive a completed campaign without deleting its delivery records. */
	public function handle_archive_campaign() {
        $this->require_workspace('campaigns');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}
		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}
		check_admin_referer( 'olama_msg_archive_' . $campaign_id );
		try {
			$this->plugin->campaigns()->archive_campaign( $campaign_id );
			$this->set_flash( __( 'Campaign archived. Its delivery history has been retained.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}
		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaigns' ) );
		exit;
	}

	/** Handle campaign preparation. */
	public function handle_prepare_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_prepare_' . $campaign_id );

		try {
			$res = $this->plugin->campaigns()->prepare_campaign( $campaign_id );
			if ( $res['success'] ) {
				$this->set_flash( sprintf(
					/* translators: 1: total candidates, 2: total prepared in queue */
					__( 'Campaign prepared successfully! Evaluated %1$d families; generated %2$d messages in prepared queue.', 'olama-messages' ),
					$res['total_candidates'],
					$res['total_prepared']
				), 'success' );
			} else {
				$this->set_flash( __( 'Failed to prepare campaign.', 'olama-messages' ), 'error' );
			}
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $campaign_id . '&step=5' ) );
		exit;
	}

	/** Handle campaign reset to draft. */
	public function handle_reset_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_reset_' . $campaign_id );

		try {
			$ok = $this->plugin->campaigns()->reset_campaign_to_draft( $campaign_id );
			if ( $ok ) {
				$this->set_flash( __( 'Campaign reset to draft. Prepared snapshots and queue records have been deleted.', 'olama-messages' ), 'success' );
			} else {
				$this->set_flash( __( 'Failed to reset campaign.', 'olama-messages' ), 'error' );
			}
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		$redirect_step = absint( $_POST['redirect_step'] ?? 0 );
		$redirect_url  = 4 === $redirect_step
			? admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $campaign_id . '&step=4' )
			: admin_url( 'admin.php?page=olama-messages-campaigns' );
		wp_safe_redirect( $redirect_url );
		exit;
	}

	/** Handle campaign cancellation. */
	public function handle_cancel_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_cancel_' . $campaign_id );

		try {
			$ok = $this->plugin->campaigns()->cancel_campaign( $campaign_id );
			if ( $ok ) {
				$this->set_flash( __( 'Campaign and queue records marked as cancelled. Snapshots preserved for audit.', 'olama-messages' ), 'success' );
			} else {
				$this->set_flash( __( 'Failed to cancel campaign.', 'olama-messages' ), 'error' );
			}
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaigns' ) );
		exit;
	}

	// ─── Phase 4 Run 4B: Campaign Sending Lifecycle Handlers ────────────────

	/** Handle Start Campaign POST. */
	public function handle_start_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_start_' . $campaign_id );

		try {
			$confirmation = sanitize_text_field( wp_unslash( $_POST['confirmation'] ?? '' ) );
			$this->plugin->campaigns()->authorize_campaign_sending( $campaign_id, $confirmation );
			$this->set_flash( __( 'Campaign started. The sending agent will begin dispatching SMS messages shortly.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaign-progress&campaign_id=' . $campaign_id ) );
		exit;
	}

	/** Handle Pause Campaign POST. */

    public function handle_review_sms() {
        $this->require_workspace('delivery');
        if ( ! current_user_can( 'olama_access_messages' ) ) { wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) ); }
        $queue_id = absint( $_POST['queue_id'] ?? 0 );
        check_admin_referer( 'olama_msg_review_' . $queue_id );
        try {
            if ( empty( $_POST['checked_phone'] ) ) { throw new Exception( 'Check the phone message history before resolving this outcome.' ); }
            $campaign_id = $this->plugin->dispatcher()->resolve_unknown( $queue_id, sanitize_key( $_POST['resolution'] ?? '' ) );
            $this->set_flash( __( 'SMS outcome reviewed.', 'olama-messages' ), 'success' );
        } catch ( Throwable $error ) {
            $this->set_flash( $error->getMessage(), 'error' );
            $campaign_id = absint( $_POST['campaign_id'] ?? 0 );
        }
        wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaign-progress&campaign_id=' . $campaign_id ) );
        exit;
    }
    private function render_unknown_sms_reviews( $campaign_id ) {
        global $wpdb;
        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT id, phone_e164 FROM {$wpdb->prefix}olama_msg_queue WHERE campaign_id=%d AND status='unknown' ORDER BY id LIMIT 100", $campaign_id ), ARRAY_A );
        if ( ! $rows ) { return; }
        echo '<div class="notice notice-warning"><p>' . esc_html__( 'These SMS outcomes are unknown. Check the phone message history. Retry only if you confirm the message was not submitted; retrying an already submitted message can send a duplicate.', 'olama-messages' ) . '</p>';
        foreach ( $rows as $row ) {
            echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin:12px 0">';
            echo '<input type="hidden" name="action" value="olama_msg_review_sms"><input type="hidden" name="queue_id" value="' . absint( $row['id'] ) . '"><input type="hidden" name="campaign_id" value="' . absint( $campaign_id ) . '">';
            wp_nonce_field( 'olama_msg_review_' . $row['id'] );
            echo '<strong>#' . absint( $row['id'] ) . ' <bdi>' . esc_html( $row['phone_e164'] ) . '</bdi></strong> ';
            echo '<label><input type="checkbox" name="checked_phone" value="1" required> ' . esc_html__( 'I checked the phone history', 'olama-messages' ) . '</label> ';
            echo '<button class="button" name="resolution" value="submitted">' . esc_html__( 'Mark submitted', 'olama-messages' ) . '</button> ';
            echo '<button class="button" name="resolution" value="retry">' . esc_html__( 'Confirmed not submitted — retry', 'olama-messages' ) . '</button> ';
            echo '<button class="button" name="resolution" value="failed">' . esc_html__( 'Mark failed', 'olama-messages' ) . '</button></form>';
        }
        echo '</div>';
    }

	public function handle_pause_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_pause_' . $campaign_id );

		try {
			$this->plugin->campaigns()->pause_campaign_sending( $campaign_id );
			$this->set_flash( __( 'Campaign paused. The active SMS may finish; no new messages will be reserved.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaign-progress&campaign_id=' . $campaign_id ) );
		exit;
	}

	/** Handle Resume Campaign POST. */
	public function handle_resume_campaign() {
        $this->require_workspace('campaigns');
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			wp_die( esc_html__( 'This action requires POST.', 'olama-messages' ), 405 );
		}
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : 0;
		if ( ! $campaign_id ) {
			wp_die( esc_html__( 'Missing campaign ID.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_resume_' . $campaign_id );

		try {
			$this->plugin->campaigns()->resume_campaign_sending( $campaign_id );
			$this->set_flash( __( 'Campaign resumed. The sending agent will continue dispatching SMS messages.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-campaign-progress&campaign_id=' . $campaign_id ) );
		exit;
	}

	/** Handle token generation POST. */
	public function handle_generate_token() {
        $this->require_workspace('tokens');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$family_id  = isset( $_GET['family_id'] )  ? sanitize_text_field( wp_unslash( $_GET['family_id'] ) )  : '';
		$study_year = isset( $_GET['study_year'] )  ? sanitize_text_field( wp_unslash( $_GET['study_year'] ) ) : '';
		$campaign_id = isset( $_GET['campaign_id'] ) ? absint( $_GET['campaign_id'] ) : 0;
		$generated_source = ( isset( $_GET['source'] ) && 'manual' === sanitize_text_field( wp_unslash( $_GET['source'] ) ) ) ? 'manual' : 'campaign';

		if ( ! $family_id ) {
			wp_die( esc_html__( 'Missing family_id.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_gen_' . $family_id );

		try {
			$result = $this->plugin->tokens()->generate_token( $family_id, $study_year, array(
				'campaign_id'      => $campaign_id ?: null,
				'generated_source' => $generated_source,
			) );
			$short_data = $this->plugin->short_links()->get_or_create_for_family_token(
				$result['token_id'],
				absint( $family_id ),
				$study_year
			);

			// Store the compact first-party URL in a short-lived transient (10 min).
			$token_id      = $result['token_id'];
			$transient_key = 'olama_msg_new_token_' . get_current_user_id() . '_' . $token_id;
			set_transient( $transient_key, $short_data['short_url'], 10 * MINUTE_IN_SECONDS );

			$redirect = admin_url(
				'admin.php?page=olama-messages-tokens&new_token_id=' . $token_id
			);
			$this->set_flash( sprintf(
				/* translators: %s: family ID */
				__( 'Token generated for family %s. Copy the short link now — it is shown once only. If lost, you must regenerate a new one.', 'olama-messages' ),
				esc_html( $family_id )
			), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
			$redirect = admin_url( 'admin.php?page=olama-messages-recipients' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/** Handle manual token generation POST. */
	public function handle_generate_manual_token() {
        $this->require_workspace('tokens');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_generate_manual_token', 'olama_msg_generate_manual_token_nonce' );

		$family_id  = isset( $_POST['family_id'] ) ? absint( wp_unslash( $_POST['family_id'] ) ) : 0;
		$study_year = isset( $_POST['study_year'] ) ? sanitize_text_field( wp_unslash( $_POST['study_year'] ) ) : '';
		$campaign_id = isset( $_POST['campaign_id'] ) ? absint( wp_unslash( $_POST['campaign_id'] ) ) : 0;

		if ( ! $family_id ) {
			$this->set_flash( __( 'Missing family_id.', 'olama-messages' ), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-tokens' ) );
			exit;
		}

		try {
			$result = $this->plugin->tokens()->generate_token( $family_id, $study_year, array(
				'campaign_id'      => $campaign_id ?: null,
				'generated_source' => 'manual',
			) );
			$short_data = $this->plugin->short_links()->get_or_create_for_family_token(
				$result['token_id'],
				$family_id,
				$study_year
			);
			$transient_key = 'olama_msg_new_token_' . get_current_user_id() . '_' . $result['token_id'];
			set_transient( $transient_key, $short_data['short_url'], 10 * MINUTE_IN_SECONDS );
			$this->set_flash( sprintf( __( 'Manual link generated for family %s.', 'olama-messages' ), esc_html( $family_id ) ), 'success' );
			$redirect = admin_url( 'admin.php?page=olama-messages-tokens&new_token_id=' . $result['token_id'] );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
			$redirect = admin_url( 'admin.php?page=olama-messages-tokens' );
		}

		wp_safe_redirect( $redirect );
		exit;
	}

	/** Handle token revocation POST. */
	public function handle_revoke_token() {
        $this->require_workspace('tokens');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$token_id = isset( $_GET['token_id'] ) ? absint( $_GET['token_id'] ) : 0;
		if ( ! $token_id ) {
			wp_die( esc_html__( 'Missing token_id.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_revoke_' . $token_id );

		$ok = $this->plugin->tokens()->revoke_token( $token_id );
		if ( $ok ) {
			$this->set_flash( __( 'Token revoked successfully.', 'olama-messages' ), 'success' );
		} else {
			$this->set_flash( __( 'Failed to revoke token.', 'olama-messages' ), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-tokens' ) );
		exit;
	}

	/** Handle token delete POST. */
	public function handle_delete_token() {
        $this->require_workspace('tokens');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$token_id = isset( $_GET['token_id'] ) ? absint( $_GET['token_id'] ) : 0;
		if ( ! $token_id ) {
			wp_die( esc_html__( 'Missing token_id.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_delete_token_' . $token_id );

		$ok = $this->plugin->tokens()->delete_token( $token_id );
		if ( $ok ) {
			$this->set_flash( __( 'Token deleted successfully.', 'olama-messages' ), 'success' );
		} else {
			$this->set_flash( __( 'Failed to delete token.', 'olama-messages' ), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-tokens' ) );
		exit;
	}

	/** Clear all payment links by revoking active tokens and short links. */
	public function handle_clear_all_tokens() {
        $this->require_workspace('tokens');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_clear_all_tokens', 'olama_msg_clear_all_tokens_nonce' );

		$tokens_deleted = $this->plugin->tokens()->delete_all_tokens();
		$links_deleted  = $this->plugin->short_links()->delete_all_short_links();
		$this->set_flash( sprintf( __( 'Deleted all payment links. Tokens deleted: %d, short links deleted: %d.', 'olama-messages' ), $tokens_deleted, $links_deleted ), 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-tokens' ) );
		exit;
	}

	public function handle_delete_queue_item() {
        $this->require_workspace('queue');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$queue_id = isset( $_GET['queue_id'] ) ? absint( $_GET['queue_id'] ) : 0;
		if ( ! $queue_id ) {
			wp_die( esc_html__( 'Missing queue_id.', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_delete_queue_item_' . $queue_id );

		$ok = $this->plugin->campaigns()->delete_queue_item( $queue_id );
		if ( $ok ) {
			$this->set_flash( __( 'Queue item deleted successfully.', 'olama-messages' ), 'success' );
		} else {
			$this->set_flash( __( 'Failed to delete queue item.', 'olama-messages' ), 'error' );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'admin.php?page=olama-messages-queue' ) );
		exit;
	}

	/** Handle settings save. */
	public function handle_save_settings() {
        $this->require_workspace('settings');
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		check_admin_referer( 'olama_msg_save_settings', 'olama_msg_settings_nonce' );

		$fields = array(
			'olama_msg_school_name'          => 'sanitize_text_field',
			'olama_msg_contact_phone'        => 'sanitize_text_field',
			'olama_msg_payment_instructions' => 'sanitize_textarea_field',
			'olama_msg_token_expiry_days'    => 'absint',
		);

		foreach ( $fields as $key => $sanitizer ) {
			if ( isset( $_POST[ $key ] ) ) {
				$value = call_user_func( $sanitizer, wp_unslash( $_POST[ $key ] ) );
				update_option( $key, $value );
			}
		}

		// Oracle credentials are exclusively owned by Olama Oracle Sync.
		foreach ( array( 'olama_msg_oracle_base_url', 'olama_msg_oracle_api_key', 'olama_msg_api_timeout', 'olama_msg_financial_enabled' ) as $legacy_option ) {
			delete_option( $legacy_option );
		}

		$this->set_flash( __( 'Settings saved.', 'olama-messages' ), 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-settings' ) );
		exit;
	}

	// ─── AJAX: SMS Preview ────────────────────────────────────────────────────

	public function ajax_preview_sms() {
		check_ajax_referer( 'olama_msg_ajax', 'nonce' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$renderer = $this->plugin->renderer();
		$school   = get_option( 'olama_msg_school_name', 'أكاديمية علماء المستقبل' );

		$financial_available = '1' === sanitize_text_field( wp_unslash( $_POST['financial_available'] ?? '0' ) );
		$balance_input       = isset( $_POST['balance'] ) ? sanitize_text_field( wp_unslash( $_POST['balance'] ) ) : '';
		$monthly_due_input   = isset( $_POST['monthly_due'] ) ? sanitize_text_field( wp_unslash( $_POST['monthly_due'] ) ) : '';

		// Guardrail: if financial is available but balance is not numeric, treat as unavailable for preview
		if ( $financial_available && ( $balance_input === '' || ! is_numeric( $balance_input ) ) ) {
			$financial_available = false;
		}

		$template = $renderer->get_active_template( $financial_available );

		$financial_template_warning = '';
		if ( ! $financial_available && $renderer->template_has_financial_vars( $template ) ) {
			$financial_template_warning = __(
				'Warning: This template contains {balance} or {monthly_due}, but financial data has not been synchronized into Olama Core. These will show as "غير متوفر" (unavailable).',
				'olama-messages'
			);
		}

		$payment_link    = esc_url_raw( wp_unslash( $_POST['payment_link'] ?? '' ) );
		$no_token_notice = false;

		if ( empty( $payment_link ) ) {
			$no_token_notice = true;
			$payment_link    = '[Short payment link generated at send time]';
		}

		$vars = array(
			'sponsor_name' => sanitize_text_field( wp_unslash( $_POST['sponsor_name'] ?? '' ) ),
			'family_id'    => sanitize_text_field( wp_unslash( $_POST['family_id']    ?? '' ) ),
			'students'     => sanitize_text_field( wp_unslash( $_POST['students']     ?? '' ) ),
			'payment_link' => $payment_link,
			'study_year'   => sanitize_text_field( wp_unslash( $_POST['study_year']   ?? '' ) ),
			'school_name'  => $school,
		);

		if ( $financial_available ) {
			$vars['balance']     = $balance_input;
			$vars['monthly_due'] = ( $monthly_due_input !== '' && is_numeric( $monthly_due_input ) ) ? $monthly_due_input : '';
		}

		$text = $renderer->render_sms( $template, $vars );
		$info = $renderer->sms_info( $text );

		wp_send_json_success( array(
			'text'                       => $text,
			'info'                       => $info,
			'financial_available'        => $financial_available,
			'no_token_notice'            => $no_token_notice,
			'no_token_notice_text'       => __( 'The secure short payment link is generated only when the sending agent reserves this SMS.', 'olama-messages' ),
			'financial_template_warning' => $financial_template_warning,
		) );
	}

	/** AJAX: preview report (placeholder). */
	public function ajax_preview_report() {
        $this->require_workspace('reports');
		check_ajax_referer( 'olama_msg_ajax', 'nonce' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}
		$family_id = sanitize_text_field( wp_unslash( $_POST['family_id'] ?? '' ) );
		wp_send_json_success( array(
			'redirect' => admin_url( 'admin.php?page=olama-messages-recipients&family_id=' . rawurlencode( $family_id ) ),
		) );
	}

	/** AJAX: live preview campaign candidates. */
	public function ajax_preview_campaign() {
        $this->require_workspace('new_campaign');
		check_ajax_referer( 'olama_msg_ajax', 'nonce' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( 'Unauthorized', 403 );
		}

		$data = array(
			'study_year'              => sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) ),
			'template_id'             => isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : null,
			'target_type'             => sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ),
			'recipient_policy'        => sanitize_text_field( wp_unslash( $_POST['recipient_policy'] ?? 'father_first' ) ),
			'min_balance'             => ( 'collection' === sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ) && isset( $_POST['min_balance'] ) && $_POST['min_balance'] !== '' ) ? floatval( $_POST['min_balance'] ) : null,
			'exclude_credit_balances' => ( 'collection' === sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ) && isset( $_POST['exclude_credit_balances'] ) ) ? 1 : 0,
			'exclude_zero_balances'   => ( 'collection' === sanitize_text_field( wp_unslash( $_POST['target_type'] ?? 'collection' ) ) && isset( $_POST['exclude_zero_balances'] ) ) ? 1 : 0,
			'filters'                 => array(
				'recipient_overrides' => $this->sanitize_recipient_overrides( wp_unslash( $_POST['recipient_overrides'] ?? '{}' ) ),
				'class_name'          => sanitize_text_field( wp_unslash( $_POST['class_name'] ?? '' ) ),
				'section_name'        => sanitize_text_field( wp_unslash( $_POST['section_name'] ?? '' ) ),
				'class_id'            => absint( $_POST['class_id'] ?? 0 ),
				'section_id'          => absint( $_POST['section_id'] ?? 0 ),
				'departure_bus'       => sanitize_text_field( wp_unslash( $_POST['departure_bus'] ?? '' ) ),
				'arrival_bus'         => sanitize_text_field( wp_unslash( $_POST['arrival_bus'] ?? '' ) ),
				'bus_name'            => sanitize_text_field( wp_unslash( $_POST['bus_name'] ?? '' ) ),
				'round_name'          => sanitize_text_field( wp_unslash( $_POST['round_name'] ?? '' ) ),
			),
		);

		try {
			$page     = max( 1, absint( $_POST['preview_page'] ?? 1 ) );
			$requested_per_page = absint( $_POST['preview_per_page'] ?? 25 );
			$per_page = in_array( $requested_per_page, array( 10, 25, 50, 100 ), true ) ? $requested_per_page : 25;
			$preview_source = ! empty( $_POST['campaign_id'] ) ? absint( $_POST['campaign_id'] ) : $data;
			$preview = $this->plugin->campaigns()->preview_candidates( $preview_source, array(
				'limit'          => $per_page,
				'offset'         => ( $page - 1 ) * $per_page,
				'show_excluded'  => isset( $_POST['show_excluded'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['show_excluded'] ) ),
				'sort_field'     => in_array( $_POST['sort_field'] ?? '', array( 'family_id', 'recipient', 'balance' ), true ) ? $_POST['sort_field'] : 'family_id',
				'sort_order'     => in_array( $_POST['sort_order'] ?? '', array( 'asc', 'desc' ), true ) ? $_POST['sort_order'] : 'asc',
			) );
			$preview['page']        = $page;
			$preview['per_page']    = $per_page;
			$preview['total_pages'] = max( 1, (int) ceil( $preview['total_displayed'] / $per_page ) );
			$preview['sync_health'] = $this->plugin->provider()->get_sync_health(
				$data['target_type'],
				$data['study_year']
			);
			if ( ! empty( $_POST['campaign_id'] ) ) {
				$preview_campaign = $this->plugin->campaigns()->get_campaign( absint( $_POST['campaign_id'] ) );
				$preview['campaign'] = array(
					'study_year'       => $preview_campaign['study_year'] ?? '',
					'target_type'      => $preview_campaign['target_type'] ?? '',
					'due_month'        => $preview_campaign['filters']['due_month'] ?? '',
					'recipient_policy' => $preview_campaign['recipient_policy'] ?? '',
				);
				$preview['sync_health'] = $this->plugin->provider()->get_sync_health(
					$preview['campaign']['target_type'],
					$preview['campaign']['study_year']
				);
			}
			$preview['data_source'] = 'olama_core';

			wp_send_json_success( $preview );
		} catch ( Exception $e ) {
			wp_send_json_error( $e->getMessage() );
		}
	}

	public function ajax_transport_route_options() {
		check_ajax_referer( 'olama_msg_ajax', 'nonce' );

		$study_year = sanitize_text_field( wp_unslash( $_POST['study_year'] ?? '' ) );
		if ( '' === $study_year ) {
			wp_send_json_success(
				array(
					'departure' => array(),
					'arrival'   => array(),
					'rounds'    => array(),
				)
			);
		}

		$options = $this->plugin->transportation()->get_route_options( $study_year );
		wp_send_json_success( $options );
	}

	// ─── Page: Sending Agents (Phase 3) ──────────────────────────────────────

	public function page_agents() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$agent_svc = $this->plugin->agents();
		$action    = isset( $_GET['action'] ) ? sanitize_text_field( wp_unslash( $_GET['action'] ) ) : '';

		$this->print_flash();

		if ( $action === 'view' ) {
			$agent_id = isset( $_GET['agent_id'] ) ? absint( $_GET['agent_id'] ) : 0;
			$agent    = $agent_svc->get_agent( $agent_id );
			if ( ! $agent ) {
				$this->notice( __( 'Agent not found.', 'olama-messages' ), 'error' );
				return;
			}

			$events = array();
			$this->render_agent_detail( $agent, $events );
			return;
		}

		// List view: check if a new agent was just created to display credentials
		$user_id = get_current_user_id();
		$new_agent = get_transient( 'olama_msg_new_agent_' . $user_id );
		if ( $new_agent ) {
			delete_transient( 'olama_msg_new_agent_' . $user_id );
			?>
			<div class="notice notice-warning olama-msg-agent-credentials-card" style="border-right-color: #ffb900; padding: 15px; margin: 20px 0;">
				<h2 style="margin-top: 0; color: #d54e21;">⚠️ <?php esc_html_e( 'API Credentials Created — COPY NOW', 'olama-messages' ); ?></h2>
				<p><?php printf( __( 'Credentials for agent <strong>%s</strong> are shown below. Copy them now; the API secret key is hashed and cannot be recovered later.', 'olama-messages' ), esc_html( $new_agent['name'] ) ); ?></p>
				<table class="form-table" style="margin-top: 10px;">
					<tr>
						<th scope="row" style="width: 150px; font-weight: bold; padding: 5px 0;"><?php esc_html_e( 'Agent UUID:', 'olama-messages' ); ?></th>
						<td style="padding: 5px 0;"><code><?php echo esc_html( $new_agent['uuid'] ); ?></code></td>
					</tr>
					<tr>
						<th scope="row" style="width: 150px; font-weight: bold; padding: 5px 0;"><?php esc_html_e( 'API Secret Key:', 'olama-messages' ); ?></th>
						<td style="padding: 5px 0;"><code style="background: #fff; padding: 4px 8px; border: 1px solid #ccc; font-weight: bold; color: #111; font-size: 1.1em; display: inline-block; word-break: break-all;"><?php echo esc_html( $new_agent['raw_key'] ); ?></code></td>
					</tr>
				</table>
				<p style="margin-bottom: 0; font-style: italic; color: #666; margin-top: 10px;">
					<?php esc_html_e( 'Instructions: Paste these values into the Windows Agent local settings screen to authenticate.', 'olama-messages' ); ?>
				</p>
			</div>
			<?php
		}

		$this->render_agents_list( array() );
	}

    private function render_agents_list( array $agents ) {
        Olama_Messages_Agent_Page::listing( ( new Olama_Messages_Agent_Dashboard() )->listing() );
    }
    private function render_agent_detail( array $agent, array $events ) {
        $snapshot = ( new Olama_Messages_Agent_Dashboard() )->snapshot( (int) $agent['id'] );
        if ( $snapshot ) { Olama_Messages_Agent_Page::detail( $snapshot ); }
    }
    public function ajax_agent_workspace() {
        $this->require_workspace('agents');
        if ( ! current_user_can( 'olama_access_messages' ) ) { wp_send_json_error( array( 'message' => 'Unauthorized' ), 403 ); }
        check_ajax_referer( 'olama_msg_ajax', 'nonce' );
        nocache_headers();
        if ( empty( $_POST['agent_id'] ) ) {
            $fleet = ( new Olama_Messages_Agent_Dashboard() )->listing();
            wp_send_json_success( array( 'parts' => array( 'fleet' => Olama_Messages_Agent_Page::part( 'fleet', $fleet ) ) ) );
        }
        $data = ( new Olama_Messages_Agent_Dashboard() )->snapshot( absint( $_POST['agent_id'] ?? 0 ), false );
        if ( ! $data ) { wp_send_json_error( array( 'message' => 'Agent not found' ), 404 ); }
        $parts = array();
        foreach ( array( 'hero','metrics','campaign','activity' ) as $part ) { $parts[$part] = Olama_Messages_Agent_Page::part( $part, $data ); }
        wp_send_json_success( array( 'parts' => $parts ) );
    }

	/** Save/Register Agent POST Action. */
	public function handle_save_agent() {
        $this->require_workspace('agents');
		check_admin_referer( 'olama_msg_save_agent' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$agent_name = sanitize_text_field( $_POST['agent_name'] ?? '' );
		if ( empty( $agent_name ) ) {
			$agent_name = __( 'New Windows Agent', 'olama-messages' );
		}

		try {
			$reg = $this->plugin->agents()->create_agent( array(
				'agent_name' => $agent_name,
				'platform'   => 'Windows',
			) );

			$user_id = get_current_user_id();
			set_transient( 'olama_msg_new_agent_' . $user_id, array(
				'uuid'    => $reg['uuid'],
				'raw_key' => $reg['raw_key'],
				'name'    => $agent_name
			), 60 );

			$this->set_flash( __( 'Agent registered successfully. Please copy the API credentials below.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( __( 'Failed to register agent: ', 'olama-messages' ) . $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-agents' ) );
		exit;
	}

	/** Revoke Agent POST Action. */
	public function handle_revoke_agent() {
        $this->require_workspace('agents');
		$agent_id = isset( $_GET['agent_id'] ) ? absint( $_GET['agent_id'] ) : 0;
		check_admin_referer( 'olama_msg_revoke_agent_' . $agent_id );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		$ok = $this->plugin->agents()->revoke_agent( $agent_id );
		if ( $ok ) {
			$this->set_flash( __( 'Agent revoked successfully.', 'olama-messages' ), 'success' );
		} else {
			$this->set_flash( __( 'Failed to revoke agent.', 'olama-messages' ), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-agents' ) );
		exit;
	}

	/** Permanently delete an agent registration while retaining historical records. */
	public function handle_delete_agent() {
        $this->require_workspace('agents');
		$agent_id = isset( $_GET['agent_id'] ) ? absint( $_GET['agent_id'] ) : 0;
		check_admin_referer( 'olama_msg_delete_agent_' . $agent_id );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		try {
			$this->plugin->agents()->delete_agent( $agent_id );
			$this->set_flash( __( 'Sending agent permanently deleted. Historical delivery and audit records were preserved.', 'olama-messages' ), 'success' );
		} catch ( Exception $e ) {
			$this->set_flash( $e->getMessage(), 'error' );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-agents' ) );
		exit;
	}

	// ─── Direct Message Feature (Phase 4D Stabilization) ─────────────────────

	/** Render Direct Message Page. */
	public function page_direct_message() {
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		global $wpdb;
		$table_agents     = $wpdb->prefix . 'olama_msg_agents';
		$five_minutes_ago = date( 'Y-m-d H:i:s', time() - 300 );

		// Check for any alive agent (not revoked, seen in last 5 min)
		$alive_agent = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_agents}
			 WHERE status IN ('active','online')
			   AND revoked_at IS NULL
			   AND last_seen_at >= %s
			 ORDER BY last_seen_at DESC
			 LIMIT 1",
			$five_minutes_ago
		), ARRAY_A );

		// Check for a fully KDE-ready agent (for informational warning)
		$kde_ready_agent = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM {$table_agents}
			 WHERE status IN ('active','online')
			   AND revoked_at IS NULL
			   AND kde_cli_found = 1
			   AND kde_device_reachable = 1
			   AND last_seen_at >= %s
			 LIMIT 1",
			$five_minutes_ago
		), ARRAY_A );

		// Check for a dispatcher-ready agent
		$dispatcher_ready_agent = $this->plugin->agents()->get_ready_dispatcher_agent();

		$templates   = $this->plugin->templates()->list_templates( array( 'is_active' => 1 ) );
		$years       = $this->plugin->provider()->get_available_study_years();
		$active_year = $this->plugin->provider()->get_current_study_year();

		?>
		<div class="wrap olama-msg-wrap">
			<h1 class="olama-msg-page-title">
				<span class="dashicons dashicons-email-alt"></span>
				<?php esc_html_e( 'Direct Single SMS (Phase 4D)', 'olama-messages' ); ?>
			</h1>

			<!-- Page Description -->
			<p class="description" style="margin-bottom: 20px;">
				<?php esc_html_e( 'Prepare exactly one SMS for a specific family. Nothing is sent until you review and authorize the prepared message.', 'olama-messages' ); ?>
			</p>

			<!-- Agent Status Banner -->
			<?php if ( ! $alive_agent ) : ?>
			<div class="notice notice-error" style="margin: 0 0 20px 0;">
				<p><strong><?php esc_html_e( '⛔ No Windows agent is connected.', 'olama-messages' ); ?></strong><br>
				<?php esc_html_e( 'The Windows SMS agent must be running and have sent a heartbeat in the last 5 minutes before you can send. Please start the agent application.', 'olama-messages' ); ?></p>
			</div>
			<?php elseif ( ! $kde_ready_agent ) : ?>
			<div class="notice notice-warning" style="margin: 0 0 20px 0;">
				<p><strong><?php esc_html_e( '⚠️ Agent connected but KDE Connect is not fully ready.', 'olama-messages' ); ?></strong><br>
				<?php printf(
					esc_html__( 'Agent "%s" is online (last seen: %s) but KDE CLI or device reachability is not confirmed. Please configure KDE Connect on the agent machine.', 'olama-messages' ),
					esc_html( $alive_agent['agent_name'] ),
					esc_html( $alive_agent['last_seen_at'] )
				); ?></p>
			</div>
			<?php elseif ( ! $dispatcher_ready_agent ) : ?>
			<div class="notice notice-error" style="margin: 0 0 20px 0;">
				<p><strong><?php esc_html_e( '⛔ Dispatcher Disabled', 'olama-messages' ); ?></strong><br>
				<?php esc_html_e( 'Windows agent is online, but its dispatcher is disabled, stalled, or reporting an error. Check the tray dispatcher status and agent logs.', 'olama-messages' ); ?></p>
			</div>
			<?php else : ?>
			<div class="notice notice-success" style="margin: 0 0 20px 0;">
				<p><strong><?php esc_html_e( '✅ Agent ready.', 'olama-messages' ); ?></strong>
				<?php printf(
					esc_html__( 'Agent "%s" is online with KDE Connect ready. Last seen: %s.', 'olama-messages' ),
					esc_html( $dispatcher_ready_agent['agent_name'] ),
					esc_html( $dispatcher_ready_agent['last_seen_at'] )
				); ?></p>
			</div>
			<?php endif; ?>

			<!-- Main Layout Container -->
			<?php if ( true ) : ?>
			<div style="display: grid; grid-template-columns: 1fr 1.5fr; gap: 20px; align-items: start;">
				
				<!-- Left Column: Search Family -->
				<div class="olama-msg-card">
					<div class="olama-msg-card__header"><?php esc_html_e( '1. Select Family', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						<div style="display: flex; gap: 10px; margin-bottom: 15px;">
							<input type="text" id="olama-msg-direct-search-input" class="regular-text" placeholder="<?php esc_attr_e( 'Type Family ID or Sponsor Name...', 'olama-messages' ); ?>" style="flex: 1; height: 36px;" />
							<button type="button" id="olama-msg-direct-search-btn" class="button button-primary" style="height: 36px; line-height: 34px;"><?php esc_html_e( 'Search', 'olama-messages' ); ?></button>
						</div>
						
						<div id="olama-msg-direct-search-results" style="max-height: 400px; overflow-y: auto; border: 1px solid var(--omsg-border); border-radius: 6px; background: #fafafa; display: none;">
							<!-- Search results populated here -->
						</div>
						<div id="olama-msg-direct-search-placeholder" class="olama-msg-muted" style="text-align: center; padding: 30px; border: 1px dashed var(--omsg-border); border-radius: 6px;">
							<?php esc_html_e( 'Search results will appear here.', 'olama-messages' ); ?>
						</div>
					</div>
				</div>
				
				<!-- Right Column: Message Composer -->
				<div id="olama-msg-direct-composer-card" class="olama-msg-card" style="display: none;">
					<div class="olama-msg-card__header"><?php esc_html_e( '2. Compose & Send', 'olama-messages' ); ?></div>
					<div class="olama-msg-card__body">
						
						<!-- Family Details Summary -->
						<div id="olama-msg-direct-family-summary" style="background: var(--omsg-bg); border: 1px solid var(--omsg-border); border-radius: 8px; padding: 15px; margin-bottom: 20px;">
							<!-- Dynamically populated -->
						</div>
						
						<!-- Send Form -->
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="olama-msg-direct-send-form">
							<?php wp_nonce_field( 'olama_msg_send_direct' ); ?>
							<input type="hidden" name="action" value="olama_msg_send_direct" />
							<input type="hidden" name="family_id" id="olama-msg-direct-family-id-val" value="" />
							<input type="hidden" name="study_year" id="olama-msg-direct-study-year-val" value="<?php echo esc_attr( $active_year ); ?>" />
							
							<!-- Recipient Selection (Only Father or Mother) -->
							<p style="margin-top: 0;"><strong><?php esc_html_e( 'Select Recipient:', 'olama-messages' ); ?></strong></p>
							<div style="display: flex; gap: 20px; margin-bottom: 20px;">
								<label id="olama-msg-direct-label-father" style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
									<input type="radio" name="recipient_role" value="father" checked />
									<span><?php esc_html_e( 'Father Only', 'olama-messages' ); ?></span>
								</label>
								<label id="olama-msg-direct-label-mother" style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
									<input type="radio" name="recipient_role" value="mother" />
									<span><?php esc_html_e( 'Mother Only', 'olama-messages' ); ?></span>
								</label>
							</div>
							
							<!-- Template Selection -->
							<div style="margin-bottom: 20px;">
								<label for="olama-msg-direct-template-select" style="display: block; font-weight: 600; margin-bottom: 6px;"><?php esc_html_e( 'Select Template (Optional):', 'olama-messages' ); ?></label>
								<select id="olama-msg-direct-template-select" class="postform" style="width: 100%; max-width: 100%;">
									<option value=""><?php esc_html_e( '── Write custom message from scratch ──', 'olama-messages' ); ?></option>
									<?php foreach ( $templates as $t ) : ?>
										<option value="<?php echo esc_attr( $t['id'] ); ?>"><?php echo esc_html( $t['name'] ); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							
							<!-- Message Body -->
							<div style="margin-bottom: 15px;">
								<label for="olama-msg-direct-body-textarea" style="display: block; font-weight: 600; margin-bottom: 6px;"><?php esc_html_e( 'Message Body:', 'olama-messages' ); ?></label>
								<textarea name="message_body" id="olama-msg-direct-body-textarea" rows="8" style="width: 100%; font-family: monospace;" required></textarea>
							</div>
							
							<!-- Counters & Info -->
							<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
								<div id="olama-msg-direct-counters" class="olama-msg-muted" style="font-size: 0.9em;">
									Characters: <span id="olama-msg-direct-char-count">0</span> | SMS Parts: <span id="olama-msg-direct-part-count">0</span>
								</div>
								<div id="olama-msg-direct-payment-warning" class="olama-msg-muted" style="font-size: 0.9em; display: none; color: var(--omsg-success);">
									<span class="dashicons dashicons-admin-links" style="font-size: 16px; width: 16px; height: 16px; vertical-align: middle;"></span>
									<?php esc_html_e( 'Payment link placeholder {{PAYMENT_LINK}} detected.', 'olama-messages' ); ?>
								</div>
							</div>
							
							<!-- Dispatcher Warning Box -->
							<div style="margin-bottom: 15px; padding: 12px; background: #fff8e1; border-left: 4px solid #ffb300; border-radius: 4px;">
								<p style="margin: 0; font-size: 0.9em; color: #b78103; line-height: 1.4;">
									<strong><?php esc_html_e( '⚠️ Dispatcher Notice:', 'olama-messages' ); ?></strong><br>
									<?php esc_html_e( 'The Windows agent dispatcher must be enabled. This message will be sent only after the agent reserves it.', 'olama-messages' ); ?>
								</p>
							</div>

							<!-- Action Button -->
							<button type="submit" id="olama-msg-direct-submit-btn" class="button button-primary button-large" style="width: 100%; height: 40px; line-height: 38px; font-size: 1.05rem; font-weight: 600;">
								<span class="dashicons dashicons-email-alt" style="vertical-align: middle; margin-top: -2px;"></span>
								<?php esc_html_e( 'Queue Direct SMS for Agent', 'olama-messages' ); ?>
							</button>
						</form>
					</div>
				</div>
				
				<!-- Selection Placeholder Card -->
				<div id="olama-msg-direct-composer-placeholder" class="olama-msg-card" style="border: 1px dashed var(--omsg-border); background: transparent; text-align: center; padding: 80px 20px; display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%;">
					<span class="dashicons dashicons-email-alt" style="font-size: 4rem; width: auto; height: auto; color: var(--omsg-muted); margin-bottom: 15px;"></span>
					<h3><?php esc_html_e( 'No Family Selected', 'olama-messages' ); ?></h3>
					<p class="olama-msg-muted"><?php esc_html_e( 'Fuzzy search and select a family from the left panel to compose a message.', 'olama-messages' ); ?></p>
				</div>
				
			</div>
			<?php else : ?>
			<div class="olama-msg-card" style="padding: 40px; text-align: center; border: 1px dashed var(--omsg-border); background: #fafafa;">
				<span class="dashicons dashicons-lock" style="font-size: 3rem; width: auto; height: auto; color: var(--omsg-muted); margin-bottom: 15px;"></span>
				<h3><?php esc_html_e( 'Direct Messaging is Locked', 'olama-messages' ); ?></h3>
				<p class="olama-msg-muted"><?php esc_html_e( 'To send direct messages, a Windows agent with both KDE CLI and KDE device reachable must be online and active (last seen within 5 minutes) with dispatcher enabled.', 'olama-messages' ); ?></p>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Save/Queue Direct Message. */
	public function handle_send_direct() {
        $this->require_workspace('direct');
		check_admin_referer( 'olama_msg_send_direct' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_die( esc_html__( 'Unauthorized', 'olama-messages' ) );
		}

		// Preparation is deliberately independent of agent readiness.
		$family_id      = isset( $_POST['family_id'] ) ? absint( $_POST['family_id'] ) : 0;
		$recipient_role = sanitize_text_field( $_POST['recipient_role'] ?? '' );
		$message_body   = sanitize_textarea_field( $_POST['message_body'] ?? '' );
		$study_year     = sanitize_text_field( $_POST['study_year'] ?? '' );

		try {
			$campaign_id = $this->plugin->campaigns()->prepare_direct_message_campaign(
				$family_id,
				$recipient_role,
				$message_body,
				$study_year
			);

			$this->set_flash( __( 'Direct SMS prepared. Review the locked message and authorize it when the sending agent is ready.', 'olama-messages' ), 'success' );
			wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-new-campaign&campaign_id=' . $campaign_id . '&step=5' ) );
			exit;
		} catch ( Exception $e ) {
			$this->set_flash( __( 'Failed to queue direct SMS: ', 'olama-messages' ) . $e->getMessage(), 'error' );
			wp_safe_redirect( admin_url( 'admin.php?page=olama-messages-direct' ) );
			exit;
		}
	}

	/** AJAX Action: Search Families for Direct Message. */
	public function ajax_search_families() {
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ) );
		}

		$search     = sanitize_text_field( $_POST['search'] ?? '' );
		$study_year = sanitize_text_field( $_POST['study_year'] ?? '' );

		if ( empty( $search ) ) {
			wp_send_json_success( array( 'items' => array() ) );
		}

		$filters = array(
			'search'     => $search,
			'study_year' => $study_year,
			'limit'      => 15,
		);

		$res = $this->plugin->provider()->get_recipients_preview( $filters );

		wp_send_json_success( array(
			'items' => $res['items'] ?? array(),
		) );
	}

	/** AJAX Action: Render Template for Direct Message. */
	public function ajax_render_direct_template() {
        $this->require_workspace('direct');
		check_ajax_referer( 'olama_msg_ajax', 'security' );
		if ( ! current_user_can( 'olama_access_messages' ) ) {
			wp_send_json_error( array( 'message' => __( 'Unauthorized', 'olama-messages' ) ) );
		}

		$template_id = isset( $_POST['template_id'] ) ? absint( $_POST['template_id'] ) : 0;
		$family_id   = isset( $_POST['family_id'] ) ? absint( $_POST['family_id'] ) : 0;
		$study_year  = sanitize_text_field( $_POST['study_year'] ?? '' );

		if ( ! $template_id || ! $family_id ) {
			wp_send_json_error( array( 'message' => __( 'Invalid parameters.', 'olama-messages' ) ) );
		}

		$template = $this->plugin->templates()->get_template( $template_id );
		if ( ! $template ) {
			wp_send_json_error( array( 'message' => __( 'Template not found.', 'olama-messages' ) ) );
		}

		// Fetch family details using core provider
		$filters = array(
			'family_id'  => $family_id,
			'study_year' => $study_year,
			'limit'      => 1,
		);
		$res = $this->plugin->provider()->get_recipients_preview( $filters );
		if ( empty( $res['items'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Family not found.', 'olama-messages' ) ) );
		}

		$family = $res['items'][0];

		$bal_fmt = is_numeric( $family['balance'] ) ? number_format( $family['balance'], 3 ) : 'غير متوفر';
		$due_fmt = is_numeric( $family['monthly_due'] ) ? number_format( $family['monthly_due'], 3 ) : 'غير متوفر';

		$vars = array(
			'sponsor_name'       => $family['sponsor_name'] ?? '',
			'family_id'          => $family['oracle_family_id'] ?? (string) $family['family_id'],
			'students'           => $family['students'] ?? array(),
			'balance'            => $bal_fmt,
			'monthly_due'        => $due_fmt,
			'monthly_due_source' => $family['monthly_due_source'] ?? 'unavailable',
		);

		$rendered = $this->plugin->renderer()->render_campaign_sms( $template['body'], $vars );

		wp_send_json_success( array(
			'rendered' => $rendered,
		) );
	}
}
