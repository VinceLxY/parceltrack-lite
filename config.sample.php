<?php
/**
 * Copy this file to config.local.php and fill in your own values.
 * config.local.php is listed in .gitignore, so real credentials never
 * enter the source code or the Git history (policy P4).
 *
 * On the cloud server you can instead set environment variables:
 *   PT_DB_DSN, PT_DB_USER, PT_DB_PASS, PT_UPLOAD_DIR
 */
return [
    'db_dsn'  => 'mysql:host=127.0.0.1;port=3306;dbname=parceltrack_db;charset=utf8mb4',
    'db_user' => 'parceltrack_app',
    'db_pass' => 'CHANGE_ME',

    // Folder for proof-of-delivery photos. MUST be outside the web root.
    // Default (if left out): two folders above this project,
    //   XAMPP : C:\xampp\parceltrack_uploads
    //   Linux : /var/www/parceltrack_uploads
    // 'upload_dir' => 'C:/xampp/parceltrack_uploads',
];
