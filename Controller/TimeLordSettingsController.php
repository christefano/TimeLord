<?php

namespace Kanboard\Plugin\TimeLord\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Plugin\TimeLord\Model\Settings;

/**
 * The TimeLord settings page. Admins only (see Plugin.php).
 */
class TimeLordSettingsController extends BaseController
{
    public function index(array $values = array(), $error = '')
    {
        $settings = new Settings($this->container);

        $this->response->html($this->helper->layout->config('TimeLord:settings/index', array(
            'title' => t('Settings').' &gt; TimeLord',
            'chips' => isset($values['chips']) ? $values['chips'] : $settings->chipsText(),
            'error' => $error,
            'defaults' => implode(', ', array_map(array('Kanboard\Plugin\TimeLord\Model\Settings', 'label'), Settings::defaultChips())),
        )));
    }

    public function save()
    {
        $this->checkCSRFForm();
        $values = $this->request->getValues();
        $text = isset($values['chips']) ? (string) $values['chips'] : '';

        // The reset button sends the field empty, which means the defaults.
        if (! empty($values['reset'])) {
            $text = '';
        }

        $error = (new Settings($this->container))->save($text);

        if ($error !== '') {
            return $this->index(array('chips' => $text), $error);
        }

        $this->flash->success(t('Settings saved successfully.'));
        $this->response->redirect($this->helper->url->to('TimeLordSettingsController', 'index', array('plugin' => 'TimeLord')));
    }
}
