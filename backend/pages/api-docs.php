<?php
/**
 * Σελίδα Τεκμηρίωσης REST API (Issue #107 · ΚΟ-21).
 * Διαδρομή: backend/pages/api-docs.php
 * Εξαρτάται από: #47 (backend/api/scenarios.php), #88 (backend/api/scenario-leaderboard.php)
 *
 * Προβάλλει συγκεντρωτικά τα διαθέσιμα JSON endpoints του έργου, τις παραμέτρους query,
 * τους κωδικούς κατάστασης HTTP, παραδείγματα κλήσης (curl) και μορφοποιημένες
 * απαντήσεις JSON μέσα στο κοινό layout της εφαρμογής.
 */

// Φορτώνει το βασικό περιβάλλον της εφαρμογής (ρυθμίσεις, βάση/session αν χρειαστεί
// και βοηθητικές συναρτήσεις όπως e() για ασφαλές HTML escaping και url() για διαδρομές).
require_once __DIR__ . '/../includes/bootstrap.php';

// Ορίζει τον τίτλο της σελίδας και το αναγνωριστικό σελίδας πριν φορτωθεί το header.php.
$pageTitle = 'Τεκμηρίωση API — MuseumMysteries';
$activeNav = 'api-docs';

// Κατασκευάζουμε την πλήρη προέλευση (π.χ. http://localhost) ώστε οι εντολές curl
// και τα URLs στα παραδείγματα να είναι άμεσα εκτελέσιμα και πλήρη.
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$origin = $scheme . '://' . $host;

