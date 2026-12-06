<div class="page-header">
    <h2><i class="fa fa-clock-o fa-fw" aria-hidden="true"></i> TimeLord</h2>
</div>

<form class="timelord-settings" method="post" action="<?= $this->url->href('TimeLordSettingsController', 'save', array('plugin' => 'TimeLord')) ?>" autocomplete="off">
    <?= $this->form->csrf() ?>

    <fieldset>
        <legend><?= t('Quick-add times') ?></legend>
        <?php if (! empty($error)): ?>
            <p class="alert alert-error" role="alert"><?= $this->text->e($error) ?></p>
        <?php endif ?>
        <label for="timelord-chips"><?= t('Times on the Time spent bubbles') ?></label>
        <input type="text" id="timelord-chips" name="chips" value="<?= $this->text->e($chips) ?>" placeholder="<?= $this->text->e($defaults) ?>" maxlength="200">
        <p class="form-help"><?= t('Separate times with commas. Use 5m, 1h, 1h 30m, or 1.5h. Up to 12, in the order you type them. Each bubble adds its time to the field.') ?></p>
        <p class="form-help"><?= t('Default: %s.', $this->text->e($defaults)) ?></p>
    </fieldset>

    <div class="form-actions">
        <button type="submit" class="btn btn-blue"><?= t('Save') ?></button>
        <button type="submit" name="reset" value="1" class="btn"><?= t('Reset to default') ?></button>
    </div>
</form>
