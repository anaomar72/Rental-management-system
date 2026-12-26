<?php
// The tenant's home page: search, open homes, own requests and the current lease.
require __DIR__ . '/../includes/init.php';
require __DIR__ . '/../includes/form-fields.php';
require __DIR__ . '/../includes/homes.php';
require __DIR__ . '/../includes/location-fields.php';
require __DIR__ . '/../includes/requests.php';
require __DIR__ . '/../includes/stats.php';
$currentUser = requireRole('tenant');

// 1. The search. It uses the same rules as Browse Homes.
$filter = ['beds' => ''] + readHomeFilter();
$isSearching = implode('', $filter) !== '';
['total' => $homeTotal, 'homes' => $homes] = findOpenHomes($filter, 6);
$types = ['' => 'Any type'] + array_combine(PROPERTY_TYPES, PROPERTY_TYPES);
$limits = ['' => 'Any price'];
foreach (RENT_LIMITS as $limit) {
    $limits[$limit] = 'Up to ' . money($limit);
}

// 2. The tenant's own requests: approved ones first, because they need an answer.
$requests = findRequests(['r.tenant_id' => $currentUser['id']]);
$ofStatus = fn (string $status): array => array_values(array_filter($requests, fn (array $request): bool => $request['status'] === $status));
$approved = $ofStatus('approved');
$waiting = $ofStatus('pending');
$shownRequests = array_slice([...$approved, ...$waiting], 0, 4) ?: array_slice($requests, 0, 3);
$requestText = match (true) {
    $waiting && $approved => ucfirst(numberWord(count($waiting))) . ' waiting for an answer, ' . numberWord(count($approved)) . ' approved',
    (bool) $waiting       => ucfirst(numberWord(count($waiting))) . ' waiting for an answer',
    (bool) $approved      => ucfirst(numberWord(count($approved))) . ' approved',
    default               => 'Nothing is waiting for an answer',
};

// 3. The leases. The one that runs today comes before one that starts later.
$rentals = findRentals(['l.tenant_id' => $currentUser['id']]);
$running = array_values(array_filter($rentals, fn (array $rental): bool => rentalState($rental) === 'active'));
$upcoming = array_values(array_filter($rentals, fn (array $rental): bool => rentalState($rental) === 'upcoming'));
$rental = $running[0] ?? $upcoming[0] ?? null;

// 4. The sentence under the greeting.
$sentences = [];
if ($running) {
    $daysLeft = (int) date_diff(date_create('today'), date_create($running[0]['end_date']))->days;
    $sentences[] = 'Your lease ends ' . match ($daysLeft) { 0 => 'today', 1 => 'tomorrow', default => 'in ' . $daysLeft . ' days' } . '.';
} elseif ($upcoming) {
    $sentences[] = 'Your lease for ' . $upcoming[0]['title'] . ' starts ' . longDate($upcoming[0]['start_date']) . '.';
}
$answers = [];
if ($approved) {
    $answers[] = count($approved) === 1 ? $approved[0]['title'] . ' is approved' : count($approved) . ' of your requests are approved';
}
if ($waiting) {
    $answers[] = count($waiting) === 1 ? $waiting[0]['title'] . ' has yet to answer' : numberWord(count($waiting)) . ' requests are waiting for an answer';
}
if ($answers) {
    $sentences[] = ucfirst(implode(', and ', $answers)) . '.';
}

