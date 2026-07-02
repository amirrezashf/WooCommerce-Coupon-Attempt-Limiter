<?php
/**
 * Plugin Name:       WooCommerce Coupon Attempt Limiter
 * Plugin URI:        https://github.com/amirrezashf/WooCommerce-Coupon-Attempt-Limiter
 * Description:       Limits repeated failed WooCommerce coupon attempts to reduce automated coupon guessing and coupon brute-force abuse.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Amirreza Shayesteh Far
 * Author URI:        https://github.com/amirrezashf
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       woocommerce-coupon-attempt-limiter
 * Domain Path:       /languages
 *
 * @package WooCommerceCouponAttemptLimiter
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WC_Coupon_Attempt_Limiter' ) ) {
	/**
	 * Main plugin class.
	 */
	final class WC_Coupon_Attempt_Limiter {

		/**
		 * Plugin version.
		 *
		 * @var string
		 */
		private const VERSION = '1.0.0';

		/**
		 * Transient key prefix for failed attempts.
		 *
		 * @var string
		 */
		private const FAIL_TRANSIENT_PREFIX = 'wc_cal_fail_';

		/**
		 * Transient key prefix for locked contexts.
		 *
		 * @var string
		 */
		private const LOCK_TRANSIENT_PREFIX = 'wc_cal_lock_';

		/**
		 * Singleton instance.
		 *
		 * @var self|null
		 */
		private static $instance = null;

		/**
		 * Request-level failure tracking to avoid double counting.
		 *
		 * @var array<string,bool>
		 */
		private $counted_failures = array();

		/**
		 * Get singleton instance.
		 *
		 * @return self
		 */
		public static function instance(): self {
			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}

		/**
		 * Constructor.
		 */
		private function __construct() {
			add_action( 'plugins_loaded', array( $this, 'load_textdomain' ) );
			add_action( 'plugins_loaded', array( $this, 'init' ), 20 );
		}

		/**
		 * Load plugin translations.
		 *
		 * @return void
		 */
		public function load_textdomain(): void {
			load_plugin_textdomain(
				'woocommerce-coupon-attempt-limiter',
				false,
				dirname( plugin_basename( __FILE__ ) ) . '/languages'
			);
		}

		/**
		 * Initialize plugin after WooCommerce is available.
		 *
		 * @return void
		 */
		public function init(): void {
			if ( ! class_exists( 'WooCommerce' ) ) {
				add_action( 'admin_notices', array( $this, 'render_missing_woocommerce_notice' ) );
				return;
			}

			add_filter( 'woocommerce_coupon_is_valid', array( $this, 'maybe_block_valid_coupon' ), 10, 3 );
			add_filter( 'woocommerce_coupon_error', array( $this, 'track_coupon_error' ), 10, 3 );
			add_action( 'woocommerce_applied_coupon', array( $this, 'clear_failures_after_success' ), 10, 1 );
		}

		/**
		 * Render admin notice when WooCommerce is not active.
		 *
		 * @return void
		 */
		public function render_missing_woocommerce_notice(): void {
			if ( ! current_user_can( 'activate_plugins' ) ) {
				return;
			}

			echo '<div class="notice notice-warning"><p>';
			echo esc_html__( 'WooCommerce Coupon Attempt Limiter requires WooCommerce to be installed and active.', 'woocommerce-coupon-attempt-limiter' );
			echo '</p></div>';
		}

		/**
		 * Maybe block coupon validation when the current context is locked.
		 *
		 * @param bool      $valid    Whether the coupon is valid.
		 * @param WC_Coupon $coupon   Coupon object.
		 * @param mixed     $discount Discount object.
		 *
		 * @return bool
		 */
		public function maybe_block_valid_coupon( $valid, $coupon, $discount ): bool {
			unset( $coupon, $discount );

			if ( ! $this->should_rate_limit() ) {
				return (bool) $valid;
			}

			if ( $this->is_locked() ) {
				$this->add_locked_notice();
				return false;
			}

			if ( ! $valid ) {
				$this->record_failed_attempt();
			}

			return (bool) $valid;
		}

		/**
		 * Track WooCommerce coupon errors.
		 *
		 * This catches invalid, expired, non-existing, usage-restricted, or otherwise failed coupon attempts.
		 *
		 * @param string    $message    Coupon error message.
		 * @param int       $error_code WooCommerce coupon error code.
		 * @param WC_Coupon $coupon     Coupon object.
		 *
		 * @return string
		 */
		public function track_coupon_error( $message, $error_code, $coupon ): string {
			unset( $error_code, $coupon );

			if ( ! $this->should_rate_limit() ) {
				return (string) $message;
			}

			if ( $this->is_locked() ) {
				$this->add_locked_notice();

				return $this->get_locked_message();
			}

			$this->record_failed_attempt();

			if ( $this->is_locked() ) {
				$this->add_locked_notice();

				return $this->get_locked_message();
			}

			return (string) $message;
		}

		/**
		 * Clear failed attempt counter after a coupon is applied successfully.
		 *
		 * @param string $coupon_code Applied coupon code.
		 *
		 * @return void
		 */
		public function clear_failures_after_success( string $coupon_code ): void {
			unset( $coupon_code );

			if ( ! $this->should_rate_limit() ) {
				return;
			}

			delete_transient( $this->get_fail_transient_key() );
		}

		/**
		 * Check whether rate limiting should run in the current context.
		 *
		 * @return bool
		 */
		private function should_rate_limit(): bool {
			if ( is_admin() && ! wp_doing_ajax() ) {
				return false;
			}

			if ( ! function_exists( 'WC' ) || ! WC() ) {
				return false;
			}

			if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
				/**
				 * Filters whether coupon attempt limiting should run during REST requests.
				 *
				 * @param bool $enabled Whether rate limiting is enabled for REST requests.
				 */
				return (bool) apply_filters( 'wc_cal_enable_rest_rate_limit', true );
			}

			/**
			 * Filters whether coupon attempt limiting should run in the current request.
			 *
			 * @param bool $enabled Whether rate limiting is enabled.
			 */
			return (bool) apply_filters( 'wc_cal_should_rate_limit', true );
		}

		/**
		 * Record a failed coupon attempt.
		 *
		 * @return void
		 */
		private function record_failed_attempt(): void {
			$context_hash = $this->get_context_hash();

			if ( isset( $this->counted_failures[ $context_hash ] ) ) {
				return;
			}

			$this->counted_failures[ $context_hash ] = true;

			$fail_key  = $this->get_fail_transient_key();
			$lock_key  = $this->get_lock_transient_key();
			$failures  = (int) get_transient( $fail_key );
			$failures += 1;

			if ( $failures >= $this->get_max_failed_attempts() ) {
				set_transient( $lock_key, time(), $this->get_lock_ttl() );
				delete_transient( $fail_key );
				return;
			}

			set_transient( $fail_key, $failures, $this->get_fail_window_ttl() );
		}

		/**
		 * Check whether the current context is locked.
		 *
		 * @return bool
		 */
		private function is_locked(): bool {
			return false !== get_transient( $this->get_lock_transient_key() );
		}

		/**
		 * Add locked notice if it is not already displayed.
		 *
		 * @return void
		 */
		private function add_locked_notice(): void {
			if ( ! function_exists( 'wc_add_notice' ) ) {
				return;
			}

			$message = $this->get_locked_message();

			if ( function_exists( 'wc_has_notice' ) && wc_has_notice( $message, 'error' ) ) {
				return;
			}

			wc_add_notice( $message, 'error' );
		}

		/**
		 * Get locked message.
		 *
		 * @return string
		 */
		private function get_locked_message(): string {
			/**
			 * Filters the message shown when coupon attempts are temporarily limited.
			 *
			 * @param string $message Locked message.
			 */
			return (string) apply_filters(
				'wc_cal_locked_message',
				__( 'به دلیل تلاش‌های زیاد برای اعمال کد تخفیف، موقتاً محدود شده‌اید. کمی بعد دوباره تلاش کنید.', 'woocommerce-coupon-attempt-limiter' )
			);
		}

		/**
		 * Get maximum failed attempts before locking.
		 *
		 * @return int
		 */
		private function get_max_failed_attempts(): int {
			/**
			 * Filters maximum failed coupon attempts before temporary lock.
			 *
			 * @param int $max_failed_attempts Maximum failed attempts.
			 */
			$max_failed_attempts = (int) apply_filters( 'wc_cal_max_failed_attempts', 6 );

			return max( 1, $max_failed_attempts );
		}

		/**
		 * Get failed attempt counting window TTL.
		 *
		 * @return int
		 */
		private function get_fail_window_ttl(): int {
			/**
			 * Filters failed coupon attempt counting window in seconds.
			 *
			 * @param int $ttl TTL in seconds.
			 */
			$ttl = (int) apply_filters( 'wc_cal_fail_window_ttl', 20 * MINUTE_IN_SECONDS );

			return max( MINUTE_IN_SECONDS, $ttl );
		}

		/**
		 * Get lock TTL.
		 *
		 * @return int
		 */
		private function get_lock_ttl(): int {
			/**
			 * Filters coupon attempt lock duration in seconds.
			 *
			 * @param int $ttl TTL in seconds.
			 */
			$ttl = (int) apply_filters( 'wc_cal_lock_ttl', 30 * MINUTE_IN_SECONDS );

			return max( MINUTE_IN_SECONDS, $ttl );
		}

		/**
		 * Get failed attempts transient key.
		 *
		 * @return string
		 */
		private function get_fail_transient_key(): string {
			return self::FAIL_TRANSIENT_PREFIX . $this->get_context_hash();
		}

		/**
		 * Get lock transient key.
		 *
		 * @return string
		 */
		private function get_lock_transient_key(): string {
			return self::LOCK_TRANSIENT_PREFIX . $this->get_context_hash();
		}

		/**
		 * Generate a privacy-conscious context hash.
		 *
		 * The hash combines IP, WooCommerce customer/session ID, and logged-in user ID when available.
		 *
		 * @return string
		 */
		private function get_context_hash(): string {
			$parts = array(
				'ip:' . $this->get_client_ip(),
				'session:' . $this->get_woocommerce_customer_id(),
				'user:' . get_current_user_id(),
			);

			/**
			 * Filters context parts used for coupon attempt rate limiting.
			 *
			 * @param array<int,string> $parts Context parts.
			 */
			$parts = (array) apply_filters( 'wc_cal_context_parts', $parts );

			return hash_hmac( 'sha256', implode( '|', $parts ), wp_salt( 'auth' ) );
		}

		/**
		 * Get client IP address using WooCommerce helper when available.
		 *
		 * @return string
		 */
		private function get_client_ip(): string {
			if ( class_exists( 'WC_Geolocation' ) && method_exists( 'WC_Geolocation', 'get_ip_address' ) ) {
				$ip = WC_Geolocation::get_ip_address();

				if ( is_string( $ip ) && '' !== $ip ) {
					return $ip;
				}
			}

			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';

			if ( '' === $ip ) {
				return 'unknown';
			}

			return $ip;
		}

		/**
		 * Get WooCommerce customer/session ID.
		 *
		 * @return string
		 */
		private function get_woocommerce_customer_id(): string {
			if ( function_exists( 'WC' ) && WC() && WC()->session ) {
				$customer_id = WC()->session->get_customer_id();

				if ( is_scalar( $customer_id ) && '' !== (string) $customer_id ) {
					return (string) $customer_id;
				}
			}

			return 'nosession';
		}
	}
}

WC_Coupon_Attempt_Limiter::instance();
