<?php

namespace Kanboard\Plugin\TimeLord;

use Kanboard\Core\Plugin\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Core\Translator;
use Kanboard\Plugin\TimeLord\Helper\TimeLordHelper;

/**
 * TimeLord: log time spent and estimated on any task from a small dialog, without leaving the page.
 * It changes no core file and overrides no template or service. It writes core's own task fields
 * (time_spent and time_estimated) and keeps its own log so each entry can be undone.
 */
class Plugin extends Base
{
    const NAME = 'TimeLord';

    public function initialize()
    {
        // The controller checks the project role of the task itself, since core's default (project viewer)
        // is too wide for an action that writes.
        $this->hook->on('template:layout:css', array('template' => 'plugins/TimeLord/Assets/timelord.css'));
        $this->hook->on('template:layout:js', array('template' => 'plugins/TimeLord/Assets/timelord.js'));
        $this->template->hook->attach('template:layout:head', 'TimeLord:layout/config');
        $this->template->hook->attach('template:task:sidebar:after-add-comment', 'TimeLord:hook/task_sidebar');
        $this->template->hook->attach('template:project:sidebar', 'TimeLord:hook/project_sidebar');

        // The settings page (quick-add times). Admins only, like core's own settings pages.
        $this->helper->register('timeLord', TimeLordHelper::class);
        $this->applicationAccessMap->add('TimeLordSettingsController', '*', Role::APP_ADMIN);
        $this->route->addRoute('/settings/timelord', 'TimeLordSettingsController', 'index', 'TimeLord');
        $this->template->hook->attach('template:config:sidebar', 'TimeLord:hook/config_sidebar');
    }

    public function onStartup()
    {
        Translator::load($this->languageModel->getCurrentLanguage(), __DIR__.'/Locale');
    }

    public function getPluginName()
    {
        return self::NAME;
    }

    public function getPluginDescription()
    {
        return t('Find a task and log time spent or estimated from a dialog, with undo and a list of recent entries.');
    }

    public function getPluginAuthor()
    {
        return 'Christefano Reyes';
    }

    public function getPluginVersion()
    {
        return '1.0.0';
    }

    public function getPluginHomepage()
    {
        return 'https://largerobot.com/';
    }

    public function getCompatibleVersion()
    {
        return '>=1.2.55';
    }
}
