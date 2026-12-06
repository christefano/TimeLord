<?php

namespace Kanboard\Plugin\TimeLord\Controller;

use Kanboard\Controller\BaseController;
use Kanboard\Core\Controller\AccessForbiddenException;
use Kanboard\Core\Security\Role;
use Kanboard\Plugin\TimeLord\Model\Duration;
use Kanboard\Plugin\TimeLord\Model\TimeLogModel;

/**
 * JSON for the TimeLord dialog. search and recent only read. log and undo write, so they take a POST with core's
 * reusable CSRF token. Every action answers the signed-in user only and refuses a task in a project where that user
 * cannot write.
 */
class TimeLordController extends BaseController
{
    public function search()
    {
        $rows = $this->model()->search($this->userSession->getId(), $this->userSession->isAdmin(), $this->request->getStringParam('q'));
        $this->json(array('tasks' => array_map(array($this, 'taskRow'), $rows)));
    }

    public function recent()
    {
        $userId = $this->userSession->getId();
        $model = $this->model();
        $entries = array();

        foreach ($model->recent($userId, $this->userSession->isAdmin()) as $row) {
            $entries[] = array(
                'id' => (int) $row['entry_id'],
                'task_id' => (int) $row['task_id'],
                'url' => $this->taskUrl($row['task_id']),
                'title' => $row['title'],
                'project_name' => $row['project_name'],
                'spent' => (float) $row['spent_delta'],
                'spent_text' => (float) $row['spent_delta'] > 0 ? '+'.Duration::format($row['spent_delta']) : '',
                'estimate_text' => $row['estimate_after'] !== null ? t('estimate %s', Duration::format($row['estimate_after'])) : '',
                'time' => (int) $row['date_creation'],
                'when' => $this->helper->dt->datetime($row['date_creation']),
                'undone' => ! empty($row['undone_at']),
            );
        }

        $this->json(array('entries' => $entries, 'today' => Duration::format($model->todayTotal($userId))));
    }

    /**
     * CommentTater's "Update task" block for one task, when the plugin is on. Empty html otherwise.
     */
    public function fields()
    {
        $task = $this->model()->getTask($this->userSession->getId(), $this->userSession->isAdmin(), $this->request->getIntegerParam('task_id'));

        if (empty($task) || ! $this->hasCommentTater()) {
            return $this->json(array('html' => ''));
        }

        $full = $this->taskFinderModel->getById($task['id']);
        $this->json(array('html' => $this->helper->commentTater->fields($full)));
    }

    public function log()
    {
        $this->checkReusableCSRFParam();
        $userId = $this->userSession->getId();
        $isAdmin = $this->userSession->isAdmin();
        $model = $this->model();
        $task = $model->getTask($userId, $isAdmin, (int) $this->request->getRawValue('task_id'));

        if (empty($task)) {
            return $this->fail(403, t('You cannot log time on that task.'));
        }

        $spent = Duration::parse($this->request->getRawValue('spent'));
        $estimate = Duration::parse($this->request->getRawValue('estimated'));

        if ($spent === false || $estimate === false) {
            return $this->fail(400, t('Time looks like 1h 30m, 90m, 1:30, or 1.5 (hours).'));
        }

        if ($spent !== null && $spent <= 0) {
            $spent = null;
        }

        $text = trim((string) $this->request->getRawValue('comment'));
        $plan = null;
        $lines = array();
        $full = $this->taskFinderModel->getById($task['id']);

        // CommentTater's "Update task" fields. Its plan checks every edited field against the user's rights before anything is written.
        if ($this->hasCommentTater()) {
            try {
                // getValues() wants a single-use CSRF token. The reusable one was already checked above.
                $posted = $this->request->getRawFormValues();
                unset($posted['csrf_token']);
                $plan = $this->commentTaterChange->plan($full, $posted);
            } catch (AccessForbiddenException $e) {
                return $this->fail(403, $e->getMessage());
            }

            if (! empty($plan['errors'])) {
                $first = reset($plan['errors']);
                return $this->fail(400, is_array($first) ? reset($first) : (string) $first);
            }

            $lines = $plan['lines'];
        }

        $hasTime = $spent !== null || $estimate !== null;
        $hasComment = $text !== '' || ! empty($lines);

        if (! $hasTime && ! $hasComment) {
            return $this->fail(400, t('Enter the time spent, the estimate, a comment, or both.'));
        }

        if ($hasTime) {
            $entryId = $model->log($userId, $task, $spent, $estimate);

            if ($entryId < 0) {
                return $this->fail(500, t('The task could not be updated.'));
            }

            if ($entryId === 0 && ! $hasComment) {
                return $this->fail(400, t('Nothing changed. The estimate is already that value.'));
            }
        } else {
            $entryId = 0;
        }

        if ($hasComment) {
            $comment = array(
                'task_id' => $task['id'],
                'user_id' => $userId,
                'visibility' => Role::APP_USER,
                'comment' => $plan !== null ? $this->commentTaterChange->commentText($text, $lines) : $text,
            );
            list($valid, $errors) = $this->commentValidator->validateCreation($comment);

            if (! $valid) {
                $first = reset($errors);
                return $this->fail(400, is_array($first) ? reset($first) : (string) $first);
            }

            $moveError = '';
            $saved = $plan !== null ? $this->commentTaterChange->apply($full, $plan, $comment, $moveError) : $this->commentModel->create($comment);

            if ($saved === false) {
                return $this->fail(500, t('Unable to create your comment.'));
            }
        }

        $fresh = $this->taskFinderModel->getById($task['id']);
        $this->json(array(
            'ok' => true,
            'entry_id' => $entryId,
            'message' => $hasTime ? t('Logged on #%d.', $task['id']) : t('Updated #%d.', $task['id']),
            'task' => array(
                'id' => (int) $fresh['id'],
                'spent' => (float) $fresh['time_spent'],
                'estimated' => (float) $fresh['time_estimated'],
                'spent_text' => Duration::format($fresh['time_spent']),
                'estimated_text' => Duration::format($fresh['time_estimated']),
            ),
        ));
    }

    public function undo()
    {
        $this->checkReusableCSRFParam();
        $result = $this->model()->undo(
            $this->userSession->getId(),
            $this->userSession->isAdmin(),
            (int) $this->request->getRawValue('entry_id')
        );

        if (! $result['ok']) {
            return $this->fail($result['code'], $result['message']);
        }

        $this->json(array('ok' => true, 'message' => $result['message'], 'task_id' => $result['task_id']));
    }

    private function model()
    {
        return new TimeLogModel($this->container);
    }

    private function taskRow(array $t)
    {
        return array(
            'id' => (int) $t['id'],
            'url' => $this->taskUrl($t['id']),
            'title' => $t['title'],
            'project_id' => (int) $t['project_id'],
            'project_name' => $t['project_name'],
            'open' => (int) $t['is_active'] === 1,
            'spent' => (float) $t['time_spent'],
            'estimated' => (float) $t['time_estimated'],
            'spent_text' => Duration::format($t['time_spent']),
            'estimated_text' => Duration::format($t['time_estimated']),
        );
    }

    private function hasCommentTater()
    {
        return isset($this->container['commentTaterChange']);
    }

    private function taskUrl($taskId)
    {
        return $this->helper->url->to('TaskViewController', 'show', array('task_id' => (int) $taskId));
    }

    private function fail($status, $message)
    {
        $this->json(array('ok' => false, 'error' => $message), $status);
    }

    private function json(array $data, $status = 200)
    {
        $this->response->json($data, $status);
    }
}
