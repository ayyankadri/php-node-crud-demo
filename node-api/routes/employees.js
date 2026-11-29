const express = require('express');
const pool = require('../config/db');
const { verifyToken, allowRoles } = require('../middleware/auth');

const router = express.Router();

// Anyone authenticated (or the PHP service) can list/read employees
router.get('/', verifyToken_or_service, async (req, res) => {
    try {
        const [rows] = await pool.query(
            'SELECT id, name, email, position, department, salary, created_by, created_at, updated_at FROM employees ORDER BY id DESC'
        );
        res.json(rows);
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

router.get('/:id', verifyToken_or_service, async (req, res) => {
    try {
        const [rows] = await pool.query('SELECT * FROM employees WHERE id = ?', [req.params.id]);
        if (rows.length === 0) return res.status(404).json({ error: 'Employee not found' });
        res.json(rows[0]);
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

// Create / update / delete restricted to admin + superadmin (or trusted PHP service key)
router.post('/', verifyToken_or_service, allowRoles('admin', 'superadmin'), async (req, res) => {
    const { name, email, position, department, salary, created_by } = req.body;
    if (!name || !email) {
        return res.status(400).json({ error: 'name and email are required' });
    }
    try {
        const [result] = await pool.query(
            'INSERT INTO employees (name, email, position, department, salary, created_by) VALUES (?, ?, ?, ?, ?, ?)',
            [name, email, position || null, department || null, salary || 0, created_by || null]
        );
        res.status(201).json({ id: result.insertId });
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

router.put('/:id', verifyToken_or_service, allowRoles('admin', 'superadmin'), async (req, res) => {
    const { name, email, position, department, salary } = req.body;
    try {
        await pool.query(
            'UPDATE employees SET name = ?, email = ?, position = ?, department = ?, salary = ? WHERE id = ?',
            [name, email, position || null, department || null, salary || 0, req.params.id]
        );
        res.json({ success: true });
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

router.delete('/:id', verifyToken_or_service, allowRoles('superadmin'), async (req, res) => {
    try {
        await pool.query('DELETE FROM employees WHERE id = ?', [req.params.id]);
        res.json({ success: true });
    } catch (err) {
        console.error(err);
        res.status(500).json({ error: 'Server error' });
    }
});

// Allows either a verified JWT or the trusted PHP backend's service key
function verifyToken_or_service(req, res, next) {
    const serviceKey = req.headers['x-service-key'];
    if (serviceKey && serviceKey === process.env.SERVICE_API_KEY) {
        return next();
    }
    return verifyToken(req, res, next);
}

module.exports = router;
