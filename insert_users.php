<?php
// insert_users.php - RUN ONCE and then DELETE or rename for security
require 'db.php';

$accounts = [
  ['username'=>'member1','password'=>'Password123!'],
  ['username'=>'member2','password'=>'Password123!'],
  ['username'=>'member3','password'=>'Password123!'],
  ['username'=>'member4','password'=>'Password123!'],
  ['username'=>'member5','password'=>'Password123!'],
];

$stmt = $pdo->prepare("INSERT INTO users (username, password) VALUES (:username, :password)");
foreach ($accounts as $a) {
  $hash = password_hash($a['password'], PASSWORD_DEFAULT);
  try {
    $stmt->execute([':username'=>$a['username'], ':password'=>$hash]);
  } catch (Exception $e) {
    // ignore duplicates on re-run
  }
}
echo "Done inserting users. DELETE or rename this file now for security.";
