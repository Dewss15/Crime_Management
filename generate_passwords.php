<?php
/**
 * Password Hash Generator
 * Run this file once to generate password hashes for the database
 */

echo "<h2>Password Hash Generator</h2>";
echo "<style>body{font-family:Arial;padding:20px;} .hash{background:#f0f0f0;padding:10px;margin:10px 0;border-radius:5px;word-break:break-all;}</style>";

$passwords = [
    'admin' => 'admin123',
    'officer1' => 'officer123',
    'officer2' => 'officer123',
    'public' => 'public123'
];

echo "<h3>Generated Password Hashes:</h3>";

foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "<div class='hash'>";
    echo "<strong>Username:</strong> $username<br>";
    echo "<strong>Password:</strong> $password<br>";
    echo "<strong>Hash:</strong> $hash";
    echo "</div>";
}

echo "<hr>";
echo "<h3>SQL UPDATE Statements:</h3>";
echo "<div style='background:#f9f9f9;padding:15px;border-radius:5px;'>";
echo "<pre>";

foreach ($passwords as $username => $password) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "UPDATE users SET password = '$hash' WHERE username = '$username';\n";
}

echo "</pre>";
echo "</div>";

echo "<hr>";
echo "<p><strong>Instructions:</strong></p>";
echo "<ol>";
echo "<li>Copy the UPDATE statements above</li>";
echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
echo "<li>Select 'crime_db' database</li>";
echo "<li>Click 'SQL' tab</li>";
echo "<li>Paste and execute the UPDATE statements</li>";
echo "<li>Try logging in with the new passwords</li>";
echo "</ol>";

echo "<hr>";
echo "<h3>Login Credentials:</h3>";
echo "<table border='1' cellpadding='10' style='border-collapse:collapse;'>";
echo "<tr><th>Role</th><th>Username</th><th>Password</th></tr>";
foreach ($passwords as $username => $password) {
    $role = $username === 'admin' ? 'Admin' : ($username === 'public' ? 'Public' : 'Officer');
    echo "<tr><td>$role</td><td><strong>$username</strong></td><td><strong>$password</strong></td></tr>";
}
echo "</table>";

echo "<hr>";
echo "<p><a href='login.php' style='display:inline-block;padding:10px 20px;background:#6366f1;color:white;text-decoration:none;border-radius:5px;'>Go to Login Page</a></p>";
?>
