<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth.php';

require_login();   // sends visitors who are not logged in back to login.php

/* ---------- Statistics (no user input here, so no injection risk) ---------- */
$stats = $pdo->query("
    SELECT COUNT(*) AS total,
           COALESCE(SUM(statut = 'confirmed'), 0) AS confirmed,
           COALESCE(SUM(statut = 'pending'),   0) AS pending,
           COALESCE(SUM(statut = 'rejected'),  0) AS rejected
    FROM inscriptions
")->fetch();

// Remaining places = capacity - (confirmed + pending). Rejected are not counted.
$capacity  = (int) $pdo->query("SELECT capacite FROM conference_info WHERE id = 1")->fetchColumn();
$remaining = max(0, $capacity - ((int) $stats['confirmed'] + (int) $stats['pending']));

/* ---------- Latest registrations ---------- */
$latest = $pdo->query("
    SELECT nom, prenom, email, categorie, statut, date_inscription
    FROM inscriptions
    ORDER BY date_inscription DESC, id DESC
    LIMIT 5
")->fetchAll();

$adminName = $_SESSION['admin_name'] ?? 'Administrator';
$initial   = mb_strtoupper(mb_substr($adminName, 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>CyberMind Admin</title>
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <div class="dashboard">

        <!-- Sidebar -->
        <aside class="sidebar">

            <div class="logo">Cyber<span>Mind</span></div>

            <p class="menu-title">MENU</p>

            <nav>
                <a href="dashboard.php" class="active">Dashboard</a>
                <span class="soon">Participants <small>soon</small></span>
                <span class="soon">Speakers <small>soon</small></span>
                <span class="soon">Program <small>soon</small></span>
                <span class="soon">Settings <small>soon</small></span>
            </nav>

            <div class="admin-info">
                <div class="avatar"><?= h($initial) ?></div>
                <div>
                    <h4><?= h($adminName) ?></h4>
                    <p>Admin account</p>
                </div>
            </div>

        </aside>

        <!-- Main Content -->
        <main class="main-content">

            <header class="topbar">
                <div>
                    <h2>Dashboard</h2>
                    <p>Welcome to CyberMind 2027 administration</p>
                </div>

                <form method="post" action="logout.php">
                    <input type="hidden" name="csrf" value="<?= h(csrf_token()) ?>">
                    <button class="logout-btn" type="submit">Logout</button>
                </form>
            </header>

            <!-- Statistics -->
            <section class="stats">

                <div class="stat-card">
                    <p>Total Registrants</p>
                    <h2><?= (int) $stats['total'] ?></h2>
                    <span>All registrations</span>
                </div>

                <div class="stat-card">
                    <p>Confirmed</p>
                    <h2><?= (int) $stats['confirmed'] ?></h2>
                    <span>Approved by organizers</span>
                </div>

                <div class="stat-card">
                    <p>Pending</p>
                    <h2><?= (int) $stats['pending'] ?></h2>
                    <span>Waiting for review</span>
                </div>

                <div class="stat-card">
                    <p>Rejected</p>
                    <h2><?= (int) $stats['rejected'] ?></h2>
                    <span>Not accepted</span>
                </div>

                <div class="stat-card">
                    <p>Remaining Places</p>
                    <h2><?= $remaining ?> <small>/ <?= $capacity ?></small></h2>
                    <span>Capacity minus confirmed and pending</span>
                </div>

            </section>

            <!-- Latest registrations -->
            <section class="participants">

                <div class="section-header">
                    <h2>Latest Registrations</h2>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$latest): ?>
                            <tr><td colspan="5">No registrations yet.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($latest as $r): ?>
                            <?php $status = in_array($r['statut'], ['pending', 'confirmed', 'rejected'], true) ? $r['statut'] : 'pending'; ?>
                            <tr>
                                <td><?= h($r['prenom'] . ' ' . $r['nom']) ?></td>
                                <td><?= h($r['email']) ?></td>
                                <td><?= h(ucfirst($r['categorie'])) ?></td>
                                <td class="<?= h($status) ?>"><?= h(ucfirst($status)) ?></td>
                                <td><?= h(date('d/m/Y H:i', strtotime($r['date_inscription']))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

            </section>

        </main>

    </div>

</body>
</html>
