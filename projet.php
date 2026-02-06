<?php
// Chemin vers le fichier JSON
$file = 'projet.json';
$tasks = [];

// Lire le fichier JSON
if (file_exists($file)) {
    $tasks = json_decode(file_get_contents($file), true);
}

// --- Gestion des actions ---

// Ajouter une tâche
if (isset($_POST['action']) && $_POST['action'] === 'add') {
    $titre = $_POST['titre'];
    $description = $_POST['description'];
    $priorite = $_POST['priorite'];
    $date_limite = $_POST['date_limite'];

    $id = count($tasks) > 0 ? end($tasks)['id'] + 1 : 1;
    $date_creation = date('Y-m-d');

    $tasks[] = [
        'id' => $id,
        'titre' => $titre,
        'description' => $description,
        'priorite' => $priorite,
        'statut' => 'à faire',
        'date_creation' => $date_creation,
        'date_limite' => $date_limite
    ];

    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// Changer le statut
if (isset($_GET['change_status'])) {
    $id = intval($_GET['change_status']);
    foreach ($tasks as &$task) {
        if ($task['id'] === $id) {
            $task['statut'] = match($task['statut']) {
                'à faire' => 'en cours',
                'en cours' => 'terminée',
                'terminée' => 'à faire'
            };
            break;
        }
    }
    file_put_contents($file, json_encode($tasks, JSON_PRETTY_PRINT));
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// Supprimer une tâche
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $tasks = array_filter($tasks, fn($t) => $t['id'] !== $id);
    file_put_contents($file, json_encode(array_values($tasks), JSON_PRETTY_PRINT));
    header('Location: '.$_SERVER['PHP_SELF']);
    exit;
}

// --- Recherche et filtre ---
$filter_status = $_GET['status'] ?? '';
$filter_priority = $_GET['priority'] ?? '';
$search = $_GET['search'] ?? '';

$filteredTasks = array_filter($tasks, function($t) use ($filter_status, $filter_priority, $search) {
    $match = true;
    if ($filter_status && $t['statut'] !== $filter_status) $match = false;
    if ($filter_priority && $t['priorite'] !== $filter_priority) $match = false;
    if ($search && stripos($t['titre'], $search) === false && stripos($t['description'], $search) === false) $match = false;
    return $match;
});

// --- Statistiques ---
$total = count($tasks);
$completed = count(array_filter($tasks, fn($t) => $t['statut'] === 'terminée'));
$percent_completed = $total ? round($completed / $total * 100, 2) : 0;
$overdue = count(array_filter($tasks, fn($t) => $t['statut'] !== 'terminée' && $t['date_limite'] < date('Y-m-d')));

// --- Fonction couleur statut ---
function getStatusColor($status) {
    return match($status) {
        'à faire' => 'text-danger',
        'en cours' => 'text-warning',
        'terminée' => 'text-success',
        default => ''
    };
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mini Projet PHP - Gestion des Tâches</title>
<link rel="stylesheet" href="css/bootstrap.min.css">
</head>
<body class="p-4">

<div class="container">

<h1 class="mb-4">Gestion des Tâches</h1>

<!-- Statistiques -->
<div class="mb-4">
    <p>Total : <?= $total ?> | Terminées : <?= $completed ?> | % terminées : <?= $percent_completed ?>% | En retard : <?= $overdue ?></p>
</div>

<!-- Formulaire de recherche / filtre -->
<form method="get" class="row g-3 mb-4">
    <div class="col-md-3">
        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Recherche...">
    </div>
    <div class="col-md-2">
        <select name="status" class="form-select">
            <option value="">Tous statuts</option>
            <option value="à faire" <?= $filter_status==='à faire'?'selected':'' ?>>À faire</option>
            <option value="en cours" <?= $filter_status==='en cours'?'selected':'' ?>>En cours</option>
            <option value="terminée" <?= $filter_status==='terminée'?'selected':'' ?>>Terminée</option>
        </select>
    </div>
    <div class="col-md-2">
        <select name="priority" class="form-select">
            <option value="">Toutes priorités</option>
            <option value="basse" <?= $filter_priority==='basse'?'selected':'' ?>>Basse</option>
            <option value="moyenne" <?= $filter_priority==='moyenne'?'selected':'' ?>>Moyenne</option>
            <option value="haute" <?= $filter_priority==='haute'?'selected':'' ?>>Haute</option>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-primary">Filtrer</button>
    </div>
</form>

<!-- Liste des tâches -->
<table class="table table-bordered">
    <thead>
        <tr>
            <th>ID</th>
            <th>Titre</th>
            <th>Description</th>
            <th>Priorité</th>
            <th>Statut</th>
            <th>Date création</th>
            <th>Date limite</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach($filteredTasks as $task): 
        $isOverdue = ($task['statut'] !== 'terminée' && $task['date_limite'] < date('Y-m-d'));
    ?>
        <tr class="<?= $isOverdue ? 'table-danger' : '' ?>">
            <td><?= $task['id'] ?></td>
            <td><?= htmlspecialchars($task['titre']) ?></td>
            <td><?= htmlspecialchars($task['description']) ?></td>
            <td><?= $task['priorite'] ?></td>
            <td class="<?= getStatusColor($task['statut']) ?>"><?= $task['statut'] ?></td>
            <td><?= $task['date_creation'] ?></td>
            <td><?= $task['date_limite'] ?></td>
            <td>
                <a href="?change_status=<?= $task['id'] ?>" class="btn btn-sm btn-secondary">Changer statut</a>
                <a href="?delete=<?= $task['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Supprimer cette tâche ?')">Supprimer</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>

<!-- Formulaire ajout tâche -->
<h2 class="mt-5">Ajouter une tâche</h2>
<form method="post" class="row g-3">
    <input type="hidden" name="action" value="add">
    <div class="col-md-4">
        <input type="text" name="titre" class="form-control" placeholder="Titre" required>
    </div>
    <div class="col-md-4">
        <input type="text" name="description" class="form-control" placeholder="Description" required>
    </div>
    <div class="col-md-2">
        <select name="priorite" class="form-select" required>
            <option value="basse">Basse</option>
            <option value="moyenne">Moyenne</option>
            <option value="haute">Haute</option>
        </select>
    </div>
    <div class="col-md-2">
        <input type="date" name="date_limite" class="form-control" required>
    </div>
    <div class="col-md-12">
        <button type="submit" class="btn btn-success mt-2">Ajouter</button>
    </div>
</form>

</div>

</body>
</html>
