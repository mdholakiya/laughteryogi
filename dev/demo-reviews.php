<?php
// LOCAL ONLY: adds 10 demo students with reviews shown on the home page.
// Run:    php dev/demo-reviews.php        Remove: php dev/demo-reviews.php clean
require dirname(__DIR__).'/backend/bootstrap.php';
$db = ly_db();
$like = "demo-review%@example.test";
if (($argv[1] ?? '') === 'clean') {
    $q = mysqli_query($db, "SELECT id FROM users WHERE email LIKE '$like'");
    $n = 0; while ($r = mysqli_fetch_row($q)) { ly_delete_student((int)$r[0]); $n++; }
    echo "Removed $n demo students and their reviews.\n"; exit;
}
if (mysqli_fetch_row(mysqli_query($db, "SELECT COUNT(*) FROM users WHERE email LIKE '$like'"))[0] > 0) exit("Demo reviews already added. Run with 'clean' first.\n");
$reviews = [
    ['Priya Shah', 15, 5, 'My mornings start with a smile now. The breathing part is my favourite and my stress is much lower.'],
    ['Rahul Mehta', 15, 4, 'Very simple and practical lessons. I do the evening routine and sleep much better than before.'],
    ['Anita Desai', 30, 5, 'I was nervous at first but Dip makes it so easy and fun. Highly recommended for everyone!'],
    ['Kiran Patel', 15, 4, 'Good course. The exercises really work and my whole family joins me now on Sundays.'],
    ['Neha Joshi', 31, 5, 'Laughing for no reason felt strange on day one. By day five I could not stop smiling all day.'],
    ['Vikram Rao', 30, 5, 'Short, clear videos. Perfect for busy people like me who only have 15 minutes in the morning.'],
    ['Sneha Kapoor', 31, 5, 'My work stress used to stay with me at night. Now ten minutes of laughter yoga clears my head.'],
    ['Amit Verma', 15, 4, 'I joined for my blood pressure. Two weeks in, I feel calmer and my doctor is happy too.'],
    ['Pooja Nair', 30, 5, 'The 21 days went by so fast. I feel lighter, happier and more confident than I have in years.'],
    ['Harsh Trivedi', 31, 5, 'Simple, joyful and very well explained. My kids now laugh along with me every evening!'],
];
foreach ($reviews as $i => [$name, $course, $stars, $text]) {
    $email = 'demo-review'.($i + 1).'@example.test';
    $now = date('Y-m-d H:i:s', time() - $i * 3600);
    $hash = password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    $st = mysqli_prepare($db, "INSERT INTO users(role,full_name,email,phone,password_hash,created_at) VALUES('student',?,?,'',?,?)");
    mysqli_stmt_bind_param($st, 'ssss', $name, $email, $hash, $now);
    mysqli_stmt_execute($st);
    $uid = mysqli_insert_id($db);
    mysqli_query($db, "INSERT INTO enrollments(user_id,course_id,enrolled_at) VALUES($uid,$course,'$now')");
    ly_save_review($uid, $course, $stars, $text);
    mysqli_query($db, "UPDATE course_reviews SET show_home=1,created_at='$now',updated_at='$now' WHERE user_id=$uid");
}
echo "Added 10 demo reviews (shown on home page): ", count(ly_home_reviews(20)), " on home page now.\n";
