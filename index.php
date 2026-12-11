<?php
date_default_timezone_set('Africa/Algiers');

require_once __DIR__ . '/config/db.php';

/* ---------- Helpers ---------- */

/* Print text safely (blocks injected HTML/JavaScript) */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/* Initials shown in the circle: */
function initials(string $name): string
{
    $name  = preg_replace('/^(Prof|Dr)\.?\s+/i', '', trim($name));
    $words = preg_split('/\s+/', $name);
    $out = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $out .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $out;
}

/* "May 20–23, 2027" */
function dateRange(string $start, string $end): string
{
    $a = new DateTime($start);
    $b = new DateTime($end);
    return $a->format('m') === $b->format('m')
        ? $a->format('F j') . '–' . $b->format('j, Y')
        : $a->format('F j') . ' – ' . $b->format('F j, Y');
}

/* Escape, then turn "&" into the styled amp span used in the hero title */
function styledAmp(string $text): string
{
    return str_replace('&amp;', '<span class="amp">&amp;</span>', e($text));
}

/* Icons for the 6 topic cards */
$topicIcons = [
  '<circle cx="5" cy="6" r="1.6"/><circle cx="5" cy="12" r="1.6"/><circle cx="5" cy="18" r="1.6"/><circle cx="12" cy="9" r="1.6"/><circle cx="12" cy="15" r="1.6"/><circle cx="19" cy="12" r="1.6"/><path d="M6.5 6.5l4 2M6.5 11.5l4-2M6.5 12.5l4 2M6.5 17.5l4-2M6.5 6.8l4 7.6M6.5 17.2l4-7.6M13.5 9.5l4 2M13.5 14.5l4-2"/>',
  '<path d="M3 8V5a2 2 0 0 1 2-2h3M16 3h3a2 2 0 0 1 2 2v3M21 16v3a2 2 0 0 1-2 2h-3M8 21H5a2 2 0 0 1-2-2v-3"/><circle cx="12" cy="12" r="3"/>',
  '<path d="M20 12a8 8 0 0 1-14 5.3"/><path d="M4 12a8 8 0 0 1 14-5.3"/><path d="M18 3v4h-4M6 21v-4h4"/>',
  '<path d="M12 2l7 19-7-4-7 4z"/>',
  '<path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8z"/>',
  '<rect x="5" y="8" width="14" height="11" rx="3"/><path d="M12 8V4M9.5 4h5"/><circle cx="9.5" cy="13" r="1"/><circle cx="14.5" cy="13" r="1"/><path d="M9.5 16.5h5"/>',
];

/* Data from the database */

/* Conference info */
$conf = $pdo->query("SELECT * FROM conference_info WHERE id = 1")->fetch();
if (!$conf) {
    http_response_code(500);
    exit('Conference information is missing in the database. Import conference.sql first.');
}

/* Organizing team */
$team = $pdo->query(
    "SELECT nom, role, institution, photo FROM equipe WHERE afficher = 1 ORDER BY ordre, id"
)->fetchAll();

/* Topics */
$topics = $pdo->query(
    "SELECT titre, description, mots_cles FROM themes ORDER BY ordre, id"
)->fetchAll();

/* Speakers */
$speakers = $pdo->query(
    "SELECT nom, fonction, sujet, photo FROM intervenants ORDER BY ordre, id"
)->fetchAll();

/* Program:*/
$days = $pdo->query("SELECT jour, theme_jour FROM jours ORDER BY jour")->fetchAll();

$rows = $pdo->query(
    "SELECT p.jour, p.heure_debut, p.titre, p.salle, p.type_session, p.note,
            i.nom AS intervenant_nom
     FROM programme p
     LEFT JOIN intervenants i ON i.id = p.intervenant_id
     ORDER BY p.jour, p.heure_debut"
)->fetchAll();

$sessionsByDay = [];
foreach ($rows as $r) {
    $sessionsByDay[$r['jour']][] = $r;
}

