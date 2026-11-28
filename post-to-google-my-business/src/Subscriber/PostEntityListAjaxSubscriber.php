<?php

namespace PGMB\Subscriber;

use PGMB\API\CachedGoogleMyBusiness;

use PGMB\ApiCache\LocationCacheRepository;
use PGMB\BackgroundProcessing\PostPublishProcess;
use PGMB\Components\GooglePostEntityListTable;
use PGMB\EventManagement\SubscriberInterface;
use PGMB\PostTypes\GooglePostEntity;
use PGMB\PostTypes\GooglePostEntityRepository;

class PostEntityListAjaxSubscriber extends AbstractListSubscriber {

	/**
	 * @var GooglePostEntityRepository
	 */
	private $repository;
	/**
	 * @var CachedGoogleMyBusiness
	 */
	private $location_repository;
	/**
	 * @var PostPublishProcess
	 */
	private $background_process;

	public function __construct(GooglePostEntityRepository $repository, LocationCacheRepository $location_repository, PostPublishProcess $background_process) {

		$this->repository          = $repository;
		$this->location_repository = $location_repository;
		$this->background_process  = $background_process;
	}

	public static function get_subscribed_hooks() {
		return [
			'wp_ajax_pgmb_entity_list_display'  => 'list_display',
			'wp_ajax_pgmb_entity_list_update'   => 'list_update',
			'wp_ajax_pgmb_entity_bulk_action'   => 'handle_bulk_action',
			'wp_ajax_pgmb_entity_check_status'   => 'check_status',
		];
	}




	public function list_display(){
		$parent_post_id = $this->verify_request();

		$wp_list_table = new GooglePostEntityListTable( $parent_post_id, $this->repository, $this->location_repository );
		$wp_list_table->prepare_items();

		ob_start();
		$wp_list_table->display();
		$display = ob_get_clean();
		wp_send_json_success([
			"display" => $display
		]);
	}

	public function list_update(){
		$parent_post_id = $this->verify_request();

		$entity_list_table = new GooglePostEntityListTable( $parent_post_id, $this->repository, $this->location_repository );
		$entity_list_table->ajax_response();
	}

	public function handle_bulk_action(){
		$bulk_action = $this->verify_bulk_action();

		$ids = $this->verify_ids();
		if(!$ids){
			return;
		}

		if($bulk_action === 'delete'){
			foreach($ids as $id){
				$google_post_entity = $this->repository->find_by_id((int)$id);
				if( $google_post_entity instanceof GooglePostEntity ){
					$this->repository->delete($google_post_entity);
				}
			}
		}elseif ($bulk_action === 'refresh_status'){
			foreach($ids as $id){
				$item = [
					'action'    => 'update_status',
					'args'      => [
						'entity_id' => $id,
					]

				];
				$this->background_process->push_to_queue($item);
			}
			$this->background_process->save()->dispatch();
			$this->background_process->data([]);
		}
		wp_send_json_success();
	}

	public function check_status(){
		$this->verify_request();
		wp_send_json(['busy' => $this->background_process->is_processing()]);
	}
}
