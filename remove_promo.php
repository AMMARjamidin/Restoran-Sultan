<?php
session_start();
unset($_SESSION['applied_promo']);
echo json_encode(['success' => true]);
