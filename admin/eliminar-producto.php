<?php
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
header('Location: dashboard.php?route=productos_delete' . ($id > 0 ? '&id=' . $id : ''));
exit;
