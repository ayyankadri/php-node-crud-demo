const jwt = require('jsonwebtoken');

function verifyToken(req, res, next) {
    const header = req.headers['authorization'] || '';
    const token = header.startsWith('Bearer ') ? header.slice(7) : null;

    if (!token) {
        return res.status(401).json({ error: 'Missing authorization token' });
    }

    try {
        req.user = jwt.verify(token, process.env.JWT_SECRET);
        next();
    } catch (err) {
        return res.status(401).json({ error: 'Invalid or expired token' });
    }
}

// Allows requests either from a logged-in user with an allowed role,
// or from the trusted PHP backend presenting the shared service API key.
function allowRoles(...roles) {
    return (req, res, next) => {
        const serviceKey = req.headers['x-service-key'];
        if (serviceKey && serviceKey === process.env.SERVICE_API_KEY) {
            return next();
        }

        if (!req.user) {
            return res.status(401).json({ error: 'Not authenticated' });
        }
        if (!roles.includes(req.user.role)) {
            return res.status(403).json({ error: 'Insufficient permissions' });
        }
        next();
    };
}

module.exports = { verifyToken, allowRoles };
