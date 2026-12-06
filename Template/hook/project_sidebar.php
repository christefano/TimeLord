<?php
$tlProjectId = (int) $project['id'];
$tlRole = $tlProjectId > 0 ? $this->projectRole->getProjectUserRole($tlProjectId) : '';
$tlCan = $tlProjectId > 0 && ($this->user->isAdmin() || (! empty($tlRole) && $tlRole !== \Kanboard\Core\Security\Role::PROJECT_VIEWER));
?>
<?php if ($tlCan): ?>
<li>
    <a href="#" data-timelord-action="log"><i class="fa fa-clock-o fa-fw" aria-hidden="true"></i> <?= t('Log time') ?></a>
</li>
<li>
    <a href="#" data-timelord-action="recent"><i class="fa fa-history fa-fw" aria-hidden="true"></i> <?= t('Recently logged time') ?></a>
</li>
<li>
    <a href="#" data-timelord-action="undo"><i class="fa fa-undo fa-fw" aria-hidden="true"></i> <?= t('Undo last logged time') ?></a>
</li>
<?php endif ?>
