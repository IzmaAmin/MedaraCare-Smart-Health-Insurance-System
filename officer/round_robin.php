<?php
include("../includes/db.php");
include("../includes/auth.php");

// fixed time quantum
$quantum = 2;

// fetch claims as "processes"
$claims = mysqli_query($conn, "SELECT * FROM claims ORDER BY claim_id ASC");

$processes = [];

while($row = mysqli_fetch_assoc($claims)) {
    $processes[] = [
        "id" => $row['claim_id'],
        "name" => $row['patient_name'],
        "burst" => rand(4,10) // simulate burst time (you can also store in DB later)
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Round Robin Scheduling</title>
    <link rel="stylesheet" href="../assets/css/theme.css">
</head>

<body class="bg-light">

<div class="container mt-4">

<h2>Round Robin Scheduling Simulation</h2>

<a href="dashboard.php" class="btn btn-secondary mb-3">Back</a>

<div class="alert alert-info">
    Time Quantum = <?php echo $quantum; ?>
</div>

<!-- TABLE -->
<table class="table table-bordered">
<tr>
    <th>Claim ID</th>
    <th>Patient</th>
    <th>Burst Time</th>
</tr>

<?php foreach($processes as $p) { ?>
<tr>
    <td><?php echo $p['id']; ?></td>
    <td><?php echo $p['name']; ?></td>
    <td><?php echo $p['burst']; ?></td>
</tr>
<?php } ?>

</table>

<hr>

<h4>Execution Cycles</h4>

<?php
$remaining = $processes;
$cycle = 1;

while(true) {

    $done = true;

    echo "<h5>Cycle $cycle</h5>";
    echo "<ul>";

    foreach($remaining as &$p) {

        if($p['burst'] > 0) {

            $done = false;

            if($p['burst'] >= $quantum) {
                $exec = $quantum;
                $p['burst'] -= $quantum;
            } else {
                $exec = $p['burst'];
                $p['burst'] = 0;
            }

            echo "<li>Claim {$p['id']} → {$exec} units</li>";
        }
    }

    echo "</ul>";

    if($done) break;

    $cycle++;
}
?>

</div>

</body>
</html>