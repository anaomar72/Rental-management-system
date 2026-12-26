<?php
// The Add Property and Edit Property page. It edits when the address has ?id=
//
// landlord/property-form.php and admin/property-form.php set these, then include this file:
//   $landlordId  only this landlord's homes can be edited. null means every home (admin).
//   $listPage    where Cancel and Save go to
require __DIR__ . '/properties.php';
require __DIR__ . '/uploads.php';
require __DIR__ . '/location-fields.php';

// 1. Find the property when editing.
$property = null;
if (isset($_GET['id'])) {
    $property = findOwnProperty(toId($_GET['id']), $landlordId);
    if ($property === null) {
        setFlash('error', 'That property was not found.');
        redirect($listPage);
    }
}
$photos = $property ? propertyPhotos($property['id']) : [];
$allAmenities = allAmenities();

// 2. Starting values: the saved property, or empty boxes.
$values = ['title' => '', 'type' => 'House', 'rent' => '',
    'bedrooms' => '', 'bathrooms' => '', 'floor_area' => '', 'description' => '', 'available_from' => ''];
$place = locationValues($property);
$chosenAmenities = [];
if ($property) {
    foreach (array_keys($values) as $name) {
        $values[$name] = (string) $property[$name];
    }
    $values['rent'] = number_format((float) $property['rent']);
    $chosenAmenities = propertyAmenityIds($property['id']);
}
$values += $place;
$errors = [];
$alert = '';

// An admin chooses the landlord of a new property. The landlord of an existing one stays the same.
$landlords = $landlordId === null ? landlordChoices($property['landlord_id'] ?? 0) : [];
$ownerId = $property['landlord_id'] ?? $landlordId ?? 0;

// 3. The form was sent without JavaScript. Normally property-form.js sends it to api/properties.php.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = submitProperty($property, $landlordId);
    ['values' => $values, 'amenities' => $chosenAmenities, 'owner' => $ownerId, 'errors' => $errors, 'alert' => $alert] = $result;

    if (!$errors && $alert === '') {
        setFlash('success', $property ? 'Your changes were saved' : 'Property saved and listed');
        redirect($listPage);
    }

    // A browser never keeps chosen files after an error, so ask for them again.
    if (uploadedFiles('photos') && !isset($errors['photos'])) {
        $errors['photos'] = 'Please choose your new photos again.';
    }
}

$pageTitle = $property ? 'Edit Property' : 'Add Property';
$pageSection = $landlordId === null ? 'Properties' : 'My Properties';
$activePage = 'properties';
$usesForms = true;
$fieldsetStyle = 'margin:0;border:0;border-top:1px solid #E5E3DC;padding:26px 0;display:flex;flex-direction:column;gap:18px;min-width:0';
$rowStyle = 'display:flex;flex-wrap:wrap;gap:12px 18px';
$coverPath = $photos[0]['file_path'] ?? null;

// The heading of each part of the form.
$sectionHeading = fn (string $title, string $text): string =>
    '<legend class="sr">' . $title . '</legend><div><h2 style="margin:0;' . TITLE_FONT . 'font-size:18px;line-height:1.35;letter-spacing:-.01em;color:#14243A">'
    . $title . '</h2><p style="margin:4px 0 0;font-size:13.5px;line-height:1.5;color:#586374">' . $text . '</p></div>';

