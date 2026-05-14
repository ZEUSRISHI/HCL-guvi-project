<?php
/* ============================================================
   php/db_config.php — MeToAI | Database Configuration
   !! DO NOT COMMIT THIS FILE TO PUBLIC REPOSITORIES !!
   ============================================================ */

// ---- MySQL Configuration ----
define('DB_HOST', 'localhost');
define('DB_USER', 'root');          // Replace with your MySQL user
define('DB_PASS', '');              // Replace with your MySQL password
define('DB_NAME', 'metoai_db');     // Database will be auto-created by register.php

// ---- Redis Configuration ----
define('REDIS_HOST', '127.0.0.1');
define('REDIS_PORT', 6379);
define('REDIS_PASS', '');           // Leave empty if no Redis password

// ---- MongoDB Configuration ----
define('MONGO_HOST', '127.0.0.1');
define('MONGO_PORT', '27017');
define('MONGO_DB',   'metoai');     // MongoDB database name
