<?php
declare(strict_types=1);

/**
 * Budget & Impact Calculator — CINF362
 * Form input is processed in PHP; results are shown as formatted HTML.
 */

$errors = [];
$results = null;

$peopleServed = '';
$programHours = '';
$budget = '';
$weeks = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $peopleServed = trim((string) ($_POST['people_served'] ?? ''));
    $programHours = trim((string) ($_POST['program_hours'] ?? ''));
    $budget = trim((string) ($_POST['budget'] ?? ''));
    $weeks = trim((string) ($_POST['weeks'] ?? ''));

    if ($peopleServed === '' || !is_whole_positive_int_string($peopleServed)) {
        $errors[] = 'People served must be a positive whole number (no decimals).';
    }

    if ($programHours === '' || !is_positive_decimal_max2_places($programHours)) {
        $errors[] = 'Enter total program hours as a positive number with at most 2 decimal places.';
    }

    if ($budget === '' || !is_non_negative_decimal_max2_places($budget)) {
        $errors[] = 'Enter total spent as a number with at most 2 decimal places.';
    }

    if ($weeks === '' || !is_positive_decimal_max2_places($weeks)) {
        $errors[] = 'Enter weeks as a positive number with at most 2 decimal places.';
    }

    if ($errors === []) {
        $people = (int) round((float) $peopleServed);
        $hours = (float) $programHours;
        $totalBudget = (float) $budget;
        $periodWeeks = (float) $weeks;

        $results = [
            'cost_per_person' => $totalBudget / $people,
            'cost_per_hour' => $totalBudget / $hours,
            'minutes_per_person' => ($hours * 60) / $people,
            'people_per_week' => $people / $periodWeeks,
            'weekly_budget' => $totalBudget / $periodWeeks,
            'budget_per_person_per_week' => $totalBudget / $people / $periodWeeks,
            'projected_annual_reach' => (int) round(($people / $periodWeeks) * 52),
        ];
    }
}

/** Whole positive integer, digits only (no e/scientific notation). */
function is_whole_positive_int_string(string $s): bool
{
    if ($s === '' || preg_match('/^\d+$/', $s) !== 1) {
        return false;
    }

    return (int) $s > 0;
}

/** Positive number with at most two digits after the decimal. */
function is_positive_decimal_max2_places(string $s): bool
{
    if ($s === '' || preg_match('/^\d+(\.\d{1,2})?$/', $s) !== 1) {
        return false;
    }

    return (float) $s > 0;
}

