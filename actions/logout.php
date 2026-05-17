<?php
session_start();
session_destroy();
header('Location: /studybuddy/index.php');
exit;
