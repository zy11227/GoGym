<?php
//Author : Chin Sze Ching
session_start();
session_unset();    
session_destroy();  

header("Location: /GoGym/index.php");
exit();
?>