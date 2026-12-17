<?php
/**
 * Page shell on block themes, up to the content: the document head, the body and the theme's header part.
 *
 * Copy to `{theme}/sugar-calendar/page/block-header.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var string $header The theme's header template part, rendered.
 */

defined( 'ABSPATH' ) || exit;
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div class="wp-site-blocks">
<header class="wp-block-template-part"><?php echo $header; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block markup. ?></header>
<main>