/* Values reused in several places */
$dates     = dateRange($conf['date_debut'], $conf['date_fin']);
$coords    = $conf['latitude'] . ',' . $conf['longitude'];
$venueLine = $conf['lieu_nom'] . ', ' . $conf['salle_principale'] . ', Constantine';

/* Hero title is split on the last space */
$pos       = strrpos($conf['titre'], ' ');
$titleName = $pos !== false ? substr($conf['titre'], 0, $pos) : $conf['titre'];
$titleYear = $pos !== false ? substr($conf['titre'], $pos + 1) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#050d24">
  <meta name="description" content="<?= e($conf['titre']) ?> — Conference exploring <?= e($conf['theme']) ?> in Constantine, Algeria.">
  <title><?= e($conf['titre']) ?> | <?= e($conf['theme']) ?> Conference</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Instrument+Serif:ital@0;1&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link rel="stylesheet" href="style.css">
  </head>

<body>
  <div class="site-shell" id="home">

    <header class="nav" id="nav">
      <a href="#home" class="brand" aria-label="<?= e($conf['titre']) ?> home"><img src="images/logo-cybermind.png" alt="<?= e($conf['titre']) ?>"></a>

      <button class="burger" id="burger" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="menu">
        <span></span><span></span>
      </button>

      <nav class="menu" id="menu" aria-label="Main navigation">
        <a href="#home" class="active">Home</a>
        <a href="#about">About</a>
        <a href="#organizers">Organizers</a>
        <a href="#topics">Topics</a>
        <a href="#speakers">Speakers</a>
        <a href="#program">Program</a>
        <a href="#gallery">Gallery</a>
        <a href="#faq">FAQ</a>
        <a href="#contact">Contact</a>
        <a href="admin/login.php">Login</a>
        <a href="register.php" class="mobile-register">Register now ↗</a>
      </nav>

      <a href="register.php" class="nav-cta">Register <span aria-hidden="true">↗</span></a>
    </header>

    <main>
      <!-- HERO SECTION -->
      <section class="hero" aria-labelledby="hero-title">
        <div class="hero-grid" aria-hidden="true"></div>
        <div class="hero-glow" aria-hidden="true"></div>

        <div class="hero-inner">
          <div class="hero-copy">

            <div class="event-meta">
              <span class="meta-pill"><span aria-hidden="true">▦</span> <?= e($dates) ?></span>
              <span class="meta-pill"><span aria-hidden="true">⌖</span> <?= e($conf['lieu_nom']) ?>, Constantine</span>
            </div>

            <h1 id="hero-title">
              <?= e($titleName) ?> <span class="year"><?= e($titleYear) ?></span>
              <span class="title-break"><?= styledAmp($conf['theme']) ?></span>
            </h1>

            <p class="tagline"><?= e($conf['slogan']) ?></p>

            <p class="hero-description">
              <?= e($conf['description_courte']) ?>
            </p>

            <div class="actions">
              <a href="register.php" class="btn btn-primary">Register now <span aria-hidden="true">↗</span></a>
              <a href="#about" class="btn btn-secondary"><span class="play-icon" aria-hidden="true">▶</span> Discover the event</a>
            </div>

            <div class="hero-footnote"><span class="footnote-line"></span>Four days of ideas, research and innovation</div>
          </div>

          <div class="hero-visual">
            <div class="visual-orbit orbit-one"></div>
            <div class="visual-orbit orbit-two"></div>
            <div class="ai-visual" role="img" aria-label="Artificial intelligence concept with digital cybersecurity shield"></div>
            <div class="visual-label"><span class="visual-label-dot"></span><?= e($conf['theme']) ?></div>

            <div class="countdown-card" aria-label="Countdown to <?= e($conf['titre']) ?>">
              <div class="countdown-heading"><span>COUNTDOWN TO THE EVENT</span><span class="countdown-status">UPCOMING</span></div>
              <!-- main.js: read the target date with document.getElementById('countdown').dataset.start -->
              <div class="countdown" id="countdown" data-start="<?= e(date('c', strtotime($conf['date_debut']))) ?>">
                <div><b id="cd-d">000</b><small>Days</small></div><span class="count-separator">:</span>
                <div><b id="cd-h">00</b><small>Hours</small></div><span class="count-separator">:</span>
                <div><b id="cd-m">00</b><small>Minutes</small></div><span class="count-separator">:</span>
                <div><b id="cd-s">00</b><small>Seconds</small></div>
              </div>
            </div>
          </div>
        </div>

        <div class="hero-bottom-line"><span>Learn</span><i></i><span>Build</span><i></i><span>Explore</span></div>
      </section>
    </main>
  </div>

  <!-- 01 ABOUT + VENUE -->
  <section class="section about-section" id="about">
    <div class="wrap">
      <div class="about-grid">
        <div class="section-intro">
          <span class="section-kicker">01 / ABOUT THE CONFERENCE</span>
          <h2>Machines that learns <span> the system that acts.</span></h2>
          <p><?= e($conf['description']) ?></p>
          <a href="#program" class="text-link">Explore the program <span aria-hidden="true">↗</span></a>
        </div>
        <div class="about-image" role="img" aria-label="<?= e($conf['lieu_nom']) ?> in Constantine, venue of <?= e($conf['titre']) ?>"></div>
      </div>

      <div class="venue" id="venue">
        <div class="venue-info">
          <span class="section-kicker">THE VENUE</span>
          <h3><?= e($conf['lieu_nom']) ?>, <?= e($conf['salle_principale']) ?></h3>
          <dl>
            <div><dt>City</dt><dd><?= e($conf['adresse']) ?></dd></div>
            <div><dt>Dates</dt><dd><?= e($dates) ?></dd></div>
            <div><dt>Main hall</dt><dd><?= e($conf['salle_principale']) ?></dd></div>
          </dl>
          <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e($coords) ?>" class="text-link" target="_blank" rel="noopener">Open in Google Maps <span aria-hidden="true">↗</span></a>
        </div>
        <div class="venue-map">
          <iframe title="Map of <?= e($conf['lieu_nom']) ?> in Constantine" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
            src="https://maps.google.com/maps?q=<?= e($coords) ?>&amp;z=15&amp;output=embed"></iframe>
        </div>
      </div>
    </div>
  </section>


  <!-- ORGANIZING TEAM -->
  <section class="section team-section" id="organizers">
    <div class="wrap">
      <div class="section-heading">
        <div>
          <span class="section-kicker">THE ORGANIZING TEAM</span>
          <h2>The people behind <span><?= e($conf['titre']) ?>.</span></h2>
        </div>
        <p>Meet the dedicated team bringing <?= e($conf['titre']) ?> to life. From coordination to partnerships, our organizers work together to create an inspiring conference experience.</p>
      </div>

      <div class="organizers-container">
