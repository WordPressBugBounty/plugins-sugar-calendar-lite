<?php
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template partial: these are file-local view variables, not real globals; prefixing them (e.g. sugar_calendar_*) would hurt readability with no benefit.
use Sugar_Calendar\Block\Common\EventDetailsDisplay;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * One card's details: rows, price line, tags and description.
 *
 * @var array $context Keys: rows (EventDetailLine[]), price (EventDetailLine|null), tags (array[]), description (string), wide (bool), tag_buttons (bool, tag chips filter the block).
 */

if ( empty( $context['rows'] ) && empty( $context['price'] ) && empty( $context['tags'] ) && $context['description'] === '' ) {
	return;
}

$wide        = $context['wide'];
$tag_buttons = ! empty( $context['tag_buttons'] );

?>
<div class="sugar-calendar-event-list-block__details sugar-calendar-scope">
	<div class="sc-reset scf:self-stretch scf:flex scf:flex-col scf:items-start scf:gap-2">
		<?php foreach ( $context['rows'] as $line ) : ?>
			<?php $icon_class = EventDetailsDisplay::icon_class( $line->icon() ); ?>
			<div class="sc-reset scf:self-stretch scf:inline-flex scf:items-start scf:gap-2">
				<div class="sc-reset scf:flex scf:justify-center scf:items-center scf:size-3.5 <?php echo $wide ? 'scf:min-[768px]:size-4' : ''; ?>">
					<?php if ( $icon_class !== '' ) : ?>
						<i class="sc-reset scf:text-center scf:text-[var(--sc-icon)] scf:w-3 <?php echo $line->key() === 'recurrence' ? 'scf:text-xs scf:leading-3' : 'scf:text-sm scf:leading-[14px]'; ?> <?php echo esc_attr( $icon_class ); ?>" aria-hidden="true"></i>
					<?php endif; ?>
				</div>
				<div class="sc-reset scf:flex-1 scf:text-[var(--sc-text-tertiary)] scf:text-[13px] scf:font-medium scf:leading-4 <?php echo $wide ? 'scf:min-[768px]:text-[15px] scf:min-[768px]:leading-[18.15px]' : ''; ?> <?php echo $wide && in_array( $line->key(), [ 'place', 'recurrence' ], true ) ? 'scf:max-[767px]:truncate' : ''; ?>">
					<?php
					foreach ( $line->parts() as $index => $part ) {
						echo $index > 0 ? ', ' : '';

						if ( ! empty( $part['url'] ) ) {
							printf(
								'<a href="%1$s" class="sc-reset scf:hover:underline">%2$s</a>',
								esc_url( $part['url'] ),
								esc_html( $part['text'] )
							);
						} else {
							echo esc_html( $part['text'] );
						}
					}
					?>
				</div>
			</div>
		<?php endforeach; ?>

		<?php if ( $context['description'] !== '' ) : ?>
			<div class="sc-reset scf:self-stretch scf:line-clamp-2 scf:text-[var(--sc-text-primary)] scf:text-sm scf:font-normal scf:leading-5 <?php echo $wide ? 'scf:min-[768px]:text-[15px] scf:min-[768px]:leading-[22px]' : ''; ?>">
				<?php echo wp_kses_post( $context['description'] ); ?>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $context['price'] ) ) : ?>
			<?php // The row sits 20px outside its clipped box, so a part that wraps to a new line hides its dot. ?>
			<div class="sc-reset scf:self-stretch scf:overflow-hidden scf:text-[13px] scf:font-medium scf:leading-[18px]">
				<div class="sc-reset scf:flex scf:flex-wrap scf:items-center scf:-ms-5">
					<?php foreach ( $context['price']->parts() as $index => $part ) : ?>
						<?php if ( $index === 0 ) : ?>
							<div class="sc-reset scf:ps-5 scf:text-[var(--sc-text-heading)]"><?php echo esc_html( $part['text'] ); ?></div>
						<?php else : ?>
							<div class="sc-reset scf:flex scf:items-center scf:gap-2 scf:ps-2">
								<div class="sc-reset scf:shrink-0 scf:size-1 scf:bg-[var(--sc-surface-border)] scf:rounded-full"></div>
								<div class="sc-reset scf:text-[var(--sc-text-tertiary)] scf:text-[11px]"><?php echo esc_html( $part['text'] ); ?></div>
							</div>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</div>
		<?php endif; ?>

		<?php if ( ! empty( $context['tags'] ) ) : ?>
			<div class="sc-reset scf:inline-flex scf:flex-wrap scf:items-start scf:gap-2">
				<?php foreach ( $context['tags'] as $pill ) : ?>
					<?php
					$pill_class  = 'sc-reset scf:min-h-6 scf:px-2 scf:py-1 scf:rounded-[3px] scf:flex scf:justify-center scf:items-center scf:text-xs scf:text-left scf:font-medium scf:leading-[14.65px] ';
					$pill_class .= $pill['color'] === 'blue' ? 'scf:bg-[color-mix(in_srgb,var(--accent-color)_8%,#fff)] scf:text-[var(--accent-color)]' : 'scf:bg-[var(--sc-surface-background-light)] scf:text-[var(--sc-text-tertiary)]';
					$pill_title  = $pill['title'] !== '' ? ' title="' . esc_attr( $pill['title'] ) . '"' : '';
					?>
					<?php if ( $tag_buttons && ! empty( $pill['id'] ) ) : ?>
						<button type="button" data-sc-tag-id="<?php echo esc_attr( (string) $pill['id'] ); ?>" class="<?php echo esc_attr( $pill_class ); ?> scf:cursor-pointer scf:hover:shadow-[inset_0_0_0_100px_rgba(0,0,0,0.05)]"<?php echo $pill_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php echo esc_html( $pill['text'] ); ?></button>
					<?php else : ?>
						<div class="<?php echo esc_attr( $pill_class ); ?>"<?php echo $pill_title; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>><?php echo esc_html( $pill['text'] ); ?></div>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>
	</div>
</div>
