<?php
/**
 * Age verification status and reset on the WordPress user profile screen.
 *
 * @package AgeOnce_Verification
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AgeOnce_User_Profile {

	public function __construct() {
		add_action( 'show_user_profile', array( $this, 'render_section' ) );
		add_action( 'edit_user_profile', array( $this, 'render_section' ) );
		add_action( 'personal_options_update', array( $this, 'handle_save' ) );
		add_action( 'edit_user_profile_update', array( $this, 'handle_save' ) );
	}

	/**
	 * Whether the current admin may see and reset verification for a user.
	 *
	 * @param int $user_id Profile owner.
	 * @return bool
	 */
	private function can_manage( $user_id ) {
		return current_user_can( 'manage_options' ) && current_user_can( 'edit_user', $user_id );
	}

	/**
	 * Nonce action for a profile.
	 *
	 * @param int $user_id Profile owner.
	 * @return string
	 */
	private function nonce_action( $user_id ) {
		return 'ageonce_reset_user_' . absint( $user_id );
	}

	/**
	 * Show the stored verification and a reset checkbox.
	 *
	 * @param WP_User $user Profile owner.
	 */
	public function render_section( $user ) {
		if ( ! ( $user instanceof WP_User ) || ! $this->can_manage( $user->ID ) ) {
			return;
		}

		$status       = get_user_meta( $user->ID, '_ageonce_status', true );
		$is_verified  = ( 'verified' === $status );
		$required_age = absint( get_user_meta( $user->ID, '_ageonce_required_age', true ) );
		$verified_at  = get_user_meta( $user->ID, '_ageonce_timestamp', true );
		$transaction  = get_user_meta( $user->ID, '_ageonce_transaction_id', true );
		?>
		<h2><?php esc_html_e( 'AgeOnce age verification', 'age-verification-with-ageonce' ); ?></h2>
		<table class="form-table" role="presentation">
			<tr>
				<th><?php esc_html_e( 'Status', 'age-verification-with-ageonce' ); ?></th>
				<td><?php echo $is_verified ? esc_html__( 'Verified', 'age-verification-with-ageonce' ) : esc_html__( 'Not verified', 'age-verification-with-ageonce' ); ?></td>
			</tr>
			<?php if ( $is_verified ) : ?>
			<tr>
				<th><?php esc_html_e( 'Highest verified age', 'age-verification-with-ageonce' ); ?></th>
				<td><?php echo $required_age > 0 ? esc_html( $required_age . '+' ) : '&mdash;'; ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Last verification', 'age-verification-with-ageonce' ); ?></th>
				<td><?php echo ( is_string( $verified_at ) && '' !== $verified_at ) ? esc_html( $verified_at ) : '&mdash;'; ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Transaction ID', 'age-verification-with-ageonce' ); ?></th>
				<td><?php echo ( is_string( $transaction ) && '' !== $transaction ) ? '<code>' . esc_html( $transaction ) . '</code>' : '&mdash;'; ?></td>
			</tr>
			<tr>
				<th><?php esc_html_e( 'Reset', 'age-verification-with-ageonce' ); ?></th>
				<td>
					<?php wp_nonce_field( $this->nonce_action( $user->ID ), 'ageonce_reset_nonce' ); ?>
					<label for="ageonce_reset_verification">
						<input type="checkbox" name="ageonce_reset_verification" id="ageonce_reset_verification" value="1">
						<?php esc_html_e( 'Reset this account\'s age verification', 'age-verification-with-ageonce' ); ?>
					</label>
					<p class="description"><?php esc_html_e( 'The next restricted page or checkout asks this person to verify again, on every device. Past orders keep their own records.', 'age-verification-with-ageonce' ); ?></p>
				</td>
			</tr>
			<?php endif; ?>
		</table>
		<?php
	}

	/**
	 * Reset the verification when the checkbox was ticked.
	 *
	 * @param int $user_id Profile owner.
	 */
	public function handle_save( $user_id ) {
		$user_id = absint( $user_id );
		if ( $user_id <= 0 || ! $this->can_manage( $user_id ) ) {
			return;
		}

		if ( empty( $_POST['ageonce_reset_verification'] ) ) {
			return;
		}

		$nonce = isset( $_POST['ageonce_reset_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ageonce_reset_nonce'] ) ) : '';
		if ( '' === $nonce || ! wp_verify_nonce( $nonce, $this->nonce_action( $user_id ) ) ) {
			return;
		}

		AgeOnce_API::reset_user_verification( $user_id );
	}
}
