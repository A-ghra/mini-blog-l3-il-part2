-- Configuration MySQL/MariaDB pour AutoShare
-- Exécuter via : mariadb -u root < database/setup-mysql.sql
-- ou XAMPP   : /opt/lampp/bin/mysql -u root < database/setup-mysql.sql

CREATE DATABASE IF NOT EXISTS `autoshare` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS `autoshare_test` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'autoshare'@'localhost' IDENTIFIED BY 'autoshare';
CREATE USER IF NOT EXISTS 'autoshare'@'127.0.0.1' IDENTIFIED BY 'autoshare';

GRANT ALL PRIVILEGES ON `autoshare`.* TO 'autoshare'@'localhost';
GRANT ALL PRIVILEGES ON `autoshare_test`.* TO 'autoshare'@'localhost';
GRANT ALL PRIVILEGES ON `autoshare`.* TO 'autoshare'@'127.0.0.1';
GRANT ALL PRIVILEGES ON `autoshare_test`.* TO 'autoshare'@'127.0.0.1';

FLUSH PRIVILEGES;
