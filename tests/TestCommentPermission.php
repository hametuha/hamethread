<?php
/**
 * Permission and response tests for comment editing.
 *
 * @package hamethread
 */

use Hametuha\Thread\Rest\RestComment;
use Hametuha\Thread\Rest\RestCommentNew;

class TestCommentPermission extends WP_UnitTestCase {

	/**
	 * @var int Thread ID.
	 */
	protected $thread = 0;

	/**
	 * @var int Comment owner.
	 */
	protected $owner = 0;

	/**
	 * @var int Comment ID.
	 */
	protected $comment = 0;

	/**
	 * Create thread and comment.
	 */
	public function setUp(): void {
		parent::setUp();
		$this->owner   = self::factory()->user->create( [ 'role' => 'subscriber' ] );
		$this->thread  = self::factory()->post->create( [ 'post_type' => 'thread' ] );
		$this->comment = $this->create_comment( $this->owner );
	}

	/**
	 * Create comment on the thread.
	 *
	 * @param int $user_id
	 * @return int
	 */
	protected function create_comment( $user_id ) {
		return self::factory()->comment->create( [
			'comment_post_ID' => $this->thread,
			'user_id'         => $user_id,
		] );
	}

	/**
	 * Create request for comment endpoint.
	 *
	 * @param array $params
	 * @return WP_REST_Request
	 */
	protected function request( $params = [] ) {
		$request = new WP_REST_Request( 'POST' );
		$request->set_url_params( array_merge( [
			'thread_id'       => $this->thread,
			'comment_id'      => $this->comment,
			'comment_content' => 'Updated.',
		], $params ) );
		return $request;
	}

	/**
	 * Comment owner can edit own comment.
	 */
	public function test_owner_can_edit() {
		wp_set_current_user( $this->owner );
		$this->assertTrue( RestComment::get_instance()->permission_callback( $this->request() ) );
	}

	/**
	 * Moderator can edit.
	 */
	public function test_moderator_can_edit() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'editor' ] ) );
		$this->assertTrue( RestComment::get_instance()->permission_callback( $this->request() ) );
	}

	/**
	 * Other users can't edit.
	 */
	public function test_others_cannot_edit() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'subscriber' ] ) );
		$this->assertWPError( RestComment::get_instance()->permission_callback( $this->request() ) );
	}

	/**
	 * Guest can't edit comments posted by guest.
	 */
	public function test_guest_cannot_edit_guest_comment() {
		wp_set_current_user( 0 );
		$request = $this->request( [ 'comment_id' => $this->create_comment( 0 ) ] );
		$this->assertWPError( RestComment::get_instance()->permission_callback( $request ) );
	}

	/**
	 * Header of updated comment has approved comment count of its own thread.
	 */
	public function test_count_header_of_updated_comment() {
		$this->create_comment( $this->owner );
		wp_set_current_user( $this->owner );
		$request  = $this->request( [ 'thread_id' => self::factory()->post->create( [ 'post_type' => 'thread' ] ) ] );
		$response = RestComment::get_instance()->handle_post( $request );
		$this->assertSame( [ 'X-WP-COMMENT-COUNT' => '2' ], $response->get_headers() );
	}

	/**
	 * Header of new comment has approved comment count.
	 */
	public function test_count_header_of_new_comment() {
		wp_set_current_user( self::factory()->user->create( [ 'role' => 'subscriber' ] ) );
		$response = RestCommentNew::get_instance()->handle_post( $this->request() );
		$this->assertSame( [ 'X-WP-COMMENT-COUNT' => '2' ], $response->get_headers() );
	}
}
