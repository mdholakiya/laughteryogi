<?php
// Benefit cards editor for the marketing forms. $cards = saved cards (edit page) or [] (create page).
// Starts with the saved cards (or one empty card); "+ Add benefit" adds more, "Remove" deletes one. Script: assets/js/forms.js.
$cards = $cards ?? [];
$shown = $cards ?: [['title' => '', 'text' => '', 'image' => '']];
$card = function (string $n, array $b, int $number) {
    $title = htmlspecialchars((string)($b['title'] ?? ''));
    $text = htmlspecialchars((string)($b['text'] ?? ''));
    $image = (string)($b['image'] ?? '');
    $photo = $image !== ''
        ? '<img class="benefit-preview" src="../'.htmlspecialchars($image).'" alt=""><label class="remove"><input type="checkbox" name="remove_benefit_image_'.$n.'" value="1"> Remove current photo</label>'
        : '';
    return '<div class="benefit-box benefit-card"><div class="benefit-head"><strong data-card-title>Benefit card '.$number.'</strong><button type="button" class="benefit-remove" data-remove-benefit>Remove</button></div>'
        .$photo
        .'<label class="fl"><span>Title</span><input name="benefit_title_'.$n.'" value="'.$title.'"></label>'
        .'<label class="fl"><span>Short text</span><textarea name="benefit_text_'.$n.'" rows="3">'.$text.'</textarea></label>'
        .'<label class="fl"><span>'.($image !== '' ? 'Replace photo (optional)' : 'Photo (optional)').'</span><input type="file" name="benefit_image_'.$n.'" accept="image/jpeg,image/png,image/webp"></label></div>';
};
?>
<div class="full benefit-list" data-benefits data-next="<?=count($shown) + 1?>"><?php foreach ($shown as $k => $b) echo $card((string)($k + 1), $b, $k + 1); ?></div>
<template id="benefitTemplate"><?=$card('{N}', [], 0)?></template>
<div class="full"><button type="button" class="btn btn-add-benefit" data-add-benefit>+ Add benefit</button></div>