<?php foreach ($team as $m): ?>
        <article class="organizer-card">
          <div class="organizer-avatar">
            <span><?= e(initials($m['nom'])) ?></span>
<?php if (!empty($m['photo'])): ?>
            <img src="<?= e($m['photo']) ?>" alt="<?= e($m['nom']) ?>" loading="lazy" onerror="this.remove()">
<?php endif; ?>
          </div>
          <div class="organizer-info">
            <h3><?= e($m['nom']) ?></h3>
            <p class="organizer-role"><?= e($m['role']) ?></p>
<?php if (!empty($m['institution'])): ?>
            <p class="organizer-university"><?= e($m['institution']) ?></p>
<?php endif; ?>
          </div>
        </article>
<?php endforeach; ?>
<?php if (!$team): ?>
        <p class="organizer-university">The organizing team will be announced soon.</p>
<?php endif; ?>
      </div>
    </div>
  </section>


  <!-- 02 TOPICS -->
  <section class="section topics-section" id="topics">
    <div class="wrap">
      <div class="section-heading">
        <div>
          <span class="section-kicker">02 / EXPLORE THE FIELD</span>
          <h2>Conference <span>topics</span></h2>
        </div>
        <p>Six tracks exploring how robots perceive, learn and act, from deep learning foundations to autonomous systems.</p>
      </div>
      <div class="topic-grid">
