<?php
declare(strict_types=1);

namespace RakeshJakhar\LogCleaner\Model\Config\Source;

use Magento\Framework\Option\ArrayInterface;
use RakeshJakhar\LogCleaner\Model\Config;

class Mode implements ArrayInterface
{
    public function toOptionArray(): array
    {
        return [
            ['value' => Config::MODE_TRUNCATE, 'label' => __('Truncate File Contents (Recommended)')],
            ['value' => Config::MODE_DELETE, 'label' => __('Delete File')],
        ];
    }
}
