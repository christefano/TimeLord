<?php

namespace Kanboard\Plugin\TimeLord\Helper;

use Kanboard\Core\Base;
use Kanboard\Plugin\TimeLord\Model\Settings;

/**
 * Template helper: the quick-add times for the dialog (templates reach helpers, not models).
 */
class TimeLordHelper extends Base
{
    /** [label, minutes] pairs. */
    public function chips()
    {
        return (new Settings($this->container))->chipPairs();
    }
}