<?php foreach ($topics as $i => $t): ?>
        <article class="topic-tile">
          <span class="card-index"><?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?></span>
          <div class="tile-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $topicIcons[$i] ?? $topicIcons[0] ?></svg></div>
          <h3><?= e($t['titre']) ?></h3>
          <p><?= e($t['description']) ?></p>
          <div class="chips">
<?php foreach (array_filter(array_map('trim', explode(',', (string) $t['mots_cles']))) as $kw): ?>
            <span><?= e($kw) ?></span>
<?php endforeach; ?>
          </div>
          <a href="#program" aria-label="See <?= e($t['titre']) ?> in the program">↗</a>
        </article>
<?php endforeach; ?>
<?php if (!$topics): ?>
        <p class="organizer-university">Topics will be announced soon.</p>
<?php endif; ?>
      </div>
    </div>
  </section>

  <!-- 03 SPEAKERS -->
  <section class="section speakers-section" id="speakers">
    <div class="wrap">
      <div class="section-heading">
        <div>
          <span class="section-kicker">03 / THE PEOPLE BEHIND THE IDEAS</span>
          <h2>Meet the <span>speakers</span></h2>
        </div>
        <p>Learn from leading experts and researchers in Robotics, Deep Learning, Computer Vision and Generative AI.</p>
      </div>

      <div class="speaker-grid">
<?php foreach ($speakers as $s): ?>
        <article class="speaker-card">
          <div class="speaker-photo">
            <span><?= e(initials($s['nom'])) ?></span>
<?php if (!empty($s['photo'])): ?>
            <img src="<?= e($s['photo']) ?>" alt="<?= e($s['nom']) ?>" loading="lazy" onerror="this.remove()">
<?php endif; ?>
          </div>
          <h3><?= e($s['nom']) ?></h3>
          <p class="speaker-role"><?= e($s['fonction']) ?></p>
          <p class="speaker-talk"><small>TALK</small><?= e($s['sujet']) ?></p>
        </article>
<?php endforeach; ?>

        <article class="speaker-card speaker-tba">
          <div class="tba-mark" aria-hidden="true">+</div>
          <h3>More speakers soon</h3>
          <p class="speaker-role">New names are announced as the program is finalized.</p>
        </article>
      </div>
    </div>
  </section>


<!-- 04 PROGRAM -->
<section class="section program-schedule" id="program">
  <div class="wrap">
    <div class="section-heading">
      <div>
        <span class="section-kicker">04 / FOUR DAYS OF PROGRAM</span>
        <h2>The conference <span>program</span></h2>
      </div>
      <p>
        Four days of keynotes, research talks, workshops and discussions
        exploring Robotics, Deep Learning and the future of intelligent systems.
      </p>
    </div>

    <div class="day-tabs" role="tablist" aria-label="Conference days">
<?php foreach ($days as $i => $d): $n = $i + 1; ?>
      <button class="day-tab<?= $n === 1 ? ' active' : '' ?>" id="tab-<?= $n ?>" role="tab"
        aria-selected="<?= $n === 1 ? 'true' : 'false' ?>" aria-controls="day-<?= $n ?>" type="button">
        <b>Day <?= $n ?></b><span><?= e(date('F j', strtotime($d['jour']))) ?></span>
      </button>
<?php endforeach; ?>
    </div>

    <div class="day-panels">
<?php foreach ($days as $i => $d): $n = $i + 1; ?>
      <div class="day-panel" id="day-<?= $n ?>" role="tabpanel" aria-labelledby="tab-<?= $n ?>">
        <p class="day-theme">
          <span>Day <?= $n ?> · <?= e(date('F j', strtotime($d['jour']))) ?></span>
          <?= e($d['theme_jour']) ?>
        </p>
        <ol class="sessions">
