const express = require('express');
const pool = require('../config/db');
const { verifyToken } = require('../middleware/auth');

const router = express.Router();

/**
 * Task 5 (bonus): re-implementation of GET /api/tasks (authenticated task
 * listing, with status filter + pagination) from the PHP/MySQL version,
 * using Node.js/Express + PostgreSQL instead.
 *
 * Differences from the PHP/MySQL version (see README "Task 5" section):
 *  - Placeholders are positional ($1, $2, ...) instead of MySQL's `?`.
 *  - `pg`'s Pool is used instead of mysql2's pool; both hand out a pooled
 *    client per query and return it to the pool afterwards.
 *  - Auth middleware logic (decode JWT, check role) is functionally
 *    identical to the PHP version; only the language/framework differ.
 */
router.get('/', verifyToken, async (req, res) => {
    const { status, page = 1, limit = 10 } = req.query;
    const pageNum = Math.max(1, parseInt(page, 10) || 1);
    const limitNum = Math.min(100, Math.max(1, parseInt(limit, 10) || 10));
    const offset = (pageNum - 1) * limitNum;

    const validStatuses = ['todo', 'in-progress', 'done'];
    if (status && !validStatuses.includes(status)) {
        return res.status(400).json({ error: 'Invalid status filter' });
    }

    try {
        let sql;
        let countSql;
        const params = [];

        if (req.user.role === 'admin') {
            sql = `SELECT t.*, u.name AS owner_name, u.email AS owner_email
                   FROM tasks t JOIN users u ON u.id = t.user_id`;
            countSql = 'SELECT COUNT(*) AS total FROM tasks t';
            if (status) {
                params.push(status);
                sql += ' WHERE t.status = $1';
                countSql += ' WHERE t.status = $1';
            }
        } else {
            sql = 'SELECT t.* FROM tasks t WHERE t.user_id = $1';
            countSql = 'SELECT COUNT(*) AS total FROM tasks t WHERE t.user_id = $1';
            params.push(req.user.id);
            if (status) {
                params.push(status);
                sql += ' AND t.status = $2';
                countSql += ' AND t.status = $2';
            }
        }

        const countResult = await pool.query(countSql, params);
        const total = parseInt(countResult.rows[0].total, 10);

        sql += ` ORDER BY t.created_at DESC LIMIT $${params.length + 1} OFFSET $${params.length + 2}`;
        const result = await pool.query(sql, [...params, limitNum, offset]);

        res.json({
            data: result.rows,
            pagination: {
                page: pageNum,
                limit: limitNum,
                total,
                total_pages: Math.ceil(total / limitNum),
            },
        });
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

module.exports = router;
