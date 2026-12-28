<?php
// Moved to standalone reusable support/ folder
$qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
header('Location: support/ticket_view.php' . $qs);
exit;
