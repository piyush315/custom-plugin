<?php
/**
 * Katx_Questions class.
 * Setup Katx_Questions for single article pages.
 *
 * @package katx-questions
 */

namespace KATX_QUESTIONS\Katx_Questions\Inc;

use KATX_QUESTIONS\Katx_Questions\Inc\Traits\Singleton;
use KATX_CORE\Katx_Core\Inc\Katx_Core;

/**
 * Class Katx_Questions
 */
class Katx_Questions {

	use Singleton;

	/**
	 * Stores the plugins options.
	 *
	 * @var array
	 */
	public $options;

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public $error_msg = '';

	/**
	 * Error message.
	 *
	 * @var string
	 */
	public static $post_types = array( 'qna-management' );

	public $new_posts_ids = array();
	public $old_posts_ids = array();

	/**
	 * Current edit postid in admin.
	 *
	 * @var int
	 */
	public static $edit_post_id = null;

	public $is_post_deleted_manually = false;

	public $check_comments = false;

	public $route = '/questions';

	public $route_posttype = 'qna-management';

	public $route_required_fields = array(
		'content',
		'mentorId',
		'userId',
		'subscriptionId',
		'instanceId',
		'username',
	);

	/**
	 * Construct method.
	 */
	protected function __construct() {
		$this->setup_hooks();
	}

	/**
	 * To setup action/filter.
	 *
	 * @return void
	 */
	protected function setup_hooks() {
		add_filter( 'pre_get_posts', array( $this, 'posts_for_current_author' ) );
		add_action( 'acf/save_post', array( $this, 'prepare_data' ), 10, 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_style' ) );
		// add_action( 'add_meta_boxes', array( $this, 'change_position' ), 99 );
		add_action( 'before_delete_post', array( $this, 'remove_redis_data' ), 10, 2 );
		foreach ( self::$post_types as $posttype ) {
			add_filter( 'bulk_actions-edit-' . $posttype, array( $this, 'remove_bulk_actions_input' ) );
			add_filter( 'views_edit-' . $posttype, array( $this, 'remove_count' ) );
		}
		add_action( 'comment_post', array( $this, 'save_comment' ), 10, 3 );
		add_action( 'deleted_comment', array( $this, 'delete_comment' ), 10, 2 );
		// add_action( 'admin_menu', array( $this, 'check_for_new_questions' ) );
		add_filter( 'get_comment_text', array( $this, 'add_author_class' ), 10, 2 );
		add_action( 'manage_qna-management_posts_custom_column', array( $this, 'show_unread' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'remove_quick_delete' ), 11, 1 );
		add_filter( 'comment_row_actions', array( $this, 'modify_comments_list_row_actions' ), 100, 2 );
		add_action( 'wp_ajax_nopriv_remove_comment_redis', array( $this, 'remove_comment_redis' ) );
		add_action( 'wp_ajax_remove_comment_redis', array( $this, 'remove_comment_redis' ) );
		add_action( 'wp_ajax_nopriv_check_new_question_before_question_submit', array( $this, 'check_new_question_before_question_submit' ) );
		add_action( 'wp_ajax_check_new_question_before_question_submit', array( $this, 'check_new_question_before_question_submit' ) );
		// add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widgets' ), 11 );
		add_action( 'acf/save_post', array( $this, 'get_comments_before_question_update' ), 5, 1 );
		add_filter( 'init', array( $this, 'allow_tags_in_comment' ) );

		// API Endpoints.
		add_action( 'rest_api_init', array( $this, 'rest_endpoints' ) );
	}

	public function get_comments_before_question_update( $post_id ) {
		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );

		if ( is_null( $post ) ) {
			return;
		}

		if ( ! empty( $post->post_type ) && ! in_array( $post->post_type, self::$post_types, true ) ) {
			return;
		}

		$this->check_comments = true;
		// $this->check_for_new_questions(); // There might be new user comments front site, so always check and insert them in WordPress DB first.
		$this->check_comments = false;
	}

