<?php
/**
 * Settings screen: the effect catalogue, page transitions and the site-wide
 * motion defaults with a live preview. Three tabs; without JavaScript every
 * panel simply shows one under the other.
 *
 * @package qaiyo-motion
 *
 * @var list<array{title:string,icon:string,fields:array<string,array{0:string,1:string,2:string,3:string}>}>          $qaimo_cards         Settings cards.
 * @var list<array{effect:string,label:string,kind:string}>                                                           $qaimo_samples       Preview samples.
 * @var bool                                                                                                          $qaimo_pro_active    Whether Pro is active.
 * @var list<array{id:string,title:string,text:string}>                                                   $qaimo_pro_features  What Pro adds.
 * @var string                                                                                                        $qaimo_upgrade_url   Product page.
 * @var array<string,float|string>                                                                                    $qaimo_settings      Current settings.
 * @var array<string,float|string>                                                                                    $qaimo_defaults      Shipped defaults.
 * @var array<string,array{0:float,1:float,2:float,3:float}>                                                          $qaimo_limits        Number limits by control key.
 * @var array<string,string>                                                                                          $qaimo_easings       Easing slug => label.
 * @var string                                                                                                        $qaimo_option        Option name.
 * @var string                                                                                                        $qaimo_group         Settings group.
 * @var string                                                                                                        $qaimo_greeting_name Current user's first name.
 * @var list<array{id:string,group:string,tier:string,title:string,text:string,where:string,demo:string,browsers:string}> $qaimo_showcase      Effect catalogue.
 * @var array<string,string>                                                                                          $qaimo_groups        Catalogue groups.
 * @var array<string,string>                                                                                          $qaimo_pt_styles     Page transition styles on this site.
 */

defined( 'ABSPATH' ) || exit;

// Form values: a dot decimal, as <input type="number"> expects.
$qaimo_num = static function ( float|string $value ): string {
	return rtrim( rtrim( number_format( (float) $value, 2, '.', '' ), '0' ), '.' );
};

// Text for people: the site's own decimal separator (1,2 in Hungarian).
$qaimo_num_i18n = static function ( float|string $value ): string {
	$value    = round( (float) $value, 2 );
	$decimals = (float) floor( $value ) === $value ? 0 : ( round( $value, 1 ) === $value ? 1 : 2 );
	return number_format_i18n( $value, $decimals );
};

// One number field row: label, input with unit, help with the default.
$qaimo_field_row = static function ( string $key, string $label, string $limit_key, string $unit, string $help ) use ( $qaimo_settings, $qaimo_defaults, $qaimo_limits, $qaimo_option, $qaimo_num, $qaimo_num_i18n ): void {
	if ( ! isset( $qaimo_limits[ $limit_key ], $qaimo_settings[ $key ], $qaimo_defaults[ $key ] ) ) {
		return;
	}
	$id    = 'qaimo-' . str_replace( '_', '-', $key );
	$limit = $qaimo_limits[ $limit_key ];
	?>
	<div class="qaimo-row">
		<label class="qaimo-row-label" for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<div class="qaimo-row-control">
			<span class="qaimo-number">
				<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $qaimo_option . '[' . $key . ']' ); ?>"
					value="<?php echo esc_attr( $qaimo_num( $qaimo_settings[ $key ] ) ); ?>"
					min="<?php echo esc_attr( $qaimo_num( $limit[0] ) ); ?>" max="<?php echo esc_attr( $qaimo_num( $limit[1] ) ); ?>" step="<?php echo esc_attr( $qaimo_num( $limit[2] ) ); ?>"
					data-qaimo-field="<?php echo esc_attr( $key ); ?>"
					aria-describedby="<?php echo esc_attr( $id . '-help' ); ?>" required />
				<span class="qaimo-unit"><?php echo esc_html( $unit ); ?></span>
			</span>
			<p class="description" id="<?php echo esc_attr( $id . '-help' ); ?>">
				<?php
				echo esc_html( $help );
				echo '' !== $help ? ' ' : '';
				/* translators: %s: default value with its unit, e.g. "1.2 seconds". */
				printf( esc_html__( 'Default: %s.', 'qaiyo-motion' ), esc_html( $qaimo_num_i18n( $qaimo_defaults[ $key ] ) . ' ' . $unit ) );
				?>
			</p>
		</div>
	</div>
	<?php
};

