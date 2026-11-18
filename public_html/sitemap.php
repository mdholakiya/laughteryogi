<?php
header('Content-Type: application/xml; charset=UTF-8');
require_once __DIR__.'/config.php';

$urls=array(
    array('https://laughteryogi.in/','1.0'),
    array('https://laughteryogi.in/about','0.8'),
    array('https://laughteryogi.in/course','0.9'),
    array('https://laughteryogi.in/blog','0.7'),
    array('https://laughteryogi.in/contact','0.7'),
    array('https://laughteryogi.in/privacy-policy','0.3'),
    array('https://laughteryogi.in/terms-conditions','0.3'),
    array('https://laughteryogi.in/refund-policy','0.3')
);

if(isset($conn)&&$conn instanceof mysqli&&!$conn->connect_error){
    $courses=@mysqli_query($conn,"SELECT id FROM courses WHERE status IN ('published','Active','active') ORDER BY id DESC");
    if($courses)while($course=mysqli_fetch_assoc($courses))$urls[]=array('https://laughteryogi.in/course-detail?id='.(int)$course['id'],'0.8');
}

echo '<?xml version="1.0" encoding="UTF-8"?>'."\n";
?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
<?php foreach($urls as $url):?>  <url><loc><?=htmlspecialchars($url[0],ENT_XML1,'UTF-8')?></loc><changefreq>weekly</changefreq><priority><?=$url[1]?></priority></url>
<?php endforeach;?></urlset>
