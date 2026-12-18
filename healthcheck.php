<?php
mysqli_report(MYSQLI_REPORT_OFF);
$db = @new mysqli("localhost", "root", "", "lms");
if ($db->connect_errno) { http_response_code(503); echo "DB DOWN"; exit; }
echo "OK";