/** Zero or positive; at most two decimal places. */
function is_non_negative_decimal_max2_places(string $s): bool
{
    if ($s === '' || preg_match('/^\d+(\.\d{1,2})?$/', $s) !== 1) {
        return false;
    }

    return (float) $s >= 0;
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function fmtMoney(float $n): string
{
    return '$' . number_format($n, 2);
}

/**
 * Plain-text report for download / share (built server-side).
 */
function build_results_report(array $r, string $peopleServed, string $programHours, string $budget, string $weeks): string
{
    $lines = [
        'Budget & Impact Calculator — Results',
        str_repeat('=', 44),
        'Generated: ' . date('Y-m-d H:i'),
        '',
        'Your inputs',
        '- People served: ' . $peopleServed,
        '- Total program hours: ' . $programHours,
        '- Total spent (this period): ' . fmtMoney((float) $budget),
        '- Weeks this period: ' . $weeks,
        '',
        'Calculated metrics',
        '- Cost per person served: ' . fmtMoney($r['cost_per_person']),
        '- Cost per program hour: ' . fmtMoney($r['cost_per_hour']),
        '- Program minutes per person: ' . number_format($r['minutes_per_person'], 2) . ' min',
        '- Average people served per week: ' . number_format($r['people_per_week'], 2),
        '- Weekly spend: ' . fmtMoney($r['weekly_budget']),
        '- Spend per person per week: ' . fmtMoney($r['budget_per_person_per_week']),
        '- Projected annual reach (52 weeks at this weekly pace): ' . number_format($r['projected_annual_reach']) . ' people',
        '',
        '— Budget & Impact Calculator',
    ];

    return implode("\n", $lines);
}

/**
 * Short, post-friendly snapshot for Share / social (not the full report).
 */
function build_share_snapshot(array $r, string $peopleServed, string $programHours, string $budget, string $weeks): string
{
    $lines = [
        'Budget & Impact — results snapshot',
        '',
        'Cost per person served: ' . fmtMoney($r['cost_per_person']),
        'Cost per program hour: ' . fmtMoney($r['cost_per_hour']),
        'Program minutes per person: ' . number_format($r['minutes_per_person'], 2) . ' min',
        'Average people served per week: ' . number_format($r['people_per_week'], 2),
        'Weekly spend: ' . fmtMoney($r['weekly_budget']),
        'Spend per person per week: ' . fmtMoney($r['budget_per_person_per_week']),
        'Projected annual reach: ' . number_format($r['projected_annual_reach']) . ' people',
        '',
        'Inputs: ' . $peopleServed . ' people · ' . $programHours . ' hrs · ' . fmtMoney((float) $budget) . ' spent · ' . $weeks . ' wk',
    ];

    return implode("\n", $lines);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="favicon.svg" type="image/svg+xml" sizes="any">
    <title>Budget &amp; Impact Calculator</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <main class="page">
        <header class="page-header">
            <h1>Budget &amp; Impact Calculator</h1>
            <p class="intro">Enter your program data below and hit Calculate</p>
        </header>

        <?php if ($errors !== []): ?>
            <div class="messages error" role="alert">
                <strong>Please correct:</strong>
                <ul>
                    <?php foreach ($errors as $msg): ?>
                        <li><?= h($msg) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form class="card card--form" method="post" action="">
            <h2 class="card-heading">Program Data</h2>
            <div class="field">
                <label for="people_served">People served (this period)</label>
                <input type="text" id="people_served" name="people_served" inputmode="numeric" autocomplete="off"
                    class="input-num" data-integer="1"
                    value="<?= h($peopleServed) ?>" required placeholder="e.g. 120">
            </div>
            <div class="field">
                <label for="program_hours">Total program hours (all sessions)</label>
                <input type="text" id="program_hours" name="program_hours" inputmode="decimal" autocomplete="off"
                    class="input-num" data-max-decimals="2"
                    value="<?= h($programHours) ?>" required placeholder="e.g. 80 or 80.5">
            </div>
            <div class="field">
                <label for="budget">Total spent for this period ($)</label>
                <input type="text" id="budget" name="budget" inputmode="decimal" autocomplete="off"
                    class="input-num" data-max-decimals="2"
                    value="<?= h($budget) ?>" required placeholder="e.g. 15000 or 15000.5">
            </div>
            <div class="field">
                <label for="weeks">Weeks this period covers</label>
                <input type="text" id="weeks" name="weeks" inputmode="decimal" autocomplete="off"
                    class="input-num" data-max-decimals="2"
                    value="<?= h($weeks) ?>" required placeholder="e.g. 10 or 10.5">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Calculate</button>
            </div>
        </form>

        <?php if ($results !== null): ?>
            <section id="impact-results" class="card card--results results" tabindex="-1" aria-labelledby="impact-results-heading" aria-live="polite">
                <h2 id="impact-results-heading" class="card-heading">Results</h2>
                <dl class="results-grid">
                    <div class="stat">
                        <dt>Cost per person served</dt>
                        <dd><?= fmtMoney($results['cost_per_person']) ?></dd>
                    </div>
                    <div class="stat">
                        <dt>Cost per program hour</dt>
                        <dd><?= fmtMoney($results['cost_per_hour']) ?></dd>
                    </div>
                    <div class="stat">
                        <dt>Program minutes per person</dt>
                        <dd><?= number_format($results['minutes_per_person'], 2) ?> min</dd>
                    </div>
                    <div class="stat">
                        <dt>Average people served per week</dt>
                        <dd><?= number_format($results['people_per_week'], 2) ?></dd>
                    </div>
                    <div class="stat">
                        <dt>Weekly spend</dt>
                        <dd><?= fmtMoney($results['weekly_budget']) ?></dd>
                    </div>
                    <div class="stat">
                        <dt>Spend per person per week</dt>
                        <dd><?= fmtMoney($results['budget_per_person_per_week']) ?></dd>
                    </div>
                    <div class="stat stat--wide">
                        <dt>Projected annual reach (52 weeks at this weekly pace)</dt>
                        <dd><?= number_format($results['projected_annual_reach']) ?> people</dd>
                    </div>
                </dl>

                <div class="results-actions">
                    <button type="button" class="btn-secondary" id="download-results">Download PDF</button>
                    <button type="button" class="btn-secondary" id="share-results">Share</button>
                </div>
                <p class="share-status" id="share-status" role="status" aria-live="polite"></p>

                <div class="social-share" role="group" aria-label="Share results on social networks">
                    <p class="social-share-label">Share on social</p>
                    <div class="social-share-buttons">
                        <button type="button" class="btn-social" data-social="x" title="Share on X">X</button>
                        <button type="button" class="btn-social" data-social="linkedin" title="Share page on LinkedIn">LinkedIn</button>
                        <button type="button" class="btn-social" data-social="facebook" title="Share page on Facebook">Facebook</button>
                        <button type="button" class="btn-social" data-social="threads" title="Share on Threads">Threads</button>
                        <button type="button" class="btn-social" data-social="whatsapp" title="Share on WhatsApp">WhatsApp</button>
                        <button type="button" class="btn-social" data-social="instagram" title="Copy text to paste in the Instagram app">Instagram</button>
                    </div>
                    <p class="social-share-hint" id="social-hint" role="status" aria-live="polite"></p>
                </div>

                <div class="results-reset">
                    <a class="btn-primary" href="<?= h($_SERVER['PHP_SELF'] ?? 'index.php') ?>">Calculate Another Program</a>
                </div>

                <script type="application/json" id="results-data"><?php
                    $payload = [
                        'filename' => 'budget-impact-results-' . date('Y-m-d') . '.pdf',
                        'text' => build_results_report(
                            $results,
                            $peopleServed,
                            $programHours,
                            $budget,
                            $weeks
                        ),
                        'snapshot' => build_share_snapshot(
                            $results,
                            $peopleServed,
                            $programHours,
                            $budget,
                            $weeks
                        ),
                    ];
                    echo json_encode(
                        $payload,
                        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
                    );
                    ?></script>
            </section>
        <?php endif; ?>
    </main>
    <script src="inputs.js" defer></script>
    <?php if ($results !== null): ?>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js" defer></script>
        <script src="results-actions.js" defer></script>
    <?php endif; ?>
</body>
</html>
