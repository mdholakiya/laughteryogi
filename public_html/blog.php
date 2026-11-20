<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

$articles = [
    ['blog1.jpeg','Why laughter is a powerful daily ritual','Laughter can be a simple way to soften stress and reconnect with yourself.'],
    ['blog2.jpeg','A 5-minute breath reset for busy days','Try this small pause when life starts to feel too full.'],
    ['blog3.jpeg','How to make wellness feel less like work','Consistency grows when wellbeing is something you look forward to.'],
    ['blog4.jpeg','The science of a genuine smile','What changes in the body when we let ourselves feel joy.'],
    ['blog5.jpeg','Building a calmer morning routine','Begin your day with more intention and less urgency.'],
];

ly_render('public/blog', ['pageTitle' => 'Wellness Journal', 'articles' => $articles]);
