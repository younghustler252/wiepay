<?php 

// Who decided what, and why. Written by the capability making the decision so an
// audit trail cannot go missing when a module is removed.

function Moderation_log(int $adminId, string $subjectType, int $subjectId, string $action, string $note = '')
{
        db_query(
            "INSERT INTO moderation_logs (admin_id, subject_type, subject_id, action, note, created_at)"
            . " VALUES (?, ?, ?, ?, ?, ?)",
            [$adminId > 0 ? $adminId : null, $subjectType, $subjectId, $action, substr($note, 0, 255), date('Y-m-d H:i:s')]
        );

        return (int) db_insert_id();
    }

function Moderation_forSubject(string $subjectType, int $subjectId, int $limit = 20)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT moderation_logs.*, users.name AS admin_name"
            . " FROM moderation_logs LEFT JOIN users ON users.id = moderation_logs.admin_id"
            . " WHERE moderation_logs.subject_type = ? AND moderation_logs.subject_id = ?"
            . " ORDER BY moderation_logs.id DESC LIMIT {$limit}",
            [$subjectType, $subjectId]
        );
    }

function Moderation_recent(int $limit = 30)
{
        $limit = (int) $limit;

        return db_fetch_all(
            "SELECT moderation_logs.*, users.name AS admin_name"
            . " FROM moderation_logs LEFT JOIN users ON users.id = moderation_logs.admin_id"
            . " ORDER BY moderation_logs.id DESC LIMIT {$limit}"
        );
    }

