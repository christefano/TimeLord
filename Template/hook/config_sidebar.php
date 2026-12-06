<li <?= $this->app->checkMenuSelection('TimeLordSettingsController', '', 'TimeLord') ?>>
    <?= $this->url->link('TimeLord', 'TimeLordSettingsController', 'index', array('plugin' => 'TimeLord')) ?>
</li>
