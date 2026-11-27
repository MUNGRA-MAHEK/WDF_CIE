
<?php

require_once "db.php";

echo "<h2>Database connection successful!</h2>";

$sql = "SELECT 
            r.registration_id,
            s.name AS student_name,
            e.event_name,
            r.registration_date
        FROM registrations r
        INNER JOIN students s ON r.student_id = s.id
        INNER JOIN events e ON r.event_id = e.event_id
        ORDER BY r.registration_id";

$stmt = $pdo->prepare($sql);
$stmt->execute();

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h3>Registration Details</h3>";

echo "<table border='1' cellpadding='8' cellspacing='0'>";
echo "<tr>";
echo "<th>Registration ID</th>";
echo "<th>Student Name</th>";
echo "<th>Event Name</th>";
echo "<th>Registration Date</th>";
echo "</tr>";

foreach ($registrations as $row) {
    echo "<tr>";
    echo "<td>" . htmlspecialchars($row['registration_id']) . "</td>";
    echo "<td>" . htmlspecialchars($row['student_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['event_name']) . "</td>";
    echo "<td>" . htmlspecialchars($row['registration_date']) . "</td>";
    echo "</tr>";
}

echo "</table>";

?>

