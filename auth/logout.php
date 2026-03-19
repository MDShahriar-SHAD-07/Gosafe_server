<?php
session_start();
session_unset();
session_destroy();

header("Location: http://localhost/Gosafe_client/landing_page/login.html");
exit();