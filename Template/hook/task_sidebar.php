<?php
$tlProjectId = (int) $task['project_id'];
$tlRole = $tlProjectId > 0 ? $this->projectRole->getProjectUserRole($tlProjectId) : '';
$tlCan = $tlProjectId > 0 && ($this->user->isAdmin() || (! empty($tlRole) && $tlRole !== \Kanboard\Core\Security\Role::PROJECT_VIEWER));
?>
<?php if ($tlCan): ?>
<li>
    <a href="#" data-timelord-task="<?= (int) $task['id'] ?>"><i class="fa fa-clock-o fa-fw" aria-hidden="true"></i> <?= t('Log time') ?></a>
</li>
<?php endif ?>
