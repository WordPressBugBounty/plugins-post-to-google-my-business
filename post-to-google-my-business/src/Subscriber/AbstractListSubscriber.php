<?php

namespace PGMB\Subscriber;


use PGMB\EventManagement\SubscriberInterface;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class AbstractListSubscriber implements SubscriberInterface {
	protected function verify_request(){
		check_ajax_referer( 'pgmb_subpost_table_fetch', 'ajax_list_table_nonce', true );

		if(!isset($_REQUEST['parent_id'])){
			wp_send_json_error(__('Invalid parent post ID', 'post-to-google-my-business'), 400);
		}
		$parent_post_id = (int)$_REQUEST['parent_id'];

		if(!get_post($parent_post_id)){
			wp_send_json_error(__('Parent post does not exist', 'post-to-google-my-business'), 404);
		}

		if(!current_user_can('edit_post', $parent_post_id)){
			wp_send_json_error(__('You do not have permission to view these Google posts', 'post-to-google-my-business'), 401);
		}
		return $parent_post_id;
	}

	protected function verify_bulk_action(){
		$this->verify_request();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verify_request() enforces nonce
		if(!isset($_REQUEST['bulk_action']) || !is_string($_REQUEST['bulk_action'])){
			wp_send_json_error(__('Invalid bulk action', 'post-to-google-my-business'), 400);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verify_request() enforces nonce
		return sanitize_text_field(wp_unslash($_REQUEST['bulk_action']));
	}
	protected function verify_ids(){
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is done in the calling function
		if(!isset($_REQUEST['post_ids'])){
			wp_send_json_error(__('Missing post IDs variable', 'post-to-google-my-business'), 400);
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Nonce verification is done in the calling function
		$ids = wp_unslash($_REQUEST['post_ids']);

		if(!is_array($ids) || empty($ids)){
			return false;
		}
		return $ids;
	}
}