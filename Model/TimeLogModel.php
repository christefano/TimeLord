<?php

namespace Kanboard\Plugin\TimeLord\Model;

use Kanboard\Core\Base;
use Kanboard\Core\Security\Role;
use Kanboard\Model\ProjectModel;
use Kanboard\Model\TaskModel;

/**
 * Finds tasks, logs time on them, and undoes entries. Time spent is added to the task's time_spent, and the
 * entry keeps the amount added, so undoing subtracts exactly that amount even if someone logged time after.
 * An estimate is set, and the entry keeps the value before and after, so undoing puts it back only if nobody
 * has changed the estimate since.
 *
 * Every lookup is limited to projects where the user can write (core's project member and manager roles, custom
 * roles, and app admins). The list is worked out here from core's role tables, never from the request.
 */
class TimeLogModel extends Base
{
    const TABLE = 'timelord_log';
    const RESULT_LIMIT = 10;
    const RECENT_LIMIT = 8;
    const QUERY_MAX = 100;

    /** Active projects where the user can log time. */
    public function projectIds($userId, $isAdmin)
    {
        if ($isAdmin) {
            return array_map('intval', $this->db->table(ProjectModel::TABLE)->eq('is_active', ProjectModel::ACTIVE)->findAllByColumn('id'));
        }

        $ids = array();

        foreach ($this->projectPermissionModel->getActiveProjectIds((int) $userId) as $projectId) {
            if ($this->roleCanLog($this->projectUserRoleModel->getUserRole($projectId, $userId))) {
                $ids[] = (int) $projectId;
            }
        }

        return $ids;
    }

    /** True when the user can log time on tasks of this active project. */
    public function canLog($userId, $isAdmin, $projectId)
    {
        $project = $this->projectModel->getById($projectId);

        if (empty($project) || (int) $project['is_active'] !== ProjectModel::ACTIVE) {
            return false;
        }

        return $isAdmin || $this->roleCanLog($this->projectUserRoleModel->getUserRole($projectId, $userId));
    }

    private function roleCanLog($role)
    {
        return ! empty($role) && $role !== Role::PROJECT_VIEWER;
    }

    /**
     * Tasks that match every word of the query, in the task title or the project name. A number also matches the
     * task id. Open tasks come first, then an exact id, then titles that start with the query, then the most
     * recently changed.
     */
    public function search($userId, $isAdmin, $query)
    {
        $query = trim(mb_substr((string) $query, 0, self::QUERY_MAX));
        $ids = $this->projectIds($userId, $isAdmin);

        if ($query === '' || empty($ids)) {
            return array();
        }

        // PicoDb's ilike() has no ESCAPE clause, so % and _ are dropped from the SQL pattern and every row is
        // checked again in PHP for the literal words.
        $words = array_values(array_filter(preg_split('/\s+/', $query), function ($w) {
            return str_replace(array('%', '_'), '', $w) !== '';
        }));

        if (empty($words)) {
            return array();
        }

        $builder = $this->db->table(TaskModel::TABLE)
            ->columns(
                TaskModel::TABLE.'.id',
                TaskModel::TABLE.'.title',
                TaskModel::TABLE.'.project_id',
                TaskModel::TABLE.'.is_active',
                TaskModel::TABLE.'.time_spent',
                TaskModel::TABLE.'.time_estimated',
                ProjectModel::TABLE.'.name AS project_name'
            )
            ->join(ProjectModel::TABLE, 'id', 'project_id')
            ->in(TaskModel::TABLE.'.project_id', $ids);

        foreach ($words as $word) {
            $like = '%'.str_replace(array('%', '_'), '', $word).'%';
            $number = ltrim($word, '#');
            $builder->beginOr();

            if ($number !== '' && ctype_digit($number)) {
                $builder->eq(TaskModel::TABLE.'.id', (int) $number);
            }

            $builder->ilike(TaskModel::TABLE.'.title', $like)
                ->ilike(ProjectModel::TABLE.'.name', $like)
                ->closeOr();
        }

        $rows = $builder
            ->desc(TaskModel::TABLE.'.is_active')
            ->desc(TaskModel::TABLE.'.date_modification')
            ->limit(self::RESULT_LIMIT * 6)
            ->findAll();

        $rows = array_values(array_filter($rows, function (array $row) use ($words) {
            foreach ($words as $word) {
                $number = ltrim($word, '#');
                $hit = ($number !== '' && ctype_digit($number) && (string) $row['id'] === $number)
                    || mb_stripos($row['title'], $word) !== false
                    || mb_stripos($row['project_name'], $word) !== false;

                if (! $hit) {
                    return false;
                }
            }

            return true;
        }));

        $lead = ltrim($query, '#');
        $needle = mb_strtolower($query);
        $rank = function (array $row) use ($lead, $needle) {
            if ((string) $row['id'] === $lead) {
                return 0;
            }

            return strpos(mb_strtolower($row['title']), $needle) === 0 ? 1 : 2;
        };
        // usort is stable in PHP 8, so ties keep the most-recently-changed order from the query.
        usort($rows, function ($a, $b) use ($rank) {
            return array((int) ! $a['is_active'], $rank($a)) <=> array((int) ! $b['is_active'], $rank($b));
        });

        return array_slice($rows, 0, self::RESULT_LIMIT);
    }

