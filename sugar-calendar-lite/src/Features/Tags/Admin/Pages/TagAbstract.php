<?php

namespace Sugar_Calendar\Features\Tags\Admin\Pages;

use Sugar_Calendar\Admin\Pages\Terms\TermPageAbstract;

/**
 * Tag Add/Edit page base, kept for code that extends it: extend `TermNewAbstract` or `TermEditAbstract` instead.
 *
 * @since 3.7.0
 * @deprecated 3.19.0
 */
abstract class TagAbstract extends TermPageAbstract {

	use EventTagsPage;
}