require __DIR__ . '/app-header.php';
?>
<div style="display:flex;flex-wrap:wrap;gap:18px;justify-content:space-between;align-items:flex-end"><div><h1 style="margin:0;<?= TITLE_FONT ?>font-size:32px;line-height:1.2;letter-spacing:-.025em;color:#14243A"><?= $property ? 'Edit property' : 'Add a property' ?></h1><p style="margin:8px 0 0;font-size:15.5px;line-height:1.5;color:#586374">Tenants see this information on your listing. You can change it at any time.</p></div></div>
<div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start"><form method="post" enctype="multipart/form-data" class="property-form" data-check="" data-property-form="<?= $property['id'] ?? '' ?>" data-list-page="<?= url($listPage) ?>" style="<?= CARD_STYLE ?>flex:2 1 520px;min-width:0;padding:4px 28px 24px">
<?= csrfField() ?>
<?php if ($alert !== ''): ?><div style="padding-top:20px"><?= formAlert($alert) ?></div><?php endif; ?>
<fieldset style="<?= $fieldsetStyle ?>"><?= $sectionHeading('Property details', 'The name and place people will search for') ?>
<div style="<?= $rowStyle ?>">
<?= textField('title', 'Property title', $values['title'], $errors['title'] ?? '', [
    'flex' => '2 1 300px', 'placeholder' => 'For example, Courtyard House', 'message' => 'Give the property a title.',
    'rules' => 'required maxlength="120" pattern=".*\S.*"',
]) ?>
<div style="flex:1 1 200px;display:flex;flex-direction:column;gap:7px"><label for="field-type" style="<?= LABEL_STYLE ?>">Property type</label><span style="position:relative;display:block"><select id="field-type" name="type" class="fld" style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach (PROPERTY_TYPES as $type): ?>
<option<?= $values['type'] === $type ? ' selected' : '' ?>><?= $type ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span></div></div>
<?php if ($landlordId === null): ?>
<div style="display:flex;flex-direction:column;gap:7px;padding-bottom:25px"><label for="field-landlord" style="<?= LABEL_STYLE ?>">Landlord</label><span style="position:relative;display:block"><select id="field-landlord" name="landlord" class="fld"<?= $property ? ' disabled' : '' ?> style="<?= FIELD_STYLE ?>appearance:none;padding-right:38px">
<?php foreach ($landlords as $id => $name): ?>
<option value="<?= $id ?>"<?= $ownerId === $id ? ' selected' : '' ?>><?= e($name) ?></option>
<?php endforeach; ?>
</select><span style="position:absolute;right:12px;top:14px;pointer-events:none;color:#586374"><?= icon('chevron', 18) ?></span></span></div>
<?php endif; ?>
<?= locationFields($values, $errors, 'all') ?>
</fieldset>
<fieldset style="<?= $fieldsetStyle ?>"><?= $sectionHeading('Size and rent', 'Monthly amount, before utilities') ?>
<div style="<?= $rowStyle ?>">
<?= textField('rent', 'Monthly rent (USD)', $values['rent'], $errors['rent'] ?? '', [
    'flex' => '1 1 160px', 'prefix' => '$', 'placeholder' => '0', 'message' => 'Enter a whole amount, such as 450.',
    'rules' => 'required inputmode="numeric" pattern="[1-9]\d{0,2}(,?\d{3})*"',
]) ?>
<?= textField('bedrooms', 'Bedrooms', $values['bedrooms'], $errors['bedrooms'] ?? '', [
    'flex' => '1 1 100px', 'type' => 'number', 'placeholder' => '0', 'message' => 'Enter 1 or more.', 'rules' => 'required min="1" max="50"',
]) ?>
<?= textField('bathrooms', 'Bathrooms', $values['bathrooms'], $errors['bathrooms'] ?? '', [
    'flex' => '1 1 100px', 'type' => 'number', 'placeholder' => '0', 'message' => 'Enter 1 or more.', 'rules' => 'required min="1" max="50"',
]) ?>
<?= textField('floor_area', 'Floor area (m²)', $values['floor_area'], $errors['floor_area'] ?? '', [
    'flex' => '1 1 130px', 'type' => 'number', 'placeholder' => '0', 'message' => 'Enter the area.', 'rules' => 'required min="1" max="60000"',
]) ?>
</div>
<div style="display:flex;flex-direction:column;gap:7px"><label for="field-description" style="<?= LABEL_STYLE ?>">Description<?= OPTIONAL_TEXT ?></label><textarea id="field-description" name="description" class="fld" rows="4" maxlength="5000" placeholder="What makes this home a good place to live?" style="<?= FIELD_STYLE ?>height:auto;padding:12px 14px;line-height:1.55;resize:vertical"><?= e($values['description']) ?></textarea></div></fieldset>
<fieldset style="<?= $fieldsetStyle ?>"><?= $sectionHeading('Availability and features', 'When a tenant can move in, and what the home has') ?>
<div style="<?= $rowStyle ?>">
<?= textField('available_from', 'Available from', $values['available_from'], $errors['available_from'] ?? '', [
    'flex' => '0 1 240px', 'type' => 'date', 'optional' => true, 'hint' => 'Leave empty if it is ready now',
    'message' => 'Choose a full date, or leave it empty.', 'rules' => 'min="2000-01-01" max="2100-12-31"',
]) ?>
</div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(180px,100%),1fr));gap:0 18px" role="group" aria-label="What it has">
<?php foreach ($allAmenities as $amenityId => $name): ?>
<label style="display:flex;align-items:center;gap:10px;min-height:40px;font-size:14.5px;cursor:pointer"><input type="checkbox" name="amenities[]" value="<?= $amenityId ?>"<?= in_array($amenityId, $chosenAmenities) ? ' checked' : '' ?> style="width:19px;height:19px;margin:0;accent-color:#347C78"><?= e($name) ?></label>
<?php endforeach; ?>
</div></fieldset>
<fieldset style="<?= $fieldsetStyle ?>"><?= $sectionHeading('Photos', 'The first photo is the cover. Use at least three, 1200 px wide or larger.') ?>
<div style="display:flex;flex-wrap:wrap;gap:14px">
<?php foreach ($photos as $index => $photo): ?>
<?php $caption = $photo['caption'] ?? 'Photo ' . ($index + 1); ?>
<figure style="margin:0;flex:1 1 130px;max-width:220px;position:relative"><img src="<?= e(url($photo['file_path'])) ?>" alt="<?= e($caption) ?>" style="display:block;width:100%;height:112px;border-radius:7px;object-fit:cover"><figcaption style="margin-top:7px;font-size:13px;color:#586374"><?= e($caption) ?><span style="display:flex;flex-wrap:wrap;gap:0 14px"><label style="display:flex;align-items:center;gap:6px;min-height:32px;cursor:pointer"><input type="radio" name="cover" value="<?= $photo['id'] ?>"<?= $photo['is_cover'] ? ' checked' : '' ?> data-photo="<?= e(url($photo['file_path'])) ?>" style="margin:0;accent-color:#347C78">Cover</label><label style="display:flex;align-items:center;gap:6px;min-height:32px;cursor:pointer"><input type="checkbox" name="remove_photos[]" value="<?= $photo['id'] ?>" style="margin:0;accent-color:#9C3B34">Remove</label></span></figcaption></figure>
<?php endforeach; ?>
<label class="bs" data-photo-button style="flex:1 1 130px;height:112px;border:1.5px dashed #A9B1BC;border-radius:7px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;font-size:13.5px;font-weight:600;color:#14243A;cursor:pointer;background:#FAF9F6"><?= icon('upload', 22, '#347C78') ?>Upload photos<input type="file" name="photos[]" accept="image/jpeg,image/png" multiple class="sr" data-photo-input data-max-megabytes="<?= MAX_PHOTO_MEGABYTES ?>"></label></div>
<p role="alert" data-photo-error<?= isset($errors['photos']) ? '' : ' hidden' ?> style="margin:0;display:flex;gap:6px;font-size:13px;line-height:1.4;font-weight:500;color:#9C3B34"><?= icon('info', 16) ?><span><?= e($errors['photos'] ?? '') ?></span></p></fieldset>
<div style="border-top:1px solid #E5E3DC;padding-top:22px;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;align-items:center"><span style="font-size:13.5px;color:#586374">All fields are required unless marked optional.</span><span style="display:flex;flex-wrap:wrap;gap:10px"><a class="bs" href="<?= url($listPage) ?>" style="<?= buttonStyle('secondary') ?>">Cancel</a><button type="submit" class="bp" style="<?= buttonStyle('primary') ?>min-width:160px"><span class="spin" aria-hidden="true" hidden></span><span data-button-text data-busy-text="Saving">Save property</span></button></span></div></form>

