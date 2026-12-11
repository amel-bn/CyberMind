<?php
/**
 * register.php - CyberMind 2027 registration page
 * Form + server-side validation + PDO insert + secure certificate upload.
 * Requires: config/db.php (defines $pdo) and the tables from the conference database.
 */
session_start();
require_once __DIR__ . '/config/db.php';

/* ---------- Helpers and settings ---------- */
function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

const MAX_FILE_SIZE = 2 * 1024 * 1024; // 2 MB
const CATEGORIES = [
    'student'      => 'Student',
    'professional' => 'Professional',
    'academic'     => 'Academic',
];
const ALLOWED_MIME = [
    'application/pdf' => 'pdf',
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* ---------- Data needed to display and validate ---------- */
$conf = $pdo->query(
    "SELECT titre, date_debut, date_fin, capacite FROM conference_info WHERE id = 1"
)->fetch();

// Sessions that can be chosen (breaks are excluded), grouped by day
$rows = $pdo->query(
    "SELECT id, jour, heure_debut, titre, type_session
     FROM programme
     WHERE type_session <> 'break'
     ORDER BY jour, heure_debut"
)->fetchAll();

$sessionsByDay = [];
$validSessionIds = [];
foreach ($rows as $r) {
    $sessionsByDay[$r['jour']][] = $r;
    $validSessionIds[] = (int) $r['id'];
}

// Remaining places = capacity - (pending + confirmed). Rejected are not counted.
$used = (int) $pdo->query(
    "SELECT COUNT(*) FROM inscriptions WHERE statut IN ('pending','confirmed')"
)->fetchColumn();
$capacite  = (int) $conf['capacite'];
$remaining = max(0, $capacite - $used);
$isFull    = $remaining <= 0;

/* ---------- Form processing ---------- */
$errors  = [];
$success = isset($_GET['success']);
$old = [
    'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
    'organisation' => '', 'categorie' => '', 'sessions' => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'The form has expired. Please reload the page and try again.';
    } else {
        // 1. Read and clean the fields
        $old['nom']          = strip_tags(trim($_POST['nom'] ?? ''));
        $old['prenom']       = strip_tags(trim($_POST['prenom'] ?? ''));
        $old['email']        = trim($_POST['email'] ?? '');
        $old['telephone']    = strip_tags(trim($_POST['telephone'] ?? ''));
        $old['organisation'] = strip_tags(trim($_POST['organisation'] ?? ''));
        $old['categorie']    = $_POST['categorie'] ?? '';
        $chosen = array_values(array_unique(array_map('intval', (array) ($_POST['sessions'] ?? []))));
        $old['sessions'] = $chosen;

        // 2. Validate every field on the server
        if ($old['nom'] === '' || mb_strlen($old['nom']) > 100)       $errors[] = 'Please enter a valid last name.';
        if ($old['prenom'] === '' || mb_strlen($old['prenom']) > 100) $errors[] = 'Please enter a valid first name.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors[] = 'Please enter a valid e-mail address.';
        }
        if (!preg_match('/^[0-9+\s().-]{8,20}$/', $old['telephone'])) {
            $errors[] = 'Please enter a valid phone number.';
        }
        if ($old['organisation'] === '' || mb_strlen($old['organisation']) > 150) {
            $errors[] = 'Please enter your organization or institution.';
        }
        if (!array_key_exists($old['categorie'], CATEGORIES)) {
            $errors[] = 'Please choose a participant category.';
        }
        foreach ($chosen as $sid) {
            if (!in_array($sid, $validSessionIds, true)) {
                $errors[] = 'One of the selected sessions is invalid.';
                break;
            }
        }
        if (!isset($_POST['terms'])) {
            $errors[] = 'You must accept the terms of use.';
        }

        // 3. Certificate (students only): real type and size check
        $tmpFile = null;
        $ext = null;
        if ($old['categorie'] === 'student') {
            $f = $_FILES['certificate'] ?? null;
            if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) {
                $errors[] = 'Students must upload an enrollment certificate.';
            } elseif ($f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'The certificate upload failed. Please try again.';
            } elseif ($f['size'] > MAX_FILE_SIZE) {
                $errors[] = 'The certificate must not exceed 2 MB.';
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); // real type, not the extension
                if (!isset(ALLOWED_MIME[$mime])) {
                    $errors[] = 'The certificate must be a PDF or an image (JPG, PNG, WEBP).';
                } else {
                    $tmpFile = $f['tmp_name'];
                    $ext = ALLOWED_MIME[$mime];
                }
            }
        }

        // 4. Save
        if (!$errors) {
            $savedFile = null;
            $certPath  = null;
            try {
                if ($tmpFile !== null) {
                    $dir = __DIR__ . '/uploads/certificates';
                    if (!is_dir($dir)) {
                        mkdir($dir, 0755, true);
                    }
                    $name = bin2hex(random_bytes(16)) . '.' . $ext; // random name
                    if (!move_uploaded_file($tmpFile, $dir . '/' . $name)) {
                        throw new RuntimeException('Could not store the file.');
                    }
                    $savedFile = $dir . '/' . $name;
                    $certPath  = 'uploads/certificates/' . $name; // only the path goes in the database
                }

                $pdo->beginTransaction();

                // Lock the conference row so two people cannot take the last place
                $cap = (int) $pdo->query("SELECT capacite FROM conference_info WHERE id = 1 FOR UPDATE")->fetchColumn();
                $now = (int) $pdo->query(
                    "SELECT COUNT(*) FROM inscriptions WHERE statut IN ('pending','confirmed')"
                )->fetchColumn();
                if ($now >= $cap) {
                    throw new DomainException('full');
                }

                $stmt = $pdo->prepare(
                    "INSERT INTO inscriptions
                       (nom, prenom, email, telephone, organisation, categorie, certificat_path, conditions_acceptees)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
                );
                $stmt->execute([
                    $old['nom'], $old['prenom'], $old['email'], $old['telephone'],
                    $old['organisation'], $old['categorie'], $certPath,
                ]);
                $inscriptionId = (int) $pdo->lastInsertId();

                if ($chosen) {
                    $link = $pdo->prepare(
                        "INSERT INTO inscription_sessions (inscription_id, session_id) VALUES (?, ?)"
                    );
                    foreach ($chosen as $sid) {
                        $link->execute([$inscriptionId, $sid]);
                    }
                }

                $pdo->commit();
                unset($_SESSION['csrf']);
                header('Location: register.php?success=1');
                exit;

            } catch (DomainException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($savedFile && is_file($savedFile)) unlink($savedFile);
                $errors[] = 'Sorry, the conference is now full.';
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($savedFile && is_file($savedFile)) unlink($savedFile);
                if ($e->getCode() === '23000') { // duplicate e-mail (UNIQUE)
                    $errors[] = 'This e-mail address is already registered.';
                } else {
                    $errors[] = 'A technical error occurred. Please try again later.';
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                if ($savedFile && is_file($savedFile)) unlink($savedFile);
                $errors[] = 'A technical error occurred. Please try again later.';
            }
        }
    }
}

