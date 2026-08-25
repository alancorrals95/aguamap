<?php
// modules/contracts/delete.php

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/permissions.php';

require_login();
require_permission('delete_contract');

$id = $_GET['id'] ?? 0;

if ($id) {
    try {
        $stmt = $pdo->prepare("SELECT client_id FROM contracts WHERE id = ?");
        $stmt->execute([$id]);
        $client_id = $stmt->fetchColumn();

        if ($client_id) {
            $pdo->prepare("DELETE FROM contracts WHERE id = ?")->execute([$id]);
            header("Location: ../clients/view.php?id=$client_id");
            exit;
        } else {
            die("Contrato no encontrado.");
        }
    } catch (PDOException $e) {
        die("Error al eliminar: " . $e->getMessage());
    }
} else {
    header("Location: ../clients/index.php");
    exit;
}