<aside data-preview style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:14px"><div style="font-size:14px;font-weight:600;color:#14243A">Listing preview</div><article class="pc" style="<?= CARD_STYLE ?>overflow:hidden;display:flex;flex-direction:column"><div style="position:relative;overflow:hidden;background:#EEECE6;aspect-ratio:3 / 2"><img data-preview-photo<?= $coverPath ? ' src="' . e(url($coverPath)) . '"' : ' hidden' ?> alt="Cover photo" style="width:100%;height:100%;object-fit:cover;display:block"><span style="position:absolute;left:12px;top:12px"><?= propertyBadge($property['status'] ?? 'available') ?></span></div>
<div style="padding:18px 20px 20px;display:flex;flex-direction:column;gap:12px;flex:1"><div style="display:flex;justify-content:space-between;gap:12px;align-items:baseline"><h3 data-preview-text="title" data-empty="Property title" style="margin:0;<?= TITLE_FONT ?>font-size:17px;color:#14243A;overflow-wrap:anywhere"><?= e($values['title'] ?: 'Property title') ?></h3><span style="white-space:nowrap;<?= TITLE_FONT ?>font-size:17px;color:#14243A">$<span data-preview-text="rent" data-empty="0"><?= e($values['rent'] ?: '0') ?></span><span style="font:400 13px Inter,sans-serif;color:#586374"> /mo</span></span></div><span style="display:flex;align-items:center;gap:6px;font-size:13.5px;color:#586374"><?= icon('location', 16) ?><span><span data-preview-text="area" data-empty="Area"><?= e($values['area'] ?: 'Area') ?></span>, <span data-preview-text="district" data-empty="District"><?= e(allPlaces()['districts'][toId($values['district'])]['name'] ?? 'District') ?></span></span></span><?= propertyFacts((int) $values['bedrooms'], (int) $values['bathrooms'], (int) $values['floor_area']) ?></div></article><p style="margin:0;font-size:13.5px;line-height:1.55;color:#586374">The preview updates as you type.</p></aside></div>
<script src="<?= asset('js/property-form.js') ?>" defer></script>
<?php
require __DIR__ . '/app-footer.php';