<?php foreach ($sessionsByDay[$d['jour']] ?? [] as $s):
        $sub = array_filter([$s['intervenant_nom'] ?: $s['note'], $s['salle']]);
?>
          <li class="session">
            <time><?= e(substr($s['heure_debut'], 0, 5)) ?></time>
            <div>
              <h4><?= e($s['titre']) ?></h4>
<?php if ($sub): ?>
              <p><?= e(implode(' · ', $sub)) ?></p>
<?php endif; ?>
            </div>
            <span class="tag <?= e($s['type_session']) ?>"><?= e(ucfirst($s['type_session'])) ?></span>
          </li>
<?php endforeach; ?>
        </ol>
      </div>
<?php endforeach; ?>
    </div>

  </div>
</section>


  <!-- 05 GALLERY -->
  <section class="section gallery-section" id="gallery">
    <div class="wrap">
      <div class="section-heading">
        <div>
          <span class="section-kicker">05 / MOMENTS</span>
          <h2>Photo <span>gallery</span></h2>
        </div>
        <p>A look at the atmosphere of the conference.</p>
      </div>
      <!-- Put your photos in images/gallery/ (photo-1.jpg to photo-6.jpg) or change the src URLs -->
      <div class="gallery-grid">
        <figure class="shot"><img src="images/photo5.png" alt="Opening ceremony" loading="lazy" onerror="this.remove()"><figcaption>Opening ceremony</figcaption></figure>
        <figure class="shot"><img src="images/photo1.jpg" alt="Keynote session" loading="lazy" onerror="this.remove()"><figcaption>Keynote session</figcaption></figure>
        <figure class="shot"><img src="images/photo3.jpg" alt="Hands-on workshop" loading="lazy" onerror="this.remove()"><figcaption>Hands-on workshop</figcaption></figure>
        <figure class="shot"><img src="images/photo4.png" alt="Networking break" loading="lazy" onerror="this.remove()"><figcaption>Networking break</figcaption></figure>
        <figure class="shot"><img src="images/photo2.jpg" alt="Panel discussion" loading="lazy" onerror="this.remove()"><figcaption>Panel discussion</figcaption></figure>
        <figure class="shot"><img src="images/gallery/photo-6.jpg" alt="Awards ceremony" loading="lazy" onerror="this.remove()"><figcaption>Awards ceremony</figcaption></figure>
      </div>
    </div>
  </section>

  <!-- 06 FAQ -->
  <section class="section faq-section" id="faq">
    <div class="wrap">
      <div class="section-heading">
        <div>
          <span class="section-kicker">06 / GOOD TO KNOW</span>
          <h2>Frequently asked <span>questions</span></h2>
        </div>
      </div>
      <div class="faq-list">
        <details class="faq-item"><summary>What are the registration fees?</summary><p>Fees depend on your participant category: student, professional or academic. The details are shown on the registration page.</p></details>
        <details class="faq-item"><summary>Can I cancel my registration?</summary><p>Yes. Contact the organizers through the form below, and we will help you with the cancellation.</p></details>
        <details class="faq-item"><summary>How do I get to the venue?</summary><p>The conference takes place at the <?= e($conf['lieu_nom']) ?>, <?= e($conf['salle_principale']) ?>, in Constantine. Use the map above for directions.</p></details>
        <details class="faq-item"><summary>Is catering included?</summary><p>Lunch breaks are part of the daily program. Details about catering will be confirmed closer to the event.</p></details>
        <details class="faq-item"><summary>Do students need a certificate?</summary><p>Yes. Students upload an enrollment certificate (PDF or image) when they register.</p></details>
        <details class="faq-item"><summary>Will I receive a confirmation?</summary><p>Yes. Your registration is reviewed by the organizers and its status becomes confirmed once approved.</p></details>
      </div>
    </div>
  </section>

  <!-- JOIN -->
  <section class="section program-section" id="join">
    <div class="wrap program-panel">
      <div>
        <span class="section-kicker">BE PART OF THE CONVERSATION</span>
        <h2>Ideas that move technology <span>forward.</span></h2>
        <p>Join the <?= e($conf['titre']) ?> community for discussions, research, workshops and new perspectives on a smarter and safer digital world.</p>
      </div>
      <a href="register.php" class="btn btn-primary">Register for CyberMind <span aria-hidden="true">↗</span></a>
    </div>
  </section>

  <!-- 07 CONTACT -->
  <section class="section contact-section" id="contact">
    <div class="wrap contact-grid">
      <div class="section-intro">
        <span class="section-kicker">07 / GET IN TOUCH</span>
        <h2>Contact the <span>organizers</span></h2>
        <p>Questions about registration, the program or the venue? Send us a message and the organizing team will reply.</p>
        <ul class="contact-list">
          <li><small>E-MAIL</small><a href="mailto:<?= e($conf['email_contact']) ?>"><?= e($conf['email_contact']) ?></a></li>
          <li><small>VENUE</small><span><?= e($venueLine) ?></span></li>
        </ul>
        <div class="socials" aria-label="Social media">
