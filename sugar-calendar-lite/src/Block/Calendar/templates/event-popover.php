<?php
use Sugar_Calendar\Block\Common\EventDetailsDisplay;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

$sugar_calendar_popover_icon_sizes = [
	'recurrence' => 'scf:text-xs scf:leading-3',
	'default'    => 'scf:text-sm scf:leading-[14px]',
];

$sugar_calendar_popover_pills = [
	'blue' => 'scf:bg-[color-mix(in_srgb,var(--accent-color)_8%,#fff)] scf:text-[var(--accent-color)]',
	'grey' => 'scf:bg-[var(--sc-surface-background-light)] scf:text-[var(--sc-text-tertiary)]',
];
?>
<div class="sugar-calendar-block__popover__event sugar-calendar-block__popover sugar-calendar-scope" role="popover">
	<div class="sugar-calendar-block__popover__event__container">
		<div class="sugar-calendar-block__popover__event__container__image"></div>
		<div class="sugar-calendar-block__popover__event__container__content">
			<div class="sugar-calendar-block__popover__event__container__content__details">
				<div class="sugar-calendar-block__popover__event__container__content__heading">
					<a href="#" class="sugar-calendar-block__popover__event__container__content__title__link"></a>
					<div class="sugar-calendar-block__popover__event__container__content__date sc-reset scf:self-stretch scf:text-[var(--accent-color)] scf:text-[11px] scf:font-medium scf:leading-[13.31px]"></div>
				</div>
				<div class="sugar-calendar-block__popover__event__container__content__rows sc-reset scf:hidden scf:self-stretch scf:flex-col scf:items-start scf:gap-2" data-calendar-icon="<?php echo esc_attr( EventDetailsDisplay::icon_class( 'calendar' ) ); ?>"></div>
				<div class="sugar-calendar-block__popover__event__container__content__description sc-reset scf:self-stretch scf:max-h-[72px] scf:line-clamp-4 scf:text-[var(--sc-text-secondary)] scf:text-[13px] scf:font-normal scf:leading-[18px]"></div>
				<div class="sugar-calendar-block__popover__event__container__content__price sc-reset scf:hidden scf:self-stretch scf:items-center scf:gap-2"></div>
				<div class="sugar-calendar-block__popover__event__container__content__tags sc-reset scf:hidden scf:flex-wrap scf:items-start scf:gap-2"></div>
			</div>
			<a href="#" class="sugar-calendar-block__popover__event__container__content__cta" style="display: none;"></a>
		</div>
	</div>
	<?php foreach ( $sugar_calendar_popover_icon_sizes as $sugar_calendar_popover_key => $sugar_calendar_popover_icon_size ) : ?>
		<template data-sc-popover-row="<?php echo esc_attr( $sugar_calendar_popover_key ); ?>">
			<div class="sc-reset scf:self-stretch scf:inline-flex scf:items-start scf:gap-2">
				<div class="sc-reset scf:flex scf:justify-center scf:items-center scf:size-3.5">
					<i aria-hidden="true" class="sugar-calendar-block__popover__event__icon sc-reset scf:text-center scf:text-[var(--sc-icon)] scf:w-3 <?php echo esc_attr( $sugar_calendar_popover_icon_size ); ?>"></i>
				</div>
				<div class="sugar-calendar-block__popover__event__container__content__rows__text sc-reset scf:flex-1 scf:text-[var(--sc-text-tertiary)] scf:text-[13px] scf:font-medium scf:leading-4"></div>
			</div>
		</template>
	<?php endforeach; ?>
	<template data-sc-popover-part="price">
		<div class="sc-reset scf:text-[var(--sc-text-heading)] scf:text-[13px] scf:font-medium scf:leading-[18px]"></div>
	</template>
	<template data-sc-popover-part="dot">
		<div class="sc-reset scf:size-1 scf:bg-[var(--sc-surface-border)] scf:rounded-full"></div>
	</template>
	<template data-sc-popover-part="spots">
		<div class="sc-reset scf:text-[var(--sc-text-tertiary)] scf:text-[11px] scf:font-medium scf:leading-[18px]"></div>
	</template>
	<?php foreach ( $sugar_calendar_popover_pills as $sugar_calendar_popover_color => $sugar_calendar_popover_pill ) : ?>
		<template data-sc-popover-pill="<?php echo esc_attr( $sugar_calendar_popover_color ); ?>">
			<span class="sc-reset scf:min-h-6 scf:px-2 scf:py-1 scf:rounded-[3px] scf:inline-flex scf:justify-center scf:items-center scf:text-xs scf:text-left scf:font-medium scf:leading-[14.65px] <?php echo esc_attr( $sugar_calendar_popover_pill ); ?>"></span>
		</template>
	<?php endforeach; ?>
</div>