$qaimo_counts = array_count_values( array_column( $qaimo_showcase, 'group' ) );
$qaimo_pt_on  = 'none' !== $qaimo_settings['pt_style'];
?>
<div class="wrap qaimo-wrap">
	<hr class="wp-header-end" />
	<header class="qaimo-head">
		<div>
			<p class="qaimo-greeting">
				<?php
				/* translators: %s: current user's first name. */
				printf( esc_html__( 'Hi, %s!', 'qaiyo-motion' ), esc_html( $qaimo_greeting_name ) );
				?>
				<span class="qaimo-wave" aria-hidden="true">&#128075;</span>
			</p>
			<h1>
				<span class="qaimo-brand">Qaiyo</span>
				Motion
				<span class="qaimo-version">v<?php echo esc_html( QAIMO_VERSION ); ?></span>
				<?php if ( $qaimo_pro_active ) : ?>
					<span class="qaimo-pro-badge">PRO</span>
				<?php endif; ?>
			</h1>
			<p class="qaimo-description"><?php esc_html_e( 'Motion, glass and colour for your Bricks elements, set in the builder with a few clicks. Here you find every effect, the page transitions and the site-wide defaults.', 'qaiyo-motion' ); ?></p>
		</div>
		<ul class="qaimo-stats" aria-label="<?php esc_attr_e( 'At a glance', 'qaiyo-motion' ); ?>">
			<li><strong><?php echo esc_html( (string) count( $qaimo_showcase ) ); ?></strong> <?php esc_html_e( 'effects and extras', 'qaiyo-motion' ); ?></li>
			<li><strong><?php echo esc_html( $qaimo_pro_active ? __( 'Pro', 'qaiyo-motion' ) : __( 'Free', 'qaiyo-motion' ) ); ?></strong> <?php esc_html_e( 'edition', 'qaiyo-motion' ); ?></li>
			<li><strong><?php echo esc_html( $qaimo_pt_on ? ( $qaimo_pt_styles[ (string) $qaimo_settings['pt_style'] ] ?? '' ) : __( 'Off', 'qaiyo-motion' ) ); ?></strong> <?php esc_html_e( 'page transition', 'qaiyo-motion' ); ?></li>
		</ul>
	</header>

	<?php settings_errors(); ?>

	<nav class="nav-tab-wrapper qaimo-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Qaiyo Motion', 'qaiyo-motion' ); ?>" hidden>
		<a href="#effects" class="nav-tab nav-tab-active" role="tab" id="qaimo-tab-effects" aria-controls="qaimo-panel-effects" aria-selected="true" data-qaimo-tab="effects">
			<span class="dashicons dashicons-images-alt2" aria-hidden="true"></span><?php esc_html_e( 'Effects', 'qaiyo-motion' ); ?>
			<span class="qaimo-tab-count"><?php echo esc_html( (string) count( $qaimo_showcase ) ); ?></span>
		</a>
		<a href="#transitions" class="nav-tab" role="tab" id="qaimo-tab-transitions" aria-controls="qaimo-panel-transitions" aria-selected="false" tabindex="-1" data-qaimo-tab="transitions">
			<span class="dashicons dashicons-slides" aria-hidden="true"></span><?php esc_html_e( 'Page transitions', 'qaiyo-motion' ); ?>
		</a>
		<a href="#defaults" class="nav-tab" role="tab" id="qaimo-tab-defaults" aria-controls="qaimo-panel-defaults" aria-selected="false" tabindex="-1" data-qaimo-tab="defaults">
			<span class="dashicons dashicons-admin-settings" aria-hidden="true"></span><?php esc_html_e( 'Defaults', 'qaiyo-motion' ); ?>
		</a>
	</nav>

	<section class="qaimo-panel" id="qaimo-panel-effects" role="tabpanel" aria-labelledby="qaimo-tab-effects" data-qaimo-panel="effects">
		<p class="qaimo-panel-intro"><?php esc_html_e( 'Most effects work in every current browser, on computers and phones alike. Where a browser cannot do something, the card says so; the element then simply shows as you designed it.', 'qaiyo-motion' ); ?></p>

		<div class="qaimo-filter" role="group" aria-label="<?php esc_attr_e( 'Show effects', 'qaiyo-motion' ); ?>" hidden>
			<button type="button" class="qaimo-chip" data-qaimo-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'qaiyo-motion' ); ?> <span><?php echo esc_html( (string) count( $qaimo_showcase ) ); ?></span></button>
			<?php foreach ( $qaimo_groups as $qaimo_slug => $qaimo_label ) : ?>
				<button type="button" class="qaimo-chip" data-qaimo-filter="<?php echo esc_attr( $qaimo_slug ); ?>" aria-pressed="false"><?php echo esc_html( $qaimo_label ); ?> <span><?php echo esc_html( (string) ( $qaimo_counts[ $qaimo_slug ] ?? 0 ) ); ?></span></button>
			<?php endforeach; ?>
		</div>

		<div class="qaimo-fx-grid">
			<?php foreach ( $qaimo_showcase as $qaimo_item ) : ?>
				<article class="qaimo-fx" data-qaimo-group="<?php echo esc_attr( $qaimo_item['group'] ); ?>">
					<div class="qaimo-fx-demo qaimo-demo-<?php echo esc_attr( $qaimo_item['demo'] ); ?>" aria-hidden="true">
						<span class="d1"></span><span class="d2"></span><span class="d3"></span><span class="d4"></span>
					</div>
					<div class="qaimo-fx-body">
						<h3>
							<?php echo esc_html( $qaimo_item['title'] ); ?>
							<?php if ( 'pro' === $qaimo_item['tier'] ) : ?>
								<span class="qaimo-tier qaimo-tier-pro">PRO</span>
							<?php else : ?>
								<span class="qaimo-tier"><?php esc_html_e( 'Free', 'qaiyo-motion' ); ?></span>
							<?php endif; ?>
						</h3>
						<p><?php echo esc_html( $qaimo_item['text'] ); ?></p>
						<?php if ( '' !== $qaimo_item['browsers'] ) : ?>
							<p class="qaimo-fx-browsers"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span><span class="screen-reader-text"><?php esc_html_e( 'Browsers:', 'qaiyo-motion' ); ?> </span><?php echo esc_html( $qaimo_item['browsers'] ); ?></span></p>
						<?php endif; ?>
						<p class="qaimo-fx-where"><span class="dashicons dashicons-location" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Where:', 'qaiyo-motion' ); ?> </span><?php echo esc_html( $qaimo_item['where'] ); ?></p>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
		<?php if ( ! $qaimo_pro_active ) : ?>
			<section class="qaimo-card qaimo-pro-card" aria-labelledby="qaimo-pro-title">
				<h2 id="qaimo-pro-title"><span class="qaimo-panel-icon" aria-hidden="true"><span class="dashicons dashicons-star-filled"></span></span><?php esc_html_e( 'Qaiyo Motion Pro', 'qaiyo-motion' ); ?></h2>
				<p class="description"><?php esc_html_e( 'A separate add-on with more ways to move. Install it next to this plugin and these appear in the Bricks builder:', 'qaiyo-motion' ); ?></p>
				<ul class="qaimo-pro-list">
					<?php foreach ( $qaimo_pro_features as $qaimo_feature ) : ?>
						<li><strong><?php echo esc_html( $qaimo_feature['title'] ); ?></strong> <?php echo esc_html( $qaimo_feature['text'] ); ?></li>
					<?php endforeach; ?>
				</ul>
				<p><a class="button button-primary" href="<?php echo esc_url( $qaimo_upgrade_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'See Qaiyo Motion Pro', 'qaiyo-motion' ); ?></a></p>
			</section>
		<?php endif; ?>
	</section>

	<form method="post" action="options.php" class="qaimo-form" id="qaimo-settings-form">
		<?php settings_fields( $qaimo_group ); ?>

		<section class="qaimo-panel" id="qaimo-panel-transitions" role="tabpanel" aria-labelledby="qaimo-tab-transitions" data-qaimo-panel="transitions">
			<div class="qaimo-layout">
				<div class="qaimo-main">
					<div class="qaimo-card">
						<h2><span class="qaimo-panel-icon" aria-hidden="true"><span class="dashicons dashicons-slides"></span></span><?php esc_html_e( 'Page transitions', 'qaiyo-motion' ); ?></h2>
						<p class="description"><?php esc_html_e( 'When a visitor goes from one page of the site to another, the change is animated, like slides in a presentation. It uses the browser’s own page transitions: nothing else on the site changes, and browsers that do not have them yet (Firefox for now) simply change pages as before. With reduced motion pages always change at once.', 'qaiyo-motion' ); ?></p>
						<p class="qaimo-browsers-box"><span class="dashicons dashicons-info-outline" aria-hidden="true"></span><span><strong><?php esc_html_e( 'Browsers:', 'qaiyo-motion' ); ?></strong> <?php esc_html_e( 'Chrome and Edge 126+, Safari 18.2+ (on iPhone and iPad every browser from iOS 18.2), Chrome on Android 126+. Firefox: pages change at once, without the animation.', 'qaiyo-motion' ); ?> <?php esc_html_e( 'A page of its own can switch the transition off (or, with Pro, pick a style of its own) in Bricks: Page settings → Page transition.', 'qaiyo-motion' ); ?></span></p>

						<fieldset class="qaimo-styles">
							<legend class="qaimo-row-label"><?php esc_html_e( 'Transition', 'qaiyo-motion' ); ?></legend>
							<label class="qaimo-style">
								<input type="radio" name="<?php echo esc_attr( $qaimo_option . '[pt_style]' ); ?>" value="none" data-qaimo-field="pt_style" <?php checked( 'none', $qaimo_settings['pt_style'] ); ?> />
								<span class="qaimo-style-demo qaimo-pt-none" aria-hidden="true"><i></i><b></b></span>
								<span class="qaimo-style-name"><?php esc_html_e( 'Off', 'qaiyo-motion' ); ?></span>
							</label>
							<?php foreach ( $qaimo_pt_styles as $qaimo_slug => $qaimo_label ) : ?>
								<label class="qaimo-style">
									<input type="radio" name="<?php echo esc_attr( $qaimo_option . '[pt_style]' ); ?>" value="<?php echo esc_attr( $qaimo_slug ); ?>" data-qaimo-field="pt_style" <?php checked( $qaimo_slug, $qaimo_settings['pt_style'] ); ?> />
									<span class="qaimo-style-demo qaimo-pt-<?php echo esc_attr( $qaimo_slug ); ?>" aria-hidden="true"><i></i><b></b></span>
									<span class="qaimo-style-name"><?php echo esc_html( $qaimo_label ); ?></span>
								</label>
							<?php endforeach; ?>
						</fieldset>

						<?php
						$qaimo_field_row( 'pt_duration', __( 'Duration', 'qaiyo-motion' ), 'qaimoPtDuration', __( 'seconds', 'qaiyo-motion' ), __( 'Short is best: the next page is already waiting.', 'qaiyo-motion' ) );
						?>
						<div class="qaimo-row">
							<span class="qaimo-row-label"><?php esc_html_e( 'Site header', 'qaiyo-motion' ); ?></span>
							<div class="qaimo-row-control">
								<input type="hidden" name="<?php echo esc_attr( $qaimo_option . '[pt_header]' ); ?>" value="0" />
								<label class="qaimo-toggle">
									<input type="checkbox" name="<?php echo esc_attr( $qaimo_option . '[pt_header]' ); ?>" value="1" <?php checked( '1', $qaimo_settings['pt_header'] ); ?> />
									<span><?php esc_html_e( 'Keep the Bricks header in place while the page changes under it', 'qaiyo-motion' ); ?></span>
								</label>
							</div>
						</div>
					</div>
				</div>
				<aside class="qaimo-card qaimo-preview" aria-labelledby="qaimo-pt-preview-title">
					<h2 id="qaimo-pt-preview-title"><span class="qaimo-panel-icon" aria-hidden="true"><span class="dashicons dashicons-controls-play"></span></span><?php esc_html_e( 'Preview', 'qaiyo-motion' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Plays the chosen transition between two pages, before you save.', 'qaiyo-motion' ); ?></p>
					<div class="qaimo-pt-stage" data-qaimo-pt-stage>
						<div class="qaimo-pt-page qaimo-pt-a"><span></span><i></i><i></i><i></i></div>
						<div class="qaimo-pt-page qaimo-pt-b"><span></span><i></i><i></i><i></i></div>
					</div>
					<p class="qaimo-preview-actions"><button type="button" class="button" data-qaimo-pt-play><?php esc_html_e( 'Play the transition', 'qaiyo-motion' ); ?></button></p>
				</aside>
			</div>
		</section>

		<section class="qaimo-panel" id="qaimo-panel-defaults" role="tabpanel" aria-labelledby="qaimo-tab-defaults" data-qaimo-panel="defaults">
			<p class="qaimo-panel-intro"><?php esc_html_e( 'Site-wide defaults for the motion effects. An element in Bricks uses these whenever its own field is left empty; a value set on the element always wins.', 'qaiyo-motion' ); ?></p>
			<div class="qaimo-layout">
				<div class="qaimo-main">
					<?php foreach ( $qaimo_cards as $qaimo_card ) : ?>
						<div class="qaimo-card">
							<h2>
								<span class="qaimo-panel-icon" aria-hidden="true"><span class="dashicons <?php echo esc_attr( $qaimo_card['icon'] ); ?>"></span></span>
								<?php echo esc_html( $qaimo_card['title'] ); ?>
							</h2>
							<?php foreach ( $qaimo_card['fields'] as $qaimo_key => $qaimo_field ) : ?>
								<?php $qaimo_field_row( $qaimo_key, $qaimo_field[0], $qaimo_field[1], $qaimo_field[2], $qaimo_field[3] ); ?>
							<?php endforeach; ?>
							<?php if ( 'dashicons-admin-settings' === $qaimo_card['icon'] ) : ?>
								<div class="qaimo-row">
									<label class="qaimo-row-label" for="qaimo-ease"><?php esc_html_e( 'Easing', 'qaiyo-motion' ); ?></label>
									<div class="qaimo-row-control">
										<select id="qaimo-ease" name="<?php echo esc_attr( $qaimo_option . '[ease]' ); ?>" data-qaimo-field="ease" aria-describedby="qaimo-ease-help">
											<?php foreach ( $qaimo_easings as $qaimo_slug => $qaimo_label ) : ?>
												<option value="<?php echo esc_attr( $qaimo_slug ); ?>" <?php selected( $qaimo_settings['ease'], $qaimo_slug ); ?>><?php echo esc_html( $qaimo_label ); ?></option>
											<?php endforeach; ?>
										</select>
										<p class="description" id="qaimo-ease-help"><?php esc_html_e( 'How the movement slows down, for Reveal, Text lines and Stagger. Soft finish suits most designs.', 'qaiyo-motion' ); ?></p>
									</div>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</div>

				<aside class="qaimo-card qaimo-preview" aria-labelledby="qaimo-preview-title">
					<h2 id="qaimo-preview-title">
						<span class="qaimo-panel-icon" aria-hidden="true"><span class="dashicons dashicons-controls-play"></span></span>
						<?php esc_html_e( 'Preview', 'qaiyo-motion' ); ?>
					</h2>
					<p class="description"><?php esc_html_e( 'Plays with the values in the form, before you save.', 'qaiyo-motion' ); ?></p>
					<div class="qaimo-stage">
						<?php foreach ( $qaimo_samples as $qaimo_sample ) : ?>
							<?php if ( 'list' === $qaimo_sample['kind'] ) : ?>
								<div class="qaimo-sample qaimo-sample-stagger" data-qaimo-sample="<?php echo esc_attr( $qaimo_sample['effect'] ); ?>"><span></span><span></span><span></span><span></span></div>
							<?php elseif ( 'text' === $qaimo_sample['kind'] ) : ?>
								<p class="qaimo-sample qaimo-sample-text" data-qaimo-sample="<?php echo esc_attr( $qaimo_sample['effect'] ); ?>"><?php esc_html_e( 'Text lines rise one after the other from behind an invisible mask, each a little later than the one before.', 'qaiyo-motion' ); ?></p>
							<?php elseif ( 'image' === $qaimo_sample['kind'] ) : ?>
								<div class="qaimo-sample qaimo-sample-clip" data-qaimo-sample="<?php echo esc_attr( $qaimo_sample['effect'] ); ?>"><span><?php echo esc_html( $qaimo_sample['label'] ); ?></span></div>
							<?php else : ?>
								<div class="qaimo-sample qaimo-sample-box" data-qaimo-sample="<?php echo esc_attr( $qaimo_sample['effect'] ); ?>"><?php echo esc_html( $qaimo_sample['label'] ); ?></div>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
					<p class="qaimo-preview-actions">
						<?php foreach ( $qaimo_samples as $qaimo_sample ) : ?>
							<button type="button" class="button" data-qaimo-play="<?php echo esc_attr( $qaimo_sample['effect'] ); ?>">
								<?php
								/* translators: %s: effect name, e.g. "Reveal". */
								printf( esc_html__( 'Play: %s', 'qaiyo-motion' ), esc_html( $qaimo_sample['label'] ) );
								?>
							</button>
						<?php endforeach; ?>
					</p>
					<div class="qaimo-glass-scene">
						<div class="qaimo-glass-sample" data-qaimo-glass-sample><?php esc_html_e( 'Glass', 'qaiyo-motion' ); ?></div>
					</div>
					<p class="description"><?php esc_html_e( 'The glass sample follows the blur in the form as you type.', 'qaiyo-motion' ); ?></p>
				</aside>
			</div>
		</section>

		<div class="qaimo-savebar" data-qaimo-savebar>
			<?php submit_button( __( 'Save settings', 'qaiyo-motion' ), 'primary', 'submit', false ); ?>
			<button type="submit" class="button" name="<?php echo esc_attr( $qaimo_option . '[reset]' ); ?>" value="1" formnovalidate><?php esc_html_e( 'Reset to the tuned defaults', 'qaiyo-motion' ); ?></button>
		</div>
	</form>

	<p class="qaimo-footer">
		<?php
		echo wp_kses_post(
			sprintf(
				/* translators: 1: plugin name, 2: version number, 3: linked "Qaiyo" brand name */
				esc_html__( 'Qaiyo %1$s v%2$s — Made by %3$s', 'qaiyo-motion' ),
				'Motion',
				esc_html( QAIMO_VERSION ),
				'<a href="https://qaiyo-plugins.com" target="_blank" rel="noopener noreferrer">Qaiyo</a>'
			)
		);
		?>
	</p>
</div>
