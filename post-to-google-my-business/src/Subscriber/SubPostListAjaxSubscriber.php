<?php

namespace PGMB\Subscriber;

use PGMB\Components\SubPostListTable;
use PGMB\EventManagement\SubscriberInterface;
use PGMB\FormFieldParser;
use PGMB\PostTypes\SubPostRepository;

class SubPostListAjaxSubscriber extends AbstractListSubscriber {

	/**
	 * @var SubPostRepository
	 */
	private $repository;
	private FormFieldParser $form_field_parser;

	public static function get_subscribed_hooks() {
		return [
			'wp_ajax_pgmb_subpost_list_display'     => 'display_list',
			'wp_ajax_pgmb_subpost_list_update'      => 'update_list',
			'wp_ajax_pgmb_subpost_bulk_action'      => 'process_bulk_action',
			'wp_ajax_pgmb_subpost_sync_status'      => 'sync_status',
		];
	}

	public function __construct(SubPostRepository $repository, FormFieldParser $form_field_parser){
		$this->repository = $repository;
		$this->form_field_parser = $form_field_parser;
	}


	public function process_bulk_action(){
		$bulk_action = $this->verify_bulk_action();
		$ids = $this->verify_ids();
		if(!$ids){
			return;
		}

		if($bulk_action === 'delete'){
			foreach($ids as $id){
				$subpost = $this->repository->find_by_id((int)$id);
				if($subpost){
					$this->repository->delete($subpost);
				}
			}
		}
		wp_send_json_success();
	}

	public function display_list() {
		$parent_post_id = $this->verify_request();

		$wp_list_table = new SubPostListTable($parent_post_id, $this->repository, $this->form_field_parser);
		$wp_list_table->prepare_items();

		ob_start();
		$wp_list_table->display();
		$display = ob_get_clean();

		wp_send_json_success(
			[
				"display" => $display
			]
		);

	}

	public function sync_status(){
		$this->verify_request();
		$ids = $this->verify_ids();
		if(!$ids){
			return;
		}

		$queued_items = [];
		foreach($ids as $id){
			$subpost = $this->repository->find_by_id((int)$id);
			if(!$subpost){
				continue;
			}
			$count = (int)$subpost->get_queued_items();

			$queued_items[(int)$id] = $count;
		}

		wp_send_json_success($queued_items);

	}

	public function update_list() {
		$parent_post_id = $this->verify_request();

		$wp_list_table = new SubPostListTable($parent_post_id, $this->repository, $this->form_field_parser);
		$wp_list_table->ajax_response();

	}
}
