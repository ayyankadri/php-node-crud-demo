const { Pool } = require('pg');

// Task 5 (bonus): Node.js/Express + PostgreSQL variant of the authenticated
// task listing endpoint. Uses `pg`'s connection pool, the Postgres
// equivalent of the mysql2 pool used on the PHP/MySQL side.
const pool = new Pool({
    host: process.env.DB_HOST,
    port: process.env.DB_PORT || 5432,
    user: process.env.DB_USER,
    password: process.env.DB_PASSWORD,
    database: process.env.DB_NAME,
    max: 10,
});

module.exports = pool;