// Refresh the figure after a failed attempt
if ($errors && !$isFull) {
    $used = (int) $pdo->query(
        "SELECT COUNT(*) FROM inscriptions WHERE statut IN ('pending','confirmed')"
    )->fetchColumn();
    $remaining = max(0, $capacite - $used);
    $isFull = $remaining <= 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#050d24">
  <title>Register | <?= h($conf['titre']) ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="style.css">

  <style>
    /* Styles specific to the registration page (can be moved into style.css later) */
    [hidden] { display: none !important; }
    .reg-section { padding: 150px 0 90px; }
    .reg-card {
      max-width: 860px; margin: 40px auto 0; padding: 40px;
      background: rgba(15, 22, 40, .85);
      border: 1px solid rgba(255, 255, 255, .08);
      border-radius: 28px;
    }
    .reg-places {
      display: inline-flex; align-items: center; gap: 10px; margin-top: 18px;
      padding: 9px 16px; border-radius: 999px; font-size: .9rem; font-weight: 600;
      border: 1px solid rgba(79, 216, 245, .35); color: #7ee6f8;
    }
    .reg-places.low  { border-color: rgba(255, 190, 90, .5); color: #ffc46b; }
    .reg-places.full { border-color: rgba(255, 120, 120, .5); color: #ff9a9a; }
    .reg-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 22px 24px; }
    .reg-field { display: flex; flex-direction: column; gap: 10px; }
    .reg-field.full { grid-column: 1 / -1; }
    .reg-field label, .reg-legend {
      font-size: .85rem; font-weight: 600; color: #b9c2dc;
    }
    .reg-field input[type="text"], .reg-field input[type="email"], .reg-field input[type="tel"],
    .reg-field select, .reg-field input[type="file"] {
      width: 100%; box-sizing: border-box; padding: 16px 18px;
      background: #1b2236; color: #fff; font: inherit;
      border: 1px solid rgba(255, 255, 255, .08); border-radius: 16px; outline: none;
    }
    .reg-field input:focus, .reg-field select:focus { border-color: #4fd8f5; }
    .reg-field select option { background: #1b2236; color: #fff; }
    .reg-field input[type="file"] { padding: 12px 14px; }
    .reg-hint { font-size: .8rem; color: #7f8aa8; }
    .reg-sessions { display: flex; flex-direction: column; gap: 18px; }
    .reg-day h4 { margin: 0 0 10px; font-size: .9rem; color: #7ee6f8; letter-spacing: .04em; }
    .reg-check {
      display: flex; align-items: flex-start; gap: 12px; padding: 12px 14px; margin-bottom: 8px;
      background: #1b2236; border: 1px solid rgba(255, 255, 255, .08);
      border-radius: 14px; color: #d6dcef; cursor: pointer; font-size: .95rem;
    }
    .reg-check input { margin-top: 4px; accent-color: #4fd8f5; }
    .reg-check time { color: #7ee6f8; font-weight: 600; margin-right: 6px; }
    .reg-check small { color: #7f8aa8; text-transform: uppercase; letter-spacing: .05em; margin-left: 6px; }
    .reg-terms { display: flex; gap: 12px; align-items: flex-start; color: #b9c2dc; font-size: .92rem; }
    .reg-terms input { margin-top: 4px; accent-color: #4fd8f5; }
    .reg-errors {
      grid-column: 1 / -1; margin: 0; padding: 16px 20px 16px 38px;
      background: rgba(255, 90, 90, .1); border: 1px solid rgba(255, 120, 120, .4);
      border-radius: 16px; color: #ffb3b3; font-size: .92rem;
    }
    .reg-success { text-align: center; padding: 20px 0; }
    .reg-success .tick {
      width: 74px; height: 74px; margin: 0 auto 22px; border-radius: 50%;
      display: grid; place-items: center; font-size: 2rem; color: #06122b;
      background: linear-gradient(135deg, #4fd8f5, #a78bfa);
    }
    .reg-success h3 { margin: 0 0 12px; font-size: 1.6rem; }
    .reg-success p { color: #b9c2dc; max-width: 520px; margin: 0 auto 26px; }
    @media (max-width: 700px) {
      .reg-card { padding: 24px 18px; border-radius: 22px; }
      .reg-grid { grid-template-columns: 1fr; }
    }
  </style>
</head>

<body>
  <header class="nav" id="nav">
    <a href="index.php" class="brand" aria-label="<?= h($conf['titre']) ?> home"><img src="images/logo-cybermind.png" alt="<?= h($conf['titre']) ?>"></a>
    <a href="index.php" class="nav-cta"><span aria-hidden="true">←</span> Back to home</a>
  </header>

  <main>
    <section class="section reg-section">
      <div class="wrap">

        <span class="section-kicker">REGISTRATION</span>
        <h2>Register for <span><?= h($conf['titre']) ?></span></h2>
        <p><?= h(date('F j', strtotime($conf['date_debut']))) ?>–<?= h(date('j, Y', strtotime($conf['date_fin']))) ?></p>

        <?php if (!$success): ?>
          <div class="reg-places <?= $isFull ? 'full' : ($remaining <= 20 ? 'low' : '') ?>">
            <span aria-hidden="true">●</span>
            <?php if ($isFull): ?>
              Registration closed: the conference is full
            <?php else: ?>
              <?= $remaining ?> of <?= $capacite ?> places remaining
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <div class="reg-card">

          <?php if ($success): ?>
            <!-- Visual confirmation -->
            <div class="reg-success" role="status">
              <div class="tick" aria-hidden="true">✔</div>
              <h3>Registration received</h3>
              <p>Thank you! Your registration is now <strong>pending</strong>. The organizers will review it, and its status will change to confirmed once approved.</p>
              <a href="index.php" class="btn btn-primary">Back to the homepage <span aria-hidden="true">↗</span></a>
            </div>

          <?php elseif ($isFull): ?>
            <div class="reg-success">
              <h3>The conference is full</h3>
              <p>All places have been taken. You can still contact the organizers if you have questions.</p>
              <a href="index.php#contact" class="btn btn-primary">Contact the organizers <span aria-hidden="true">↗</span></a>
            </div>

          <?php else: ?>
            <form id="register-form" method="post" action="register.php" enctype="multipart/form-data">
              <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">

              <div class="reg-grid">

                <?php if ($errors): ?>
                  <ul class="reg-errors" role="alert">
                    <?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?>
                  </ul>
                <?php endif; ?>
                <ul class="reg-errors" id="js-errors" role="alert" hidden></ul>

                <div class="reg-field">
                  <label for="nom">Last name</label>
                  <input type="text" id="nom" name="nom" required maxlength="100" autocomplete="family-name" value="<?= h($old['nom']) ?>">
                </div>
                <div class="reg-field">
                  <label for="prenom">First name</label>
                  <input type="text" id="prenom" name="prenom" required maxlength="100" autocomplete="given-name" value="<?= h($old['prenom']) ?>">
                </div>

                <div class="reg-field">
                  <label for="email">E-mail</label>
                  <input type="email" id="email" name="email" required maxlength="150" autocomplete="email" value="<?= h($old['email']) ?>">
                </div>
                <div class="reg-field">
                  <label for="telephone">Phone</label>
                  <input type="tel" id="telephone" name="telephone" required maxlength="20" pattern="[0-9+\s().\-]{8,20}" autocomplete="tel" value="<?= h($old['telephone']) ?>">
                </div>

                <div class="reg-field">
                  <label for="organisation">Organization / Institution</label>
                  <input type="text" id="organisation" name="organisation" required maxlength="150" autocomplete="organization" value="<?= h($old['organisation']) ?>">
                </div>
                <div class="reg-field">
                  <label for="categorie">Participant category</label>
                  <select id="categorie" name="categorie" required>
                    <option value="">Choose a category</option>
                    <?php foreach (CATEGORIES as $value => $label): ?>
                      <option value="<?= h($value) ?>" <?= $old['categorie'] === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <!-- Shown only for students (jQuery) -->
                <div class="reg-field full" id="certificate-box" hidden>
                  <label for="certificate">Enrollment certificate</label>
                  <input type="file" id="certificate" name="certificate" accept=".pdf,.jpg,.jpeg,.png,.webp,application/pdf,image/*">
                  <span class="reg-hint">PDF or image (JPG, PNG, WEBP), 2 MB maximum.</span>
                </div>

                <!-- Desired sessions -->
                <div class="reg-field full">
                  <span class="reg-legend">Desired sessions (select as many as you like)</span>
                  <div class="reg-sessions">
                    <?php $dayNumber = 0; foreach ($sessionsByDay as $day => $list): $dayNumber++; ?>
                      <div class="reg-day">
                        <h4>DAY <?= $dayNumber ?> · <?= h(date('F j', strtotime($day))) ?></h4>
                        <?php foreach ($list as $s): ?>
                          <label class="reg-check">
                            <input type="checkbox" name="sessions[]" value="<?= (int) $s['id'] ?>"
                              <?= in_array((int) $s['id'], $old['sessions'], true) ? 'checked' : '' ?>>
                            <span>
                              <time><?= h(substr($s['heure_debut'], 0, 5)) ?></time>
                              <?= h($s['titre']) ?>
                              <small><?= h($s['type_session']) ?></small>
                            </span>
                          </label>
                        <?php endforeach; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                </div>

                <div class="reg-field full">
                  <label class="reg-terms">
                    <input type="checkbox" id="terms" name="terms" value="1" required>
                    <span>I accept the terms of use and agree that my data is used to manage my registration.</span>
                  </label>
                </div>

                <div class="reg-field full">
                  <div>
                    <button class="btn btn-primary" type="submit">Complete registration <span aria-hidden="true">↗</span></button>
                  </div>
                </div>

              </div>
            </form>
          <?php endif; ?>

        </div>
      </div>
    </section>
  </main>

  <footer id="footer">
    <div class="wrap footer-bottom">
      <span>© 2027 CyberMind. All rights reserved.</span>
      <a href="index.php">Back to home ↑</a>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script>
    $(function () {
      var $category = $('#categorie');
      var $box      = $('#certificate-box');
      var $file     = $('#certificate');

      // Show the certificate field only for students
      function toggleCertificate() {
        var isStudent = $category.val() === 'student';
        $box.prop('hidden', !isStudent);
        $file.prop('required', isStudent);
        if (!isStudent) { $file.val(''); }
      }
      $category.on('change', toggleCertificate);
      toggleCertificate();

      // JavaScript validation (the server checks everything again)
      $('#register-form').on('submit', function (e) {
        var errors = [];
        var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if ($.trim($('#nom').val()) === '')          errors.push('Please enter your last name.');
        if ($.trim($('#prenom').val()) === '')       errors.push('Please enter your first name.');
        if (!emailPattern.test($.trim($('#email').val()))) errors.push('Please enter a valid e-mail address.');
        if (!/^[0-9+\s().\-]{8,20}$/.test($.trim($('#telephone').val()))) errors.push('Please enter a valid phone number.');
        if ($.trim($('#organisation').val()) === '') errors.push('Please enter your organization or institution.');
        if ($category.val() === '')                  errors.push('Please choose a participant category.');

        if ($category.val() === 'student') {
          var f = $file[0].files[0];
          if (!f) {
            errors.push('Students must upload an enrollment certificate.');
          } else {
            var okType = /\.(pdf|jpe?g|png|webp)$/i.test(f.name);
            if (!okType)               errors.push('The certificate must be a PDF or an image.');
            if (f.size > 2 * 1024 * 1024) errors.push('The certificate must not exceed 2 MB.');
          }
        }
        if (!$('#terms').is(':checked')) errors.push('You must accept the terms of use.');

        var $box2 = $('#js-errors').empty();
        if (errors.length) {
          e.preventDefault();
          $.each(errors, function (i, msg) { $box2.append($('<li>').text(msg)); });
          $box2.prop('hidden', false);
          $('html, body').animate({ scrollTop: $('.reg-card').offset().top - 120 }, 300);
        } else {
          $box2.prop('hidden', true);
        }
      });
    });
  </script>
</body>
</html>