    /** One task the user can log time on, or an empty array. */
    public function getTask($userId, $isAdmin, $taskId)
    {
        $task = $this->taskFinderModel->getById((int) $taskId);

        if (empty($task) || ! $this->canLog($userId, $isAdmin, $task['project_id'])) {
            return array();
        }

        return $task;
    }

    /**
     * Adds $spent hours to the task and sets the estimate when $estimate is not null. Returns the entry id,
     * 0 when nothing changed, or -1 when core refused the update.
     */
    public function log($userId, array $task, $spent, $estimate)
    {
        $spent = $spent === null ? 0.0 : (float) $spent;
        $values = array('id' => (int) $task['id']);
        $estimateBefore = null;
        $estimateAfter = null;

        if ($spent > 0) {
            $values['time_spent'] = round((float) $task['time_spent'] + $spent, 2);
        }

        if ($estimate !== null && abs((float) $task['time_estimated'] - (float) $estimate) > 0.0001) {
            $estimateBefore = (float) $task['time_estimated'];
            $estimateAfter = (float) $estimate;
            $values['time_estimated'] = $estimateAfter;
        }

        if (count($values) === 1) {
            return 0;
        }

        if (! $this->taskModificationModel->update($values)) {
            return -1;
        }

        $this->db->table(self::TABLE)->persist(array(
            'user_id' => (int) $userId,
            'task_id' => (int) $task['id'],
            'project_id' => (int) $task['project_id'],
            'spent_delta' => $spent,
            'estimate_before' => $estimateBefore,
            'estimate_after' => $estimateAfter,
            'date_creation' => time(),
        ));

        return (int) $this->db->getLastId();
    }

    /**
     * Undoes one of the user's own entries. Returns array('ok' => bool, 'message' => string, 'task' => array).
     * The estimate is restored only when it still holds the value this entry set.
     */
    public function undo($userId, $isAdmin, $entryId)
    {
        $entry = $this->db->table(self::TABLE)->eq('id', (int) $entryId)->eq('user_id', (int) $userId)->findOne();

        if (empty($entry)) {
            return array('ok' => false, 'code' => 404, 'message' => t('That entry was not found.'));
        }

        if (! empty($entry['undone_at'])) {
            return array('ok' => false, 'code' => 409, 'message' => t('That entry was already undone.'));
        }

        $task = $this->taskFinderModel->getById((int) $entry['task_id']);

        if (empty($task) || ! $this->canLog($userId, $isAdmin, $task['project_id'])) {
            return array('ok' => false, 'code' => 403, 'message' => t('You can no longer log time on that task.'));
        }

        $values = array('id' => (int) $task['id']);
        $estimateKept = false;

        if ((float) $entry['spent_delta'] > 0) {
            $values['time_spent'] = round(max(0.0, (float) $task['time_spent'] - (float) $entry['spent_delta']), 2);
        }

        if ($entry['estimate_after'] !== null) {
            if (abs((float) $task['time_estimated'] - (float) $entry['estimate_after']) < 0.0001) {
                $values['time_estimated'] = (float) $entry['estimate_before'];
            } else {
                $estimateKept = true;
            }
        }

        if (count($values) > 1 && ! $this->taskModificationModel->update($values)) {
            return array('ok' => false, 'code' => 500, 'message' => t('The task could not be updated.'));
        }

        $this->db->table(self::TABLE)->eq('id', (int) $entry['id'])->update(array('undone_at' => time()));

        return array(
            'ok' => true,
            'message' => $estimateKept ? t('Undone. The estimate was changed since, so it was left alone.') : t('Undone.'),
            'task_id' => (int) $task['id'],
        );
    }

    /** The user's latest entries, newest first, limited to tasks in projects where they can still log time. */
    public function recent($userId, $isAdmin)
    {
        $ids = $this->projectIds($userId, $isAdmin);

        if (empty($ids)) {
            return array();
        }

        return $this->db->table(self::TABLE)
            ->columns(
                self::TABLE.'.id AS entry_id',
                self::TABLE.'.task_id',
                self::TABLE.'.spent_delta',
                self::TABLE.'.estimate_before',
                self::TABLE.'.estimate_after',
                self::TABLE.'.date_creation',
                self::TABLE.'.undone_at',
                TaskModel::TABLE.'.title',
                TaskModel::TABLE.'.project_id',
                TaskModel::TABLE.'.time_spent',
                TaskModel::TABLE.'.time_estimated',
                ProjectModel::TABLE.'.name AS project_name'
            )
            ->join(TaskModel::TABLE, 'id', 'task_id')
            ->join(ProjectModel::TABLE, 'id', 'project_id', TaskModel::TABLE)
            ->eq(self::TABLE.'.user_id', (int) $userId)
            ->in(TaskModel::TABLE.'.project_id', $ids)
            ->desc(self::TABLE.'.id')
            ->limit(self::RECENT_LIMIT)
            ->findAll();
    }

    /** Hours the user has logged since local midnight, not counting undone entries. */
    public function todayTotal($userId)
    {
        $start = strtotime('today');

        return round((float) $this->db->table(self::TABLE)
            ->eq('user_id', (int) $userId)
            ->gte('date_creation', $start)
            ->isNull('undone_at')
            ->sum('spent_delta'), 2);
    }
}
