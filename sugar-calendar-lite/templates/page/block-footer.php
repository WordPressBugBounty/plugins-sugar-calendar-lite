<?php
/**
 * Page shell on block themes, after the content: the theme's footer part and the closing tags.
 *
 * Copy to `{theme}/sugar-calendar/page/block-footer.php` to override.
 *
 * @version 3.20.0
 *
 * Available variables:
 *
 * @var string $footer The theme's footer template part, rendered.
 */

defined( 'ABSPATH' ) || exit;
?>
</main>
<footer class="wp-block-template-part"><?php echo $footer; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered block markup. ?></footer>
</div>
<?php wp_footer(); ?>
</body>
</html>
