<?php
// The search boxes, used on the homepage and on Browse Homes. Needs $filter.
require_once __DIR__ . '/location-fields.php';
$boxStyle = 'flex:1 1 180px;min-width:0;display:flex;flex-direction:column;gap:7px';
$arrow = '<span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374">' . icon('chevron', 18) . '</span>';
$lists = [
    'type' => ['Property type', ['' => 'Any type'] + array_combine(PROPERTY_TYPES, PROPERTY_TYPES)],
    'max'  => ['Monthly rent', ['' => 'Any price'] + array_combine(RENT_LIMITS, array_map(fn (int $limit): string => 'Up to ' . money($limit), RENT_LIMITS))],
    'beds' => ['Bedrooms', ['' => 'Any', 1 => '1 or more', 2 => '2 or more', 3 => '3 or more']],
];
?>
<?= locationFilters($filter, ['city', 'district'], $boxStyle, true) ?>
<div style="<?= $boxStyle ?>"><label for="home-q" style="<?= LABEL_STYLE ?>">Neighborhood</label><input id="home-q" name="q" class="fld" type="text" maxlength="100" placeholder="Area or home name" value="<?= e($filter['q']) ?>" style="<?= FIELD_STYLE ?>"></div>
<?php foreach ($lists as $name => [$label, $choices]): ?>
<div style="<?= $boxStyle ?>"><label for="home-<?= $name ?>" style="<?= LABEL_STYLE ?>"><?= $label ?></label><span style="position:relative;display:block"><select id="home-<?= $name ?>" name="<?= $name ?>" class="fld" style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach ($choices as $value => $text): ?>
<option value="<?= $value ?>"<?= (string) $value === (string) $filter[$name] ? ' selected' : '' ?>><?= $text ?></option>
<?php endforeach; ?>
</select><?= $arrow ?></span></div>
<?php endforeach; ?>
<button type="submit" class="bp" style="<?= buttonStyle('primary') ?>min-height:46px;flex:1 1 150px"><?= icon('search', 18) ?>Search homes</button>
