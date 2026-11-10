[33mcommit abec68a7c9986e280dae8ca85d11ec0267faa838[m
Author: mhmdjefr <muhammadjeffri0302@gmail.com>
Date:   Sat Nov 7 16:44:19 2026 +0700

    feat: add demo database seeders
    
    Co-authored-by: Copilot <223556219+Copilot@users.noreply.github.com>

[1mdiff --git a/config/database.php b/config/database.php[m
[1mindex 819a613..ad24d68 100644[m
[1m--- a/config/database.php[m
[1m+++ b/config/database.php[m
[36m@@ -1,9 +1,9 @@[m
 <?php[m
 [m
[31m-$host    = 'localhost';[m
[32m+[m[32m$host    = getenv('DB_HOST') ?: 'localhost';[m
 $db_name = 'pbl_sidang';[m
[31m-$user    = 'root';[m
[31m-$pass    = '';[m
[32m+[m[32m$user    = getenv('DB_USER') ?: 'root';[m
[32m+[m[32m$pass    = getenv('DB_PASSWORD') ?: '';[m
 [m
 $conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);[m
 $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);[m

[33mcommit 1ee87d2a87688f9d1a22eec50ca35f96b5eb62f6[m
Author: riv-lnx <zrivlay@gmail.com>
Date:   Sat Nov 7 08:55:27 2026 +0700

    feat(seeder): add seeder base class, seed runner and makeSeeder generator

[1mdiff --git a/config/database.php b/config/database.php[m
[1mindex d9adaf7..819a613 100644[m
[1m--- a/config/database.php[m
[1m+++ b/config/database.php[m
[36m@@ -1,7 +1,7 @@[m
 <?php[m
 [m
 $host    = 'localhost';[m
[31m-$db_name = 'tik_pbl';[m
[32m+[m[32m$db_name = 'pbl_sidang';[m
 $user    = 'root';[m
 $pass    = '';[m
 [m

[33mcommit 721922a59fb85084f57e4018bfb0e003eb902173[m
Author: balbalcode <iqbalmaulana027@gmail.com>
Date:   Mon Sep 21 23:30:28 2026 +0700

    feat: add final for crud scheme

[1mdiff --git a/config/database.php b/config/database.php[m
[1mindex aa81b77..d9adaf7 100644[m
[1m--- a/config/database.php[m
[1m+++ b/config/database.php[m
[36m@@ -5,9 +5,5 @@[m [m$db_name = 'tik_pbl';[m
 $user    = 'root';[m
 $pass    = '';[m
 [m
[31m-try {[m
[31m-    $conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);[m
[31m-    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);[m
[31m-} catch (PDOException $e) {[m
[31m-    die('Connection failed: ' . $e->getMessage());[m
[31m-}[m
[32m+[m[32m$conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);[m
[32m+[m[32m$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);[m

[33mcommit ee667cf04390b3603359a51e4ea95fc9331b20a4[m
Author: balbalcode <iqbalmaulana027@gmail.com>
Date:   Thu Sep 17 17:29:16 2026 +0700

    chore: fix controller loader and sanitize the usage controller

[1mdiff --git a/config/database.php b/config/database.php[m
[1mindex d5d988d..aa81b77 100644[m
[1m--- a/config/database.php[m
[1m+++ b/config/database.php[m
[36m@@ -5,10 +5,9 @@[m [m$db_name = 'tik_pbl';[m
 $user    = 'root';[m
 $pass    = '';[m
 [m
[31m-$conn = new mysqli($host, $user, $pass, $db_name);[m
[31m-[m
[31m-if ($conn->connect_error) {[m
[31m-    die('Connection failed: ' . $conn->connect_error);[m
[32m+[m[32mtry {[m
[32m+[m[32m    $conn = new PDO("mysql:host={$host};dbname={$db_name};charset=utf8mb4", $user, $pass);[m
[32m+[m[32m    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);[m
[32m+[m[32m} catch (PDOException $e) {[m
[32m+[m[32m    die('Connection failed: ' . $e->getMessage());[m
 }[m
[31m-[m
[31m-$conn->set_charset('utf8mb4');[m

[33mcommit 976423aeb923e1a98386854e2df8ddd4192e7109[m
Author: balbalcode <iqbalmaulana027@gmail.com>
Date:   Tue Sep 15 12:25:40 2026 +0700

    fix: fix project file

[1mdiff --git a/config/database.php b/config/database.php[m
[1mindex 2149271..d5d988d 100644[m
[1m--- a/config/database.php[m
[1m+++ b/config/database.php[m
[36m@@ -1,7 +1,7 @@[m
 <?php[m
 [m
 $host    = 'localhost';[m
[31m-$db_name = 'pwl_db';[m
[32m+[m[32m$db_name = 'tik_pbl';[m
 $user    = 'root';[m
 $pass    = '';[m
 [m

[33mcommit 656a70a98b8a710b38e3ce37cf3856664ffd2d02[m
Author: balbalcode <iqbalmaulana027@gmail.com>
Date:   Sat Sep 5 21:49:38 2026 +0800

    Initial MVC structure with product CRUD
    
    Co-Authored-By: Claude Sonnet 4.6 <noreply@anthropic.com>

[1mdiff --git a/config/database.php b/config/database.php[m
[1mnew file mode 100644[m
[1mindex 0000000..2149271[m
[1m--- /dev/null[m
[1m+++ b/config/database.php[m
[36m@@ -0,0 +1,14 @@[m
[32m+[m[32m<?php[m
[32m+[m
[32m+[m[32m$host    = 'localhost';[m
[32m+[m[32m$db_name = 'pwl_db';[m
[32m+[m[32m$user    = 'root';[m
[32m+[m[32m$pass    = '';[m
[32m+[m
[32m+[m[32m$conn = new mysqli($host, $user, $pass, $db_name);[m
[32m+[m
[32m+[m[32mif ($conn->connect_error) {[m
[32m+[m[32m    die('Connection failed: ' . $conn->connect_error);[m
[32m+[m[32m}[m
[32m+[m
[32m+[m[32m$conn->set_charset('utf8mb4');[m