// Ορισμός των τεκμηριωμένων endpoints του REST API.
$endpoints = [
    [
        'id'      => 'scenarios',
        'badge'   => 'GET',
        'path'    => 'backend/api/scenarios.php',
        'issue'   => '#47',
        'title'   => 'Λίστα Δημόσιων Σεναρίων',
        'summary' => 'Επιστρέφει δημοσιευμένα και δημόσια σενάρια (published / public) μαζί με μέση βαθμολογία (rating: string με 2 δεκαδικά ή null αν δεν υπάρχουν αξιολογήσεις), πλήθος αξιολογήσεων και created_at.',
        // Παράμετροι query string που δέχεται το endpoint.
        'params' => [
            [
                'name'     => '—',
                'type'     => '—',
                'required' => 'Όχι',
                'desc'     => 'Δεν απαιτούνται παράμετροι query.',
            ],
        ],
        // Πιθανές αποκρίσεις HTTP και η σημασία τους.
        'statuses' => [
            ['code' => '200 OK', 'desc' => 'Επιτυχής επιστροφή λίστας σεναρίων σε JSON.'],
            ['code' => '405 Method Not Allowed', 'desc' => 'Το αίτημα δεν ήταν τύπου GET.'],
            ['code' => '500 Internal Server Error', 'desc' => 'Σφάλμα βάσης δεδομένων.'],
        ],
        // Παράδειγμα κλήσης curl με πλήρη διεύθυνση και όμορφη μορφοποίηση JSON.
        'curlExample' => 'curl -s "' . $origin . url('backend/api/scenarios.php') . '" | python3 -m json.tool',
        // Παράδειγμα επιτυχούς απόκρισης JSON με ελληνικούς χαρακτήρες (JSON_UNESCAPED_UNICODE)
        // και κανονικά slashes (JSON_UNESCAPED_SLASHES), ευθυγραμμισμένο με την πραγματική δομή.
        'jsonExample' => json_encode([
            'ok'        => true,
            'count'     => 1,
            'scenarios' => [
                [
                    'id'                => 4,
                    'title'             => 'Το μυστήριο στο παλιό ατελιέ',
                    'type'              => 'mystery',
                    'era'               => '19ος αιώνας',
                    'difficulty'        => 'medium',
                    'rating'            => '4.50',
                    'ratings_count'     => 2,
                    'duration'          => 30,
                    'place'             => 'Αίθουσα Τέχνης',
                    'short_description' => 'Σύντομη περιγραφή σεναρίου...',
                    'cover_image'       => null,
                    'created_at'        => '2026-12-01 18:30:00',
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ],
    [
        'id'      => 'scenario-leaderboard',
        'badge'   => 'GET',
        'path'    => 'backend/api/scenario-leaderboard.php',
        'issue'   => '#88 · ΚΟ-17',
        'title'   => 'Κατάταξη (Leaderboard) Δημόσιου Σεναρίου',
        'summary' => 'Επιστρέφει ολοκληρωμένες προσπάθειες για δημοσιευμένο δημόσιο σενάριο, ταξινομημένες κατά σκορ φθίνουσα και χρόνο αύξουσα, εξαιρώντας τον δημιουργό.',
        // Παράμετροι query string για το leaderboard σεναρίου.
        'params' => [
            [
                'name'     => 'id',
                'type'     => 'integer (>= 1)',
                'required' => 'Ναι',
                'desc'     => 'Αναγνωριστικό δημόσιου/δημοσιευμένου σεναρίου.',
            ],
            [
                'name'     => 'limit',
                'type'     => 'integer (1..50)',
                'required' => 'Όχι',
                'desc'     => 'Μέγιστος αριθμός εγγραφών (προεπιλογή 20).',
            ],
        ],
        // Πιθανοί κωδικοί απόκρισης HTTP του endpoint κατάταξης.
        'statuses' => [
            ['code' => '200 OK', 'desc' => 'Επιτυχής επιστροφή κατάταξης σε JSON.'],
            ['code' => '400 Bad Request', 'desc' => 'Λείπει ή δεν είναι έγκυρο το id.'],
            ['code' => '404 Not Found', 'desc' => 'Δεν βρέθηκε δημοσιευμένο δημόσιο σενάριο.'],
            ['code' => '405 Method Not Allowed', 'desc' => 'Το αίτημα δεν ήταν τύπου GET.'],
            ['code' => '500 Internal Server Error', 'desc' => 'Σφάλμα βάσης δεδομένων.'],
        ],
        // Παράδειγμα εντολής curl με πλήρη διεύθυνση για το leaderboard.
        'curlExample' => 'curl -s "' . $origin . url('backend/api/scenario-leaderboard.php?id=4&limit=20') . '" | python3 -m json.tool',
        // Παράδειγμα επιτυχούς απάντησης JSON με κατάταξη παικτών.
        'jsonExample' => json_encode([
            'ok'         => true,
            'scenarioId' => 4,
            'title'      => 'Το μυστήριο στο παλιό ατελιέ',
            'count'      => 3,
            'entries'    => [
                [
                    'rank'              => 1,
                    'playerDisplayName' => 'agatha99',
                    'score'             => 850,
                    'completionTimeSec' => 290,
                ],
                [
                    'rank'              => 2,
                    'playerDisplayName' => 'sherlock_g',
                    'score'             => 850,
                    'completionTimeSec' => 340,
                ],
                [
                    'rank'              => 3,
                    'playerDisplayName' => 'poirot_k',
                    'score'             => 720,
                    'completionTimeSec' => 410,
                ],
            ],
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    ],
];

// Περιλαμβάνει την κοινή κεφαλίδα της εφαρμογής (η οποία ανοίγει και το <main class="page">).
require APP_ROOT . '/backend/includes/header.php';
?>

<!-- Κύριο περιεχόμενο της σελίδας τεκμηρίωσης API (χρησιμοποιούμε <div> ώστε να μην υπάρχει διπλό <main>) -->
<div class="api-docs">
  <!-- Εισαγωγικό πλαίσιο τίτλου και περιγραφής του issue #107 -->
  <header class="paper api-docs__header">
    <h1 class="api-docs__title">ΤΕΚΜΗΡΙΩΣΗ REST API</h1>
    <p class="api-docs__lead">
      Διαθέσιμα JSON endpoints, παράμετροι, κωδικοί απόκρισης HTTP και παραδείγματα αιτημάτων/απαντήσεων (Issue #107 · ΚΟ-21).
    </p>
  </header>

  <!-- Επανάληψη για κάθε endpoint ώστε να αποδοθεί πλήρης κάρτα τεκμηρίωσης -->
  <?php foreach ($endpoints as $ep): ?>
    <section id="<?= e($ep['id']) ?>" class="paper api-docs__card">
      <!-- Γραμμή μεθόδου HTTP, πλήρους URL endpoint και σχετικού issue -->
      <div class="api-docs__endpoint">
        <span class="badge"><?= e($ep['badge']) ?></span>
        <code class="api-docs__url"><?= e($origin . url($ep['path'])) ?></code>
        <span class="badge"><?= e($ep['issue']) ?></span>
      </div>

      <!-- Τίτλος και σύνοψη λειτουργικότητας -->
      <h2 class="api-docs__heading"><?= e($ep['title']) ?></h2>
      <p class="api-docs__summary"><?= e($ep['summary']) ?></p>

      <!-- Πίνακας παραμέτρων query -->
      <h3 class="api-docs__heading">Παράμετροι</h3>
      <div class="table-wrap api-docs__table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">Όνομα</th>
              <th scope="col">Τύπος</th>
              <th scope="col">Υποχρεωτική</th>
              <th scope="col">Περιγραφή</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ep['params'] as $param): ?>
              <tr>
                <td><code><?= e($param['name']) ?></code></td>
                <td><?= e($param['type']) ?></td>
                <td><?= e($param['required']) ?></td>
                <td><?= e($param['desc']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Πίνακας κωδικών κατάστασης HTTP -->
      <h3 class="api-docs__heading">Κωδικοί Κατάστασης HTTP</h3>
      <div class="table-wrap api-docs__table-wrap">
        <table class="table">
          <thead>
            <tr>
              <th scope="col">Κωδικός</th>
              <th scope="col">Περιγραφή</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($ep['statuses'] as $st): ?>
              <tr>
                <td><code><?= e($st['code']) ?></code></td>
                <td><?= e($st['desc']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Παράδειγμα αιτήματος με curl και οριζόντιο scroll αν ξεπεράσει το πλάτος -->
      <h3 class="api-docs__heading">Παράδειγμα Αιτήματος</h3>
      <pre class="api-docs__code"><code><?= e((string) $ep['curlExample']) ?></code></pre>

      <!-- Παράδειγμα μορφοποιημένης απόκρισης JSON -->
      <h3 class="api-docs__heading">Παράδειγμα Απάντησης JSON</h3>
      <pre class="api-docs__code api-docs__code--last"><code><?= e((string) $ep['jsonExample']) ?></code></pre>
    </section>
  <?php endforeach; ?>
</div>

<?php
// Περιλαμβάνει το κοινό υποσέλιδο της εφαρμογής (το οποίο κλείνει και το <main>).
require APP_ROOT . '/backend/includes/footer.php';