$pageTitle = 'Home';
$activePage = 'overview';
require __DIR__ . '/../includes/app-header.php';
$boxStyle = FIELD_STYLE . 'appearance:none;padding-right:38px';
$linkStyle = 'font-size:14px;font-weight:600;text-decoration:none;padding:4px 0';
?>
<section style="position:relative;border-radius:12px;background:#14243A;display:flex;flex-wrap:wrap;overflow:hidden"><div style="flex:1.2 1 420px;min-width:0;padding:clamp(24px,3.500vw,44px);display:flex;flex-direction:column;gap:12px"><h1 style="margin:0;<?= TITLE_FONT ?>font-size:clamp(28px,3vw,38px);line-height:1.15;letter-spacing:-.03em;color:#fff;overflow-wrap:anywhere"><?= e(greeting() . ', ' . $currentUser['first_name']) ?></h1><p style="margin:0;max-width:440px;font-size:16px;line-height:1.55;color:#D5DBE3;overflow-wrap:anywhere"><?= e(implode(' ', $sentences) ?: 'Find a home you like and send your first request.') ?></p>
<form method="get" data-auto-submit style="margin-top:20px;display:flex;flex-wrap:wrap;gap:10px"><div style="flex:1 1 100%"><span style="position:relative;display:block"><label for="ts" class="sr">Search homes</label><input id="ts" name="q" type="search" class="fld" maxlength="100" placeholder="Area, district or home name" value="<?= e($filter['q']) ?>" style="<?= FIELD_STYLE ?>padding-left:42px"><span style="position:absolute;left:14px;top:14px;pointer-events:none;color:#586374"><?= icon('search', 18) ?></span></span></div>
<?= locationFilters($filter, ['district'], 'flex:1 1 150px', false) ?>
<?php foreach (['type' => ['Property type', $types], 'max' => ['Monthly rent', $limits]] as $name => [$label, $choices]): ?>
<div style="flex:1 1 150px"><label for="home-<?= $name ?>" class="sr"><?= $label ?></label><span style="position:relative;display:block"><select id="home-<?= $name ?>" name="<?= $name ?>" class="fld" style="<?= $boxStyle ?>">
<?php foreach ($choices as $value => $text): ?>
<option value="<?= $value ?>"<?= (string) $value === (string) $filter[$name] ? ' selected' : '' ?>><?= $text ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span></div>
<?php endforeach; ?>
<button type="submit" class="sr">Search</button></form></div><img class="hm" src="<?= asset('images/living-room-large.jpg') ?>" alt="Bright living room with a garden view" style="flex:1 1 320px;min-width:0;width:40%;height:290px;min-height:100%;object-fit:cover;display:block"></section>

<section style="display:flex;flex-direction:column;gap:18px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('Homes you can rent now', countText($homeTotal, 'home') . ($isSearching ? ($homeTotal === 1 ? ' matches' : ' match') . ' your search' : ' open to requests')) ?><a class="ln" href="<?= e(url('homes.php?' . http_build_query(array_filter($filter)))) ?>" style="<?= $linkStyle ?>">Browse all homes</a></div>
<?php if ($homes): ?>
<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(300px,100%),1fr));gap:22px">
<?php foreach ($homes as $home): ?>
<?php require __DIR__ . '/../includes/home-card.php'; ?>
<?php endforeach; ?>
</div>
<?php else: ?>
<div style="<?= CARD_STYLE ?>"><?= $isSearching
    ? emptyState('search', 'No homes match your search', 'Try a higher price or another district.', '<a class="bs" href="' . url('tenant/dashboard.php') . '" style="' . buttonStyle('secondary') . '">Clear search</a>')
    : emptyState('home', 'No homes are open right now', 'Please look again in a few days.') ?></div>
<?php endif; ?>
</section>

<div style="display:flex;flex-wrap:wrap;gap:20px">
<section style="<?= CARD_STYLE ?>flex:1 1 420px;min-width:0;padding:24px 24px 12px;display:flex;flex-direction:column;gap:16px"><div style="<?= CARD_TOP_STYLE ?>"><?= cardHeading('My requests', $requestText) ?><a class="ln" href="<?= url('tenant/requests.php') ?>" style="<?= $linkStyle ?>">See all requests</a></div><div>
<?php $showWithdraw = false; ?>
<?php foreach ($shownRequests as $index => $request): ?>
<?php $index++;   // so that the first row has a line above it too, as in the design ?>
<?php require __DIR__ . '/../includes/request-row.php'; ?>
<?php endforeach; ?>
<?php if (!$shownRequests): ?>
<?= emptyState('requests', 'You have not sent a request yet', 'Open a home and choose when you want to move in.') ?>
<?php endif; ?>
</div></section>
<?php if ($rental): ?>
<?php $isSmall = true; ?>
<?php require __DIR__ . '/../includes/rental-card.php'; ?>
<?php else: ?>
<section style="<?= CARD_STYLE ?>flex:1 1 420px;min-width:0;padding:24px"><?= cardHeading('Current rental') . emptyState('key', 'You are not renting a home yet', 'After you accept a lease, it appears here.') ?></section>
<?php endif; ?>
</div>

<?php if ($rentals): ?>
<section style="<?= CARD_STYLE ?>overflow:hidden"><div style="padding:24px 24px 18px;<?= CARD_TOP_STYLE ?>"><?= cardHeading('Rental history') ?><?php if (count($rentals) > 5): ?><a class="ln" href="<?= url('tenant/history.php') ?>" style="<?= $linkStyle ?>">See all</a><?php endif; ?></div><?= rentalTable(array_slice($rentals, 0, 5), ['landlord']) ?></section>
<?php endif; ?>
<?php
require __DIR__ . '/../includes/app-footer.php';