<?php if (!empty($conf['lien_linkedin'])): ?>
          <a href="<?= e($conf['lien_linkedin']) ?>" aria-label="LinkedIn" target="_blank" rel="noopener">LinkedIn</a>
<?php endif; ?>
<?php if (!empty($conf['lien_facebook'])): ?>
          <a href="<?= e($conf['lien_facebook']) ?>" aria-label="Facebook" target="_blank" rel="noopener">Facebook</a>
<?php endif; ?>
<?php if (!empty($conf['lien_instagram'])): ?>
          <a href="<?= e($conf['lien_instagram']) ?>" aria-label="Instagram" target="_blank" rel="noopener">Instagram</a>
<?php endif; ?>
        </div>
      </div>

      <form class="contact-form" id="contact-form" method="post" action="contact.php" novalidate data-demo="true">
        <p class="form-success" id="form-success" role="status" hidden>✔ Message sent. Thank you, we will get back to you soon.</p>
        <div class="field half"><label for="c-name">Name</label><input id="c-name" name="name" type="text" autocomplete="name"><span class="field-error"></span></div>
        <div class="field half"><label for="c-email">E-mail</label><input id="c-email" name="email" type="email" autocomplete="email"><span class="field-error"></span></div>
        <div class="field"><label for="c-subject">Subject</label><input id="c-subject" name="subject" type="text"><span class="field-error"></span></div>
        <div class="field"><label for="c-message">Message</label><textarea id="c-message" name="message" rows="5"></textarea><span class="field-error"></span></div>
        <button class="btn btn-primary" type="submit">Send message <span aria-hidden="true">↗</span></button>
      </form>
    </div>
  </section>

  <!-- FOOTER -->
  <footer id="footer">
    <div class="wrap footer-main">
      <div class="footer-brand">
        <a href="#home" class="brand"><img src="images/logo-cybermind.png" alt="<?= e($conf['titre']) ?>"></a>
        <p><?= e($conf['theme']) ?>, highlighting intelligent learning, robotics, and autonomous systems.</p>
      </div>
      <div class="footer-details">
        <span class="footer-label">EVENT</span>
        <p><?= e($dates) ?></p>
        <p><?= e($venueLine) ?></p>
      </div>
      <div class="footer-details">
        <span class="footer-label">CONTACT</span>
        <a href="mailto:<?= e($conf['email_contact']) ?>"><?= e($conf['email_contact']) ?></a>
      </div>
    </div>
    <div class="wrap footer-bottom">
      <span>© <?= e(date('Y', strtotime($conf['date_debut']))) ?> CyberMind. All rights reserved.</span>
      <a href="#home">Back to top ↑</a>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="main.js"></script>
</body>
</html>
