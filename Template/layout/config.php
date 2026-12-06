<?php if ($this->user->getId() > 0): ?>
<?php
$tlConfig = array(
    'search' => $this->url->to('TimeLordController', 'search', array('plugin' => 'TimeLord')),
    'recent' => $this->url->to('TimeLordController', 'recent', array('plugin' => 'TimeLord')),
    'fields' => $this->url->to('TimeLordController', 'fields', array('plugin' => 'TimeLord')),
    'log' => $this->url->to('TimeLordController', 'log', array('plugin' => 'TimeLord')),
    'undo' => $this->url->to('TimeLordController', 'undo', array('plugin' => 'TimeLord')),
    'csrf' => $this->app->getToken()->getReusableCSRFToken(),
    'chips' => $this->helper->timeLord->chips(),
    // Only an admin gets the link, so the KanDo action shows only for someone who can open the page.
    'settings' => $this->user->isAdmin() ? $this->url->to('TimeLordSettingsController', 'index', array('plugin' => 'TimeLord')) : '',
    'strings' => array(
        'title' => t('Log time'),
        'close' => t('Close'),
        'find' => t('Find a task by number, subject, or project'),
        'searching' => t('Searching'),
        'none' => t('No tasks found'),
        'spent' => t('Time spent'),
        'spentHint' => t('1h 30m'),
        'estimated' => t('Estimated'),
        'estimatedHint' => t('Leave empty to keep'),
        'submit' => t('Log time'),
        'change' => t('Change task'),
        'recent' => t('Recently logged'),
        'noRecent' => t('Nothing logged yet.'),
        'today' => t('Today'),
        'undo' => t('Undo'),
        'undone' => t('Undone'),
        'again' => t('Log again'),
        'logged' => t('logged'),
        'spentSoFar' => t('spent'),
        'estimatedSoFar' => t('estimated'),
        'closedTask' => t('closed'),
        'reload' => t('Reload the page and try again.'),
        'error' => t('Something went wrong.'),
        'undoLast' => t('Undo last logged time'),
        'settingsCommand' => t('TimeLord settings'),
        'recentCommand' => t('Recently logged time'),
        'comment' => t('Comment'),
        'cancel' => t('Cancel'),
        'undoConfirm' => t('Undo the last logged time?'),
        'commentHint' => t('Add a comment (optional)'),
    ),
);
?>
<script type="application/json" id="timelord-config"><?= json_encode($tlConfig, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif ?>
