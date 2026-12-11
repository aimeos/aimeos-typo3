<?php

namespace Aimeos\Aimeos\EventListener;

use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Utility\ArrayUtility;


/**
 * Restricts the plugin flexform settings to the configuration allowed for editors
 *
 * Flexform values are editable by backend editors and the DataHandler also stores
 * fields not defined in the flexform data structure. Therefore, only frontend client
 * and catalog controller settings are accepted to prevent changing e.g. resources or SQL statements.
 */
#[AsEventListener(identifier: 'aimeos/flexform')]
class FlexFormListener
{
    private const ALLOWED = [
        'client/html',
        'client/jsonapi/url',
        'controller/frontend/catalog',
    ];

    private const DENIED = [
        'client/html/account/download/maxcount',
        'client/html/common/cache/force',
    ];


    public function __invoke(\TYPO3\CMS\Extbase\Event\Configuration\BeforeFlexFormConfigurationOverrideEvent $event): void
    {
        if (strtolower($event->getFrameworkConfiguration()['extensionName'] ?? '') !== 'aimeos') {
            return;
        }

        $settings = $event->getFlexFormConfiguration()['settings'] ?? [];
        $settings = is_array($settings) ? $settings : [];

        if (isset($settings['typo3']['tsconfig'])) {
            $tsconfig = \Aimeos\Aimeos\Base::parseTS((string) $settings['typo3']['tsconfig']);
            $settings = array_replace_recursive($settings, $tsconfig);
        }

        // Only settings are used by the Aimeos plugins, persistence and view must not be changed
        $event->setFlexFormConfiguration(['settings' => self::filter($settings)]);
    }


    /**
     * Returns only the allowed settings without the denied ones
     *
     * @param array $settings Multi-dimensional associative list of settings
     * @return array Filtered settings
     */
    public static function filter(array $settings) : array
    {
        $result = [];

        foreach (self::ALLOWED as $path) {
            if (ArrayUtility::isValidPath($settings, $path)) {
                $result = ArrayUtility::setValueByPath($result, $path, ArrayUtility::getValueByPath($settings, $path));
            }
        }

        foreach (self::DENIED as $path) {
            if (ArrayUtility::isValidPath($result, $path)) {
                $result = ArrayUtility::removeByPath($result, $path);
            }
        }

        return $result;
    }
}