	public function check_new_question_before_question_submit() {
		$response             = array( 'success' => 1 );
		$this->check_comments = true;
		// $this->check_for_new_questions(); // There might be new user comments front site, so always check and insert them in WordPress DB first.
		$this->check_comments = false;
		wp_send_json( $response );
	}

	public function remove_comment_redis() {
		$response = array( 'success' => 0 );
		if ( ! empty( $_POST['comment_id'] ) && ! empty( $_POST['post_id'] ) ) {
			$result = wp_set_comment_status( intval( $_POST['comment_id'] ), 'hold' );
			if ( true === $result ) {
				$this->check_comments = true;
				// $this->check_for_new_questions(); // There might be new user comments front site, so always check and insert them in WordPress DB first.
				$this->check_comments = false;
				$this->prepare_data( $_POST['post_id'] );
				$response = array( 'success' => 1 );
			}
		}
		wp_send_json( $response );
	}

	public function save_comment( $comment_id, $comment_approved, $commentdata ) {
		if ( ! empty( $commentdata['comment_post_ID'] ) ) {
			$this->check_comments = true;
			// $this->check_for_new_questions(); // There might be new user comments front site, so always check and insert them in WordPress DB first.
			$this->check_comments = false;
			$post_id              = $commentdata['comment_post_ID'];
			$post                 = get_post( $post_id );
			if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
				KATX_CORE::update_post_modified_time( $post_id );
				update_comment_meta( $comment_id, 'by', 'mentor' );
				$this->prepare_data( $post_id );
			}
		}
	}

	public function delete_comment( $comment_id, $commentdata ) {
		$commentdata = (array) $commentdata;
		if ( ! empty( $commentdata['comment_post_ID'] ) ) {
			$post_id = $commentdata['comment_post_ID'];
			$post    = get_post( $post_id );
			if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) && false === $this->is_post_deleted_manually ) {
				$this->prepare_data( $post_id );
			}
		}
	}

	public function posts_for_current_author( $query ) {
		global $pagenow;
	
		if ( 'edit.php' != $pagenow || ! $query->is_admin || ! in_array( $query->query['post_type'], self::$post_types, true ) ) {
			return $query;
		}
			
	
		if ( ! current_user_can( 'manage_options' ) ) {
			global $user_ID;
			$query->set( 'author', $user_ID );
		}
		return $query;
	}

	public function prepare_data( $post_id ) {

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );

		if ( is_null( $post ) ) {
			return;
		}

		if ( ! empty( $post->post_type ) && ! in_array( $post->post_type, self::$post_types, true ) ) {
			return;
		}

		$default_field_values = Katx_Core::get_default_field_values( $post_id, $post );
		$updated_time         = KATX_CORE::get_post_modified_time( $post_id );
		if ( false !== $updated_time ) {
			$default_field_values['updated_at']      = $updated_time;
			$default_field_values['updated_atEpoch'] = KATX_CORE::get_indian_timestamp( $updated_time );
		}

		$custom_fields = array();

		unset( $default_field_values['tags'] );
		unset( $default_field_values['category'] );
		unset( $default_field_values['contentBody'] );
		unset( $default_field_values['featuredImage'] );

		$subscription_id  = get_post_meta( $post_id, 'subscription_id', true );
		$instance_id      = get_post_meta( $post_id, 'instance_id', true );
		$question_id      = get_post_meta( $post_id, 'question_id', true );
		$external_uu_id   = get_post_meta( $post_id, 'external_uu_id', true );
		$external_user_id = get_post_meta( $post_id, 'external_user_id', true );
		$username         = get_post_meta( $post_id, 'username', true );

		$custom_fields['content']        = $default_field_values['title'];
		$custom_fields['status']         = get_post_meta( $post_id, 'status', true );
		$custom_fields['thread']         = $this->get_all_comments( $post_id, $post );
		$custom_fields['subscriptionId'] = intval( $subscription_id );
		$custom_fields['instanceId']     = intval( $instance_id );
		$custom_fields['questionId']     = intval( $question_id );
		$custom_fields['id']             = intval( $external_uu_id );
		$custom_fields['userId']         = $external_user_id;
		$custom_fields['username']       = $username;

		$redis_data = array_merge( $custom_fields, $default_field_values );

		if ( is_array( $redis_data ) && 0 < count( $redis_data ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
			// echo '<pre>';
			// print_r( $redis_data );
			// echo '</pre>';
			// exit;
			$result = Katx_Core::set( 'user:mentor:qna:' . $external_user_id . ':' . $post->post_author . ':' . $subscription_id . ':' . $instance_id . ':' . $question_id, wp_json_encode( $redis_data ) );
			if ( false === $result ) {
				KATX_CORE::update_failed_cron_data( $post_id, $this );
			} else {
				KATX_CORE::update_failed_cron_data( $post_id, $this, 'remove' );
			}
		}
	}

	public function remove_redis_data( $post_id, $post ) {
		if ( ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
			$external_user_id = get_post_meta( $post_id, 'external_user_id', true );
			$subscription_id  = get_post_meta( $post_id, 'subscription_id', true );
			$instance_id      = get_post_meta( $post_id, 'instance_id', true );
			$question_id      = get_post_meta( $post_id, 'question_id', true );
			Katx_Core::remove( 'user:mentor:qna:' . $external_user_id . ':' . $post->post_author . ':' . $subscription_id . ':' . $instance_id . ':' . $question_id );
			$external_uu_id = get_post_meta( $post_id, 'external_uu_id', true );
			Katx_Core::remove( 'user:mentor:qna:' . $external_user_id . ':' . $post->post_author . ':' . $external_uu_id );
			$this->is_post_deleted_manually = true;
		}
	}

	public function get_all_comments( $post_id, $post ) {
		$all_comments = array();
		if ( ! empty( $post->post_type ) && ! in_array( $post->post_type, self::$post_types, true ) ) {
			return $all_comments;
		}

		$args     = array(
			// 'number'  => -1,
			'post_id' => $post_id,
			'orderby' => 'comment_date',
			'order'   => 'DESC',
			'status'  => 'approve',
		);
		$comments = get_comments( $args );

		if ( is_array( $comments ) && 0 < count( $comments ) ) {
			$threads = array();
			foreach ( $comments as $single_comment ) {
				$comment_by = get_comment_meta( $single_comment->comment_ID, 'by', true );
				$thread_id  = get_comment_meta( $single_comment->comment_ID, 'id', true );
				$comment_id = intval( $single_comment->comment_ID );
				$threads[]  = array(
					'threadId'             => $comment_id,
					'content'              => $single_comment->comment_content,
					'contentdatetime'      => date( Katx_Core::$date_format, strtotime( $single_comment->comment_date ) ),
					'by'                   => $comment_by,
					'tid'                  => $comment_id,
					'contentdatetimeEpoch' => KATX_CORE::get_indian_timestamp( $single_comment->comment_date ),
				);
			}
			$all_comments = $threads;
		}

		return $all_comments;
	}

	public function check_for_new_questions() {
		global $pagenow, $typenow;
		if (
			in_array( $typenow, self::$post_types, true )
			|| true === $this->check_comments
			) {
			$new_posts_ids = array();
			$old_posts_ids = array();
			if ( 'edit.php' === $pagenow || true === $this->check_comments ) {
				// Check for new Questions.
				if ( is_user_logged_in() ) {
					$user = wp_get_current_user();
					if ( ! empty( $user->ID ) ) {
						$user_id = $user->ID;
						// $user_id = 9;
						$custom_query = array( 'FT.SEARCH', 'user-qna-open-idx', '@mentorId:[' . $user_id . ' ' . $user_id . '] @status:{Open | Awaiting}', 'sortby', 'created_at', 'desc', 'limit', '0', '500' );
						// echo '<pre>';print_r($custom_query); echo '</pre>';
						$result = Katx_Core::get( '', $custom_query );
						// echo '<pre>';print_r($result);exit;
						if ( is_array( $result ) && 0 < count( $result ) && 0 < intval( $result[0] ) ) {
							$all_questions = array();
							foreach ( $result as $key => $value ) {
								if ( 0 === intval( $key ) ) {
									continue;
								}
								if ( intval( $key ) % 2 === 0 ) {
									$single_question = $result[ $key ];
									if ( is_array( $single_question ) && 0 < count( $single_question ) && ! empty( $single_question[3] ) ) {
										$single_question = $single_question[3];
										$single_question = json_decode( $single_question, true );
										if ( is_array( $single_question ) && 0 < count( $single_question ) ) {
											$all_questions[] = $single_question;
										}
									}
								}
							}
							// echo '<pre>';print_r($all_questions);exit;
							$new_posts_data = array();
							$old_posts_data = array();
							// $all_questions = array();
							if ( is_array( $all_questions ) && 0 < count( $all_questions ) ) {
								foreach ( $all_questions as $single_question ) {
									$post_id = $single_question['contentId'];
									if ( ! empty( $post_id ) && 0 !== intval( $post_id ) ) {
										$old_posts_data[] = $single_question;
										// $old_posts_ids[]  = $single_question['contentId'];
									} else {
										$new_posts_data[] = $single_question;
									}
								}
							}

							// echo '<h2>New Questions</h2><pre>';print_r($new_posts_data);
							// echo '<h2>Old Questions</h2><pre>';print_r($old_posts_data);
							// exit;
							if ( is_array( $new_posts_data ) && 0 < count( $new_posts_data ) ) {
								$new_posts_ids = $this->create_questions( $new_posts_data );
								if ( is_array( $new_posts_ids ) && 0 < count( $new_posts_ids ) ) {
									foreach ( $new_posts_ids as $new_post_id ) {
										KATX_CORE::update_post_modified_time( $new_post_id );
										$this->prepare_data( $new_post_id );
									}
								}
								$new_posts_ids = array_unique( $new_posts_ids );
							}
				
							if ( is_array( $old_posts_data ) && 0 < count( $old_posts_data ) ) {
								foreach ( $old_posts_data as $single_old_post ) {
									if ( ! empty( $single_old_post['thread'] ) ) {
										$all_comments = $single_old_post['thread'];
										if ( is_array( $all_comments ) && 0 < count( $all_comments ) ) {
											$prepare_post_data = false;
											foreach ( $all_comments as $single_comment ) {
												if ( empty( $single_comment['threadId'] ) || 0 === intval( $single_comment['threadId'] ) ) {
													$single_comment['mentorId'] = $single_old_post['mentorId'];
													$this->insert_comment( $single_old_post['contentId'], $single_comment );
													$prepare_post_data = true;
												}
											}

											if ( true === $prepare_post_data ) {
												$this->prepare_data( intval( $single_old_post['contentId'] ) );
												$old_posts_ids[] = $single_old_post['contentId'];
											}
										}
									}
				
									$old_posts_ids = array_unique( $old_posts_ids );
								}
							}
				
							$this->new_posts_ids = $new_posts_ids;
							$this->old_posts_ids = $old_posts_ids;
						}
					}
				}
			}
		}
	}

	public function enqueue_admin_style() {
		global $pagenow;
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			$new_posts_ids      = $this->new_posts_ids;
			$old_posts_ids      = $this->old_posts_ids;
			$is_question_closed = false;

			$post_id = $this->get_edit_post_id();
			if ( ! is_null( $post_id ) ) {
				$question_status = get_field( 'status', $post_id );
				if ( 'Closed' === $question_status ) {
					$is_question_closed = true;
				}
			}

			if ( 'post.php' === $pagenow && ! is_null( $post_id ) ) {
				update_post_meta( $post_id, 'unread', 0 );
			}

			wp_register_script( 'katx_question_admin_js', KATX_QUESTIONS_URL . '/assets/js/katx-question-admin.js', array( 'jquery' ), true, '1.0.0' . time() );
			wp_enqueue_script( 'katx_question_admin_js' );
			wp_localize_script(
				'katx_question_admin_js',
				'posts_data',
				array(
					'old_posts_ids'      => $old_posts_ids,
					'new_posts_ids'      => $new_posts_ids,
					'is_question_closed' => $is_question_closed,
					'adminurl'           => admin_url( '/post.php?' ),
					'post_id'            => $post_id,
				) 
			);
		}
	}

	public function change_position() {
		global $wp_meta_boxes;
		foreach ( self::$post_types as $post_type ) {
			if ( $post_type === get_current_screen()->post_type ) {
				// $tag_div = $wp_meta_boxes[ $post_type ]['side']['core']['tagsdiv-call-tags'];
				// $cat_div = $wp_meta_boxes[ $post_type ]['side']['core']['media-categorydiv'];
				// unset( $wp_meta_boxes[ $post_type ]['side']['core']['tagsdiv-call-tags'] );
				// unset( $wp_meta_boxes[ $post_type ]['side']['core']['media-categorydiv'] );
		
				// $wp_meta_boxes[ $post_type ]['side']['core']['tagsdiv-call-tags'] = $tag_div;
				// $wp_meta_boxes[ $post_type ]['side']['core']['media-categorydiv'] = $cat_div;

				if ( ! empty( $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'] ) ) {
					$comment_div = $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'];
					unset( $wp_meta_boxes[ $post_type ]['normal']['core']['commentsdiv'] );
					$wp_meta_boxes[ $post_type ]['acf_after_title']['high']['commentsdiv'] = $comment_div;
	
					$wp_meta_boxes[ $post_type ]['acf_after_title']['high'] = array_merge( array_splice( $wp_meta_boxes[ $post_type ]['acf_after_title']['high'], -1 ), $wp_meta_boxes[ $post_type ]['acf_after_title']['high'] );
				}
			}
		}
	}

	public function remove_bulk_actions_input( $actions ) {
		return array();
	}

	public function remove_count( $views ) {
		foreach ( $views as $index => $view ) {
			$views[ $index ] = preg_replace( '/ <span class="count">\([0-9]+\)<\/span>/', '', $view );
		}
	
		return $views;
	}

	public function create_questions( $new_posts_data ) {
		$created_post_ids = array();
		foreach ( $new_posts_data as $new_post ) {
			$post_details                = array();
			$post_details['post_title']  = $new_post['content'];
			$post_details['post_type']   = 'qna-management';
			$post_details['post_name']   = sanitize_title( $new_post['content'] );
			$post_details['post_status'] = 'publish';
			$post_details['post_date']   = $new_post['created_at'];
			$post_details['post_author'] = intval( $new_post['mentorId'] );

			$post_id = wp_insert_post( $post_details, true );
			if ( ! is_wp_error( $post_id ) ) {

				$new_post['questionId']       = $post_id;
				$new_post['id']               = $post_id;
				$new_post['thread'][0]['tid'] = $post_id;

				update_post_meta( $post_id, 'external_user_id', $new_post['userId'] );
				update_post_meta( $post_id, 'subscription_id', $new_post['subscriptionId'] );
				update_post_meta( $post_id, 'instance_id', $new_post['instanceId'] );
				update_post_meta( $post_id, 'question_id', $new_post['questionId'] );
				update_post_meta( $post_id, 'external_uu_id', $new_post['id'] );
				update_post_meta( $post_id, 'status', 'Open' );
				update_post_meta( $post_id, 'username', $new_post['username'] );
		
				$comment_data = array(
					'mentorId'        => intval( $new_post['mentorId'] ),
					'content'         => $new_post['content'],
					'contentdatetime' => $new_post['created_at'],
					'id'              => $new_post['thread'][0]['tid'],
				);
				$comment_id   = $this->insert_comment( $post_id, $comment_data );
				if ( ! is_wp_error( $comment_id ) ) {
					$created_post_ids[] = $post_id;
				}
			}
		}

		return $created_post_ids;
	}

	public function insert_comment( $post_id, $comment_data ) {
		$data = array(
			'comment_post_ID' => $post_id,
			'comment_content' => $comment_data['content'],
			'user_id'         => intval( $comment_data['mentorId'] ),
			'comment_date'    => $comment_data['contentdatetime'],
			'comment_meta'    => array(
				'by' => 'user',
				'id' => $comment_data['id'],
			),
		);

		$comment_id = wp_insert_comment( $data );
		update_post_meta( $post_id, 'unread', 1 );
		KATX_CORE::update_post_modified_time( $post_id );
		return $comment_id;
	}

	function get_edit_post_id() {
		$post_id = null;
		if ( in_array( get_current_screen()->post_type, self::$post_types, true ) ) {
			global $post;

			if ( ! empty( $post->ID ) && ! empty( $post->post_status ) && 'publish' === $post->post_status ) {
				$post_id            = $post->ID;
				self::$edit_post_id = $post_id;
			}
		}

		return $post_id;
	}

	function add_author_class( $comment_text, $comment ) {
		$comment_id   = $comment->comment_ID;
		$comment_date = date( Katx_Core::$date_format, strtotime( $comment->comment_date ) );
		$comment_by   = get_comment_meta( $comment_id, 'by', true );
		if ( ! empty( $comment_by ) ) {
			$default_css = 'color:green;';
			if ( 'mentor' === $comment_by ) {
				$default_css = 'color:purple;';
			}
			$comment_text = $comment_text . ' - <b style="' . $default_css . '">By ' . ucfirst( $comment_by ) . '</b> at ' . $comment_date;
		}
		return $comment_text;
	}

	/**
	 * Show custom column value in listing screen.
	 *
	 * @param string $column The column slug.
	 * @param int    $post_id The post ID.
	 */
	public function show_unread( $column, $post_id ) {
		switch ( $column ) {
			case 'meta_fields__pcm__status':
				$unread_status = get_post_meta( $post_id, 'unread', true );
				if ( ! empty( $unread_status ) && 1 === intval( $unread_status ) ) {
					printf( '<span class="new_comment" data-id="%d">New Comment</span>', esc_attr( $post_id ) );
				}
				break;
		}
	}

	public function remove_quick_delete( $actions ) {
		unset( $actions['inline hide-if-no-js'] );
		unset( $actions['view'] );
		if (
			'author' === KATX_CORE::$current_user_role
			&& in_array( get_current_screen()->post_type, self::$post_types, true )
			) {
			unset( $actions['delete'] );
		}
		return $actions;
	}

	public function modify_comments_list_row_actions( $actions, $comment ) {
		// echo '<pre>';print_r($comment);exit;
		if ( ! empty( $comment->comment_ID ) && ! empty( $comment->comment_post_ID ) ) {
			$comment_id     = $comment->comment_ID;
			$post_id        = $comment->comment_post_ID;
			$comment_by     = get_comment_meta( $comment_id, 'by', true );
			$comment_status = intval( $comment->comment_approved );
			$post           = get_post( $post_id );
			if ( ! empty( $comment_by ) && ! empty( $post->post_type ) && in_array( $post->post_type, self::$post_types, true ) ) {
				unset( $actions['delete'] );
				if ( 1 === $comment_status ) {
					$actions['deletefromsite'] = '<a href="javascript:void(0);" class="delete_comment aria-button-if-js" data-comment-id="' . $comment_id . '" data-post-id="' . $post_id . '">Delete from site</a>';
				}
			}
		}
		return $actions;
	}

	public function add_dashboard_widgets() {
		wp_add_dashboard_widget( 'dashboard_widget_questions', 'QnA', array( $this, 'dashboard_widget_function' ), '', '', 'side' );
	}

	public function dashboard_widget_function( $post, $callback_args ) {
		echo wp_kses_post( "<a href='" . admin_url( '/edit.php?post_type=qna-management' ) . "'>View Latest QnA</a>", 'katx-questions' );
	}

	public function allow_tags_in_comment() {
		global $allowedtags;
		$allowedtags['img'] = array(
			'src' => true,
			'alt' => true,
		);
		$allowedtags['ins'] = array(
			'datetime' => true,
		);
		$allowedtags['ul']  = true;
		$allowedtags['ol']  = true;
		$allowedtags['li']  = true;
	}

	/**
	 * Create a new api endpoint for creating a new Call.
	 * Example: siteurl/api/katx/v1/questions
	 */
	public function rest_endpoints() {
		register_rest_route(
			'katx/v1',
			$this->route,
			array(
				'methods'             => \WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'rest_endpoint_handler' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Handle a single QandA question data through API request.
	 *
	 * @param WP_REST_Request $request request object.
	 *
	 * @return WP_Error|WP_REST_Response response object.
	 */
	public function rest_endpoint_handler( \WP_REST_Request $request ) {

		// Error Handling.
		$error = new \WP_Error();

		$response  = array();
		$post_data = $request->get_json_params();

		// Check authorization key in header.
		$is_authorized = KATX_CORE::check_auth( $request );
		if ( true !== $is_authorized ) {
			return $is_authorized;
		}

		// Check if API has json data.
		if ( ! is_array( $post_data ) ) {
			$error->add( 204, 'No content' );
			return $error;
		}

		// Check for required fields.
		$issue_field = KATX_CORE::check_required_fields( $this->route_required_fields, $post_data );
		if ( ! empty( $issue_field ) ) {
			$error->add( 400, $issue_field . ' key is required in json body' );
			return $error;
		}

		// echo '<pre>';print_r($post_data);exit;

		$status                  = 500;
		$post_data['created_at'] = KATX_CORE::get_indian_date_time();
		if ( empty( $post_data['contentId'] ) ) { // New Question.
			$new_posts_data = array(
				array(
					'content'        => $post_data['content'],
					'created_at'     => $post_data['created_at'],
					'mentorId'       => intval( $post_data['mentorId'] ),
					'userId'         => $post_data['userId'],
					'subscriptionId' => intval( $post_data['subscriptionId'] ),
					'instanceId'     => intval( $post_data['instanceId'] ),
					'username'       => $post_data['username'],
				),
			);
			$new_posts_ids  = $this->create_questions( $new_posts_data );
			if ( is_array( $new_posts_ids ) && 0 < count( $new_posts_ids ) ) {
				foreach ( $new_posts_ids as $new_post_id ) {
					KATX_CORE::update_post_modified_time( $new_post_id );
					$this->prepare_data( $new_post_id );
				}
				$status                 = 200;
				$post_data['contentId'] = $new_post_id;
			}
		} else { // Old Question.
			$post_id      = intval( $post_data['contentId'] );
			$post_details = get_post( $post_id );
			if ( ! is_wp_error( $post_details ) && ! empty( $post_details->ID ) ) {
				$comment_data = array(
					'mentorId'        => intval( $post_data['mentorId'] ),
					'content'         => $post_data['content'],
					'contentdatetime' => $post_data['created_at'],
					'id'              => intval( $post_id ),
				);
				$comment_id   = $this->insert_comment( $post_id, $comment_data );
				if ( ! is_wp_error( $comment_id ) ) {
					KATX_CORE::update_post_modified_time( $post_id );
					$this->prepare_data( $post_id );
					$status                   = 200;
					$post_data['contentId']   = $post_id;
					$post_data['wpCommentId'] = $comment_id;
				}
			}
		}

		$response['status'] = $status;
		$response['data']   = $post_data;

		return new \WP_REST_Response( $response );

	}